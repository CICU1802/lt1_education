<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database as AppDatabase;
use PDO;
use RuntimeException;

class ScheduleRepository
{
    private PDO $pdo;

    /**
     * @param AppDatabase|\Database $database
     */
    public function __construct(AppDatabase|\Database $database)
    {
        $pdo = $database->pdo();
        if (!$pdo instanceof PDO) {
            throw new RuntimeException('Database connection is not available.');
        }

        $this->pdo = $pdo;
    }

    public function getStudentClass(int $studentId): ?array
    {
        $sql = 'SELECT c.class_id,
                       c.class_name,
                       c.grade_level,
                       COALESCE(u.full_name, CONCAT(u.first_name, " ", u.last_name)) AS homeroom_teacher_name
                FROM enrollments e
                INNER JOIN classes c ON e.class_id = c.class_id
                LEFT JOIN users u ON c.homeroom_teacher_id = u.user_id
                WHERE e.student_id = :student_id
                LIMIT 1';

        $statement = $this->pdo->prepare($sql);
        $statement->bindValue(':student_id', $studentId, PDO::PARAM_INT);
        $statement->execute();

        $row = $statement->fetch(PDO::FETCH_ASSOC) ?: null;

        return $row ?: null;
    }

    public function getByClass(int $classId): array
    {
        $sql = 'SELECT s.schedule_id,
                       s.class_id,
                       s.subject_id,
                       s.teacher_id,
                       s.day_of_week,
                       s.period,
                       s.start_time,
                       s.end_time,
                       s.room,
                       subj.subject_name,
                       COALESCE(u.full_name, CONCAT(u.first_name, " ", u.last_name)) AS teacher_name
                FROM schedules s
                INNER JOIN subjects subj ON s.subject_id = subj.subject_id
                LEFT JOIN users u ON s.teacher_id = u.user_id
                WHERE s.class_id = :class_id
                ORDER BY s.day_of_week ASC, s.period ASC';

        $statement = $this->pdo->prepare($sql);
        $statement->bindValue(':class_id', $classId, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function getTodaySchedule(int $classId, int $dayOfWeek): array
    {
        $sql = 'SELECT s.schedule_id,
                       s.period,
                       s.start_time,
                       s.end_time,
                       s.room,
                       subj.subject_name,
                       COALESCE(u.full_name, CONCAT(u.first_name, " ", u.last_name)) AS teacher_name
                FROM schedules s
                INNER JOIN subjects subj ON s.subject_id = subj.subject_id
                LEFT JOIN users u ON s.teacher_id = u.user_id
                WHERE s.class_id = :class_id
                  AND s.day_of_week = :day_of_week
                ORDER BY s.period ASC';

        $statement = $this->pdo->prepare($sql);
        $statement->bindValue(':class_id', $classId, PDO::PARAM_INT);
        $statement->bindValue(':day_of_week', $dayOfWeek, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }
}
