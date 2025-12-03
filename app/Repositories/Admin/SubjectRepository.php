<?php

declare(strict_types=1);

namespace App\Repositories\Admin;

use App\Core\Database;
use App\Models\Subject;
use App\Models\User;
use App\Repositories\Concerns\HydratesModels;
use App\Repositories\Interfaces\SubjectRepositoryInterface;
use PDO;
use PDOException;
use RuntimeException;
use Throwable;

class SubjectRepository implements SubjectRepositoryInterface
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

    public function countSubjects(?string $gradeLevel = null, ?string $search = null): int
    {
        $conditions = [];
        $params = [];

        if ($gradeLevel !== null) {
            $conditions[] = 's.grade_level = ?';
            $params[] = $gradeLevel;
        }

        if ($search) {
            $conditions[] = 's.subject_name LIKE ?';
            $params[] = '%' . $search . '%';
        }

        $sql = 'SELECT COUNT(*) FROM subjects s';
        if ($conditions !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    /**
     * @return list<Subject>
     */
    public function listSubjects(?string $gradeLevel = null, ?string $search = null, ?int $limit = null, ?int $offset = null): array
    {
        $this->ensureSubjectTeacherTable();

        $conditions = [];
        $params = [];

        if ($gradeLevel !== null) {
            $conditions[] = 's.grade_level = ?';
            $params[] = $gradeLevel;
        }

        if ($search) {
            $conditions[] = 's.subject_name LIKE ?';
            $params[] = '%' . $search . '%';
        }

        $sql = 'SELECT
            s.subject_id,
            s.subject_name,
            s.grade_level,
            COUNT(DISTINCT sta.teacher_id) AS teacher_count,
            GROUP_CONCAT(DISTINCT u.full_name ORDER BY u.full_name SEPARATOR ", ") AS teacher_names,
            GROUP_CONCAT(DISTINCT sta.teacher_id ORDER BY sta.teacher_id SEPARATOR ",") AS teacher_ids
        FROM subjects s
        LEFT JOIN subject_teacher_assignments sta ON sta.subject_id = s.subject_id
        LEFT JOIN users u ON u.user_id = sta.teacher_id';

        if ($conditions !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }

        $sql .= ' GROUP BY s.subject_id, s.subject_name, s.grade_level';
        $sql .= ' ORDER BY s.subject_name ASC';

        if ($limit !== null) {
            $sql .= ' LIMIT ' . (int) $limit;
            if ($offset !== null) {
                $sql .= ' OFFSET ' . (int) $offset;
            }
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        /** @var list<Subject> $subjects */
        $subjects = $this->hydrateMany($stmt, Subject::class);

        return $subjects;
    }

    public function find(int $id): ?Subject
    {
        $sql = 'SELECT subject_id, subject_name, grade_level FROM subjects WHERE subject_id = :id LIMIT 1';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $id]);
        /** @var Subject|null $subject */
        $subject = $this->hydrateOne($stmt, Subject::class);

        return $subject;
    }

    public function findByName(string $name, ?int $excludeId = null): ?Subject
    {
        $params = [':name' => $name];
        $sql = 'SELECT subject_id, subject_name FROM subjects WHERE subject_name = :name';

        if ($excludeId) {
            $sql .= ' AND subject_id != :exclude';
            $params[':exclude'] = $excludeId;
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        /** @var Subject|null $subject */
        $subject = $this->hydrateOne($stmt, Subject::class);

        return $subject;
    }

    public function create(array $data): int
    {
        $sql = 'INSERT INTO subjects (subject_name, grade_level) VALUES (:name, :grade)';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':name' => $data['subject_name'],
            ':grade' => $data['grade_level'],
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $sql = 'UPDATE subjects SET subject_name = :name, grade_level = :grade WHERE subject_id = :id';
        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute([
            ':id' => $id,
            ':name' => $data['subject_name'],
            ':grade' => $data['grade_level'],
        ]);
    }

    public function delete(int $id): bool
    {
        $sql = 'DELETE FROM subjects WHERE subject_id = :id';
        $stmt = $this->pdo->prepare($sql);

        try {
            return $stmt->execute([':id' => $id]);
        } catch (PDOException $exception) {
            return false;
        }
    }

    public function fetchGradeLevels(): array
    {
        $stmt = $this->pdo->query('SELECT DISTINCT grade_level FROM subjects ORDER BY grade_level ASC');
        $grades = $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];

        return array_values(array_filter(array_map('strval', $grades)));
    }

    /**
     * @return list<User>
     */
    public function fetchTeacherOptions(): array
    {
        $sql = 'SELECT u.user_id, u.full_name, u.email
            FROM users u
            INNER JOIN roles r ON r.role_id = u.role_id AND r.role_name = "Teacher"
            ORDER BY u.full_name ASC';

        $stmt = $this->pdo->query($sql);

        /** @var list<User> $teachers */
        $teachers = $this->hydrateMany($stmt, User::class);

        return $teachers;
    }

    public function filterValidTeacherIds(array $teacherIds): array
    {
        $teacherIds = array_values(array_unique(array_filter(array_map('intval', $teacherIds), static fn (int $id) => $id > 0)));
        if ($teacherIds === []) {
            return [];
        }

        $placeholders = implode(', ', array_fill(0, count($teacherIds), '?'));
        $sql = 'SELECT u.user_id
            FROM users u
            INNER JOIN roles r ON r.role_id = u.role_id AND r.role_name = "Teacher"
            WHERE u.user_id IN (' . $placeholders . ')';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(array_map('intval', $teacherIds));

        $rows = $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];

        return array_values(array_map('intval', $rows));
    }

    public function getAssignedTeacherIds(int $subjectId): array
    {
        $this->ensureSubjectTeacherTable();

        $stmt = $this->pdo->prepare('SELECT teacher_id FROM subject_teacher_assignments WHERE subject_id = :subject_id');
        $stmt->execute([':subject_id' => $subjectId]);

        $rows = $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];

        return array_values(array_map('intval', $rows));
    }

    public function syncSubjectTeachers(int $subjectId, array $teacherIds): void
    {
        $this->ensureSubjectTeacherTable();

        $teacherIds = $this->filterValidTeacherIds($teacherIds);

        $this->pdo->beginTransaction();

        try {
            $delete = $this->pdo->prepare('DELETE FROM subject_teacher_assignments WHERE subject_id = :subject_id');
            $delete->execute([':subject_id' => $subjectId]);

            if ($teacherIds !== []) {
                $insert = $this->pdo->prepare('INSERT INTO subject_teacher_assignments (subject_id, teacher_id) VALUES (:subject_id, :teacher_id)');
                foreach ($teacherIds as $teacherId) {
                    $insert->execute([
                        ':subject_id' => $subjectId,
                        ':teacher_id' => $teacherId,
                    ]);
                }
            }

            $this->pdo->commit();
        } catch (Throwable $exception) {
            $this->pdo->rollBack();
            throw $exception;
        }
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
