<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Models\Classroom;
use App\Models\User;
use App\Repositories\Concerns\HydratesModels;
use PDO;
use RuntimeException;

class ClassRepository
{
    use HydratesModels;

    private PDO $pdo;

    public function __construct(Database $database)
    {
        $pdo = $database->pdo();
        if ($pdo === null) {
            throw new RuntimeException('Database connection is not available.');
        }

        $this->pdo = $pdo;
    }

    /**
     * @return Classroom|null
     */
    public function getById(int $classId): ?Classroom
    {
        $sql = 'SELECT c.*, u.full_name AS homeroom_teacher_name
                FROM classes c
                LEFT JOIN users u ON c.homeroom_teacher_id = u.user_id
                WHERE c.class_id = :class_id
                LIMIT 1';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':class_id', $classId, PDO::PARAM_INT);
        $stmt->execute();

        /** @var Classroom|null $classroom */
        $classroom = $this->hydrateOne($stmt, Classroom::class);

        return $classroom;
    }

    /**
     * @return list<Classroom>
     */
    public function getAll(): array
    {
        $sql = 'SELECT c.*, s.subject_name, COUNT(DISTINCT e.enrollment_id) AS student_count
                FROM classes c
                LEFT JOIN subjects s ON c.subject_id = s.subject_id
                LEFT JOIN enrollments e ON c.class_id = e.class_id
                GROUP BY c.class_id
                ORDER BY c.class_name ASC';

        $stmt = $this->pdo->query($sql);

        /** @var list<Classroom> $classes */
        $classes = $this->hydrateMany($stmt, Classroom::class);

        return $classes;
    }

    /**
     * @return list<Classroom>
     */
    public function getByTeacher(int $teacherId): array
    {
        $sql = 'SELECT DISTINCT c.class_id, c.class_name, c.grade_level, c.homeroom_teacher_id,
                       COUNT(DISTINCT e.student_id) AS student_count
                FROM classes c
                LEFT JOIN enrollments e ON c.class_id = e.class_id
                WHERE c.homeroom_teacher_id = :teacher_id
                   OR EXISTS (
                       SELECT 1
                       FROM assignments a
                       WHERE a.class_id = c.class_id
                         AND a.teacher_id = :teacher_id_assign
                   )
                GROUP BY c.class_id, c.class_name, c.grade_level, c.homeroom_teacher_id
                ORDER BY c.class_name ASC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':teacher_id', $teacherId, PDO::PARAM_INT);
        $stmt->bindValue(':teacher_id_assign', $teacherId, PDO::PARAM_INT);
        $stmt->execute();

        /** @var list<Classroom> $classes */
        $classes = $this->hydrateMany($stmt, Classroom::class);

        return $classes;
    }

    /**
     * @return list<User>
     */
    public function getStudentsByClass(int $classId): array
    {
        $sql = 'SELECT u.user_id, u.full_name, u.email
                FROM enrollments e
                INNER JOIN users u ON e.student_id = u.user_id
                WHERE e.class_id = :class_id
                ORDER BY u.full_name ASC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':class_id', $classId, PDO::PARAM_INT);
        $stmt->execute();

        /** @var list<User> $students */
        $students = $this->hydrateMany($stmt, User::class);

        return $students;
    }

    public function isStudentInClass(int $classId, int $studentId): bool
    {
        $sql = 'SELECT 1 FROM enrollments WHERE class_id = :class_id AND student_id = :student_id LIMIT 1';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':class_id', $classId, PDO::PARAM_INT);
        $stmt->bindValue(':student_id', $studentId, PDO::PARAM_INT);
        $stmt->execute();

        return (bool) $stmt->fetchColumn();
    }

    public function isTeacherAssignedToClass(int $teacherId, int $classId): bool
    {
        $sql = 'SELECT 1
                FROM classes c
                WHERE c.class_id = :class_id
                  AND (
                      c.homeroom_teacher_id = :teacher_id
                   OR EXISTS (
                        SELECT 1
                        FROM assignments a
                        WHERE a.class_id = c.class_id
                          AND a.teacher_id = :teacher_id_assign
                    )
                  )
                LIMIT 1';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':class_id', $classId, PDO::PARAM_INT);
        $stmt->bindValue(':teacher_id', $teacherId, PDO::PARAM_INT);
        $stmt->bindValue(':teacher_id_assign', $teacherId, PDO::PARAM_INT);
        $stmt->execute();

        return (bool) $stmt->fetchColumn();
    }
}
