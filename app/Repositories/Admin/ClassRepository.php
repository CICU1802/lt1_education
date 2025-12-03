<?php

declare(strict_types=1);

namespace App\Repositories\Admin;

use App\Core\Database;
use App\Models\Classroom;
use App\Models\ClassStudent;
use App\Models\ClassSubject;
use App\Models\User;
use App\Repositories\Concerns\HydratesModels;
use App\Repositories\Interfaces\ClassRepositoryInterface;
use PDO;
use PDOException;
use RuntimeException;

class ClassRepository implements ClassRepositoryInterface
{
    use HydratesModels;

    private PDO $pdo;
    private bool $subjectTeacherTableEnsured = false;

    public function __construct(Database|\Database $database)
    {
        $pdo = $database->pdo();

        if (!$pdo instanceof PDO) {
            throw new RuntimeException('Database connection is not available.');
        }

        $this->pdo = $pdo;
    }

    public function countClasses(?string $gradeLevel = null, ?string $search = null): int
    {
        $conditions = [];
        $params = [];

        if ($gradeLevel !== null) {
            $conditions[] = 'c.grade_level = ?';
            $params[] = $gradeLevel;
        }

        if ($search) {
            $conditions[] = 'c.class_name LIKE ?';
            $params[] = '%' . $search . '%';
        }

        $sql = 'SELECT COUNT(*) FROM classes c';
        if ($conditions !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    /**
     * @return list<Classroom>
     */
    public function listClasses(?string $gradeLevel = null, ?string $search = null, ?int $limit = null, ?int $offset = null): array
    {
        $conditions = [];
        $params = [];

        if ($gradeLevel !== null) {
            $conditions[] = 'c.grade_level = ?';
            $params[] = $gradeLevel;
        }

        if ($search) {
            $conditions[] = 'c.class_name LIKE ?';
            $params[] = '%' . $search . '%';
        }

        $sql = 'SELECT
            c.class_id,
            c.class_name,
            c.grade_level,
            c.homeroom_teacher_id,
            u.full_name AS homeroom_teacher_name,
            (
                SELECT COUNT(*)
                FROM enrollments e
                WHERE e.class_id = c.class_id
            ) AS student_count
        FROM classes c
        LEFT JOIN users u ON u.user_id = c.homeroom_teacher_id';

        if ($conditions !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }

        $sql .= ' ORDER BY c.grade_level ASC, c.class_name ASC';

        if ($limit !== null) {
            $sql .= ' LIMIT ' . (int) $limit;
            if ($offset !== null) {
                $sql .= ' OFFSET ' . (int) $offset;
            }
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        /** @var list<Classroom> $classes */
        $classes = $this->hydrateMany($stmt, Classroom::class);

        return $classes;
    }

    public function find(int $id): ?Classroom
    {
        $sql = 'SELECT
            c.class_id,
            c.class_name,
            c.grade_level,
            c.homeroom_teacher_id,
            u.full_name AS homeroom_teacher_name
        FROM classes c
        LEFT JOIN users u ON u.user_id = c.homeroom_teacher_id
        WHERE c.class_id = :id
        LIMIT 1';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $id]);

        /** @var Classroom|null $class */
        $class = $this->hydrateOne($stmt, Classroom::class);

        return $class;
    }

    public function create(array $data): int
    {
        $sql = 'INSERT INTO classes (class_name, grade_level, homeroom_teacher_id)
            VALUES (:name, :grade, :teacher)';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':name' => $data['class_name'],
            ':grade' => $data['grade_level'],
            ':teacher' => $data['homeroom_teacher_id'],
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $sql = 'UPDATE classes
            SET class_name = :name,
                grade_level = :grade,
                homeroom_teacher_id = :teacher
            WHERE class_id = :id';

        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute([
            ':id' => $id,
            ':name' => $data['class_name'],
            ':grade' => $data['grade_level'],
            ':teacher' => $data['homeroom_teacher_id'],
        ]);
    }

    public function delete(int $id): bool
    {
        $sql = 'DELETE FROM classes WHERE class_id = :id';
        $stmt = $this->pdo->prepare($sql);

        try {
            return $stmt->execute([':id' => $id]);
        } catch (PDOException $e) {
            return false;
        }
    }

    /**
     * @return list<User>
     */
    public function fetchTeacherOptions(): array
    {
        $sql = 'SELECT u.user_id, u.full_name
            FROM users u
            INNER JOIN roles r ON r.role_id = u.role_id
            WHERE r.role_name = "Teacher"
            ORDER BY u.full_name ASC';

        $stmt = $this->pdo->query($sql);

        /** @var list<User> $teachers */
        $teachers = $this->hydrateMany($stmt, User::class);

        return $teachers;
    }

    public function teacherExists(int $userId): bool
    {
        $sql = 'SELECT COUNT(*)
            FROM users u
            INNER JOIN roles r ON r.role_id = u.role_id
            WHERE u.user_id = :id AND r.role_name = "Teacher"';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $userId]);

        return (int) $stmt->fetchColumn() > 0;
    }

    public function studentExists(int $userId): bool
    {
        $sql = 'SELECT COUNT(*)
            FROM users u
            INNER JOIN roles r ON r.role_id = u.role_id
            WHERE u.user_id = :id AND r.role_name = "Student"';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $userId]);

        return (int) $stmt->fetchColumn() > 0;
    }

    public function fetchGradeLevels(): array
    {
        $stmt = $this->pdo->query('SELECT DISTINCT grade_level FROM classes ORDER BY grade_level ASC');
        $grades = $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];

        return array_values(array_filter(array_map('strval', $grades)));
    }

    public function getClassDetails(int $classId): ?Classroom
    {
        $sql = 'SELECT
            c.class_id,
            c.class_name,
            c.grade_level,
            c.homeroom_teacher_id,
            u.full_name AS homeroom_teacher_name,
            u.email AS homeroom_teacher_email,
            u.phone_number AS homeroom_teacher_phone,
            (
                SELECT COUNT(*)
                FROM enrollments e
                WHERE e.class_id = c.class_id
            ) AS student_count
        FROM classes c
        LEFT JOIN users u ON u.user_id = c.homeroom_teacher_id
        WHERE c.class_id = :id
        LIMIT 1';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $classId]);

        /** @var Classroom|null $class */
        $class = $this->hydrateOne($stmt, Classroom::class);

        if ($class === null) {
            return null;
        }

        $subjects = $this->fetchClassSubjectsWithTeachers($classId);

        return $class->withSubjects($subjects);
    }

    public function countClassStudents(int $classId, ?string $search = null): int
    {
        $params = [':class_id' => $classId];
        $conditions = ['e.class_id = :class_id'];

        if ($search) {
            $conditions[] = '(u.full_name LIKE :search OR u.email LIKE :search)';
            $params[':search'] = '%' . $search . '%';
        }

        $sql = 'SELECT COUNT(*)
            FROM enrollments e
            INNER JOIN users u ON u.user_id = e.student_id
            WHERE ' . implode(' AND ', $conditions);

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    /**
     * @return list<ClassStudent>
     */
    public function listClassStudents(int $classId, ?string $search = null, ?int $limit = null, ?int $offset = null): array
    {
        $params = [':class_id' => $classId];
        $conditions = ['e.class_id = :class_id'];

        if ($search) {
            $conditions[] = '(u.full_name LIKE :search OR u.email LIKE :search)';
            $params[':search'] = '%' . $search . '%';
        }

        $sql = 'SELECT
            u.user_id AS student_id,
            u.full_name,
            u.email,
            u.phone_number,
            u.date_of_birth,
            u.address,
            u.created_at
        FROM enrollments e
        INNER JOIN users u ON u.user_id = e.student_id
        WHERE ' . implode(' AND ', $conditions) . '
        ORDER BY u.full_name ASC';

        if ($limit !== null) {
            $sql .= ' LIMIT ' . (int) $limit;
            if ($offset !== null) {
                $sql .= ' OFFSET ' . (int) $offset;
            }
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        /** @var list<ClassStudent> $students */
        $students = $this->hydrateMany($stmt, ClassStudent::class);

        return $students;
    }

    /**
     * @return list<User>
     */
    public function fetchAvailableStudents(int $classId, ?string $search = null, int $limit = 50): array
    {
        $params = [':class_id' => $classId];
        $conditions = ['r.role_name = "Student"'];

        if ($search) {
            $conditions[] = '(u.full_name LIKE :search OR u.email LIKE :search)';
            $params[':search'] = '%' . $search . '%';
        }

        $sql = 'SELECT
            u.user_id,
            u.full_name,
            u.email
        FROM users u
        INNER JOIN roles r ON r.role_id = u.role_id
        WHERE ' . implode(' AND ', $conditions) . '
            AND u.user_id NOT IN (
                SELECT student_id FROM enrollments WHERE class_id = :class_id
            )
        ORDER BY u.full_name ASC
        LIMIT ' . (int) max(1, $limit);

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        /** @var list<User> $students */
        $students = $this->hydrateMany($stmt, User::class);

        return $students;
    }

    public function enrollStudent(int $classId, int $studentId): bool
    {
        $sql = 'INSERT INTO enrollments (student_id, class_id) VALUES (:student_id, :class_id)';
        $stmt = $this->pdo->prepare($sql);

        try {
            return $stmt->execute([
                ':student_id' => $studentId,
                ':class_id' => $classId,
            ]);
        } catch (PDOException $exception) {
            return false;
        }
    }

    public function unenrollStudent(int $classId, int $studentId): bool
    {
        $sql = 'DELETE FROM enrollments WHERE student_id = :student_id AND class_id = :class_id';
        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute([
            ':student_id' => $studentId,
            ':class_id' => $classId,
        ]);
    }

    /**
     * @return list<ClassSubject>
     */
    public function fetchClassSubjectsWithTeachers(int $classId): array
    {
        $this->ensureSubjectTeacherTable();

        $sql = 'SELECT
            s.subject_id,
            s.subject_name,
            s.grade_level,
            a.teacher_id,
            tu.full_name AS assigned_teacher_name,
            GROUP_CONCAT(DISTINCT stu.full_name ORDER BY stu.full_name SEPARATOR ", ") AS subject_teacher_pool
        FROM assignments a
        INNER JOIN subjects s ON s.subject_id = a.subject_id
        LEFT JOIN users tu ON tu.user_id = a.teacher_id
        LEFT JOIN subject_teacher_assignments sta ON sta.subject_id = a.subject_id
        LEFT JOIN users stu ON stu.user_id = sta.teacher_id
        WHERE a.class_id = :class_id
        GROUP BY s.subject_id, s.subject_name, s.grade_level, a.teacher_id, tu.full_name
        ORDER BY s.subject_name ASC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':class_id' => $classId]);

        /** @var list<ClassSubject> $subjects */
        $subjects = $this->hydrateMany($stmt, ClassSubject::class);

        return $subjects;
    }

    private function ensureSubjectTeacherTable(): void
    {
        if ($this->subjectTeacherTableEnsured) {
            return;
        }

        $sql = 'CREATE TABLE IF NOT EXISTS subject_teacher_assignments (
            subject_id INT(11) NOT NULL,
            teacher_id INT(11) NOT NULL,
            PRIMARY KEY (subject_id, teacher_id),
            KEY idx_subject_teacher_assignments_teacher (teacher_id),
            CONSTRAINT fk_sta_subjects FOREIGN KEY (subject_id) REFERENCES subjects (subject_id) ON DELETE CASCADE,
            CONSTRAINT fk_sta_teachers FOREIGN KEY (teacher_id) REFERENCES users (user_id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

        $this->pdo->exec($sql);
        $this->subjectTeacherTableEnsured = true;
    }
}
