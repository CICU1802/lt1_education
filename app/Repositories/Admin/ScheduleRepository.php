<?php

declare(strict_types=1);

namespace App\Repositories\Admin;

use App\Core\Database;
use App\Models\Classroom;
use App\Models\Schedule;
use App\Models\Subject;
use App\Models\User;
use App\Repositories\Concerns\HydratesModels;
use App\Repositories\Interfaces\ScheduleRepositoryInterface;
use PDO;
use RuntimeException;

class ScheduleRepository implements ScheduleRepositoryInterface
{
    use HydratesModels;

    private PDO $pdo;

    public function __construct(Database|\Database $database)
    {
        $pdo = $database->pdo();

        if (!$pdo instanceof PDO) {
            throw new RuntimeException('Database connection is not available.');
        }

        $this->pdo = $pdo;
    }

    /**
     * @return list<Schedule>
     */
    public function listSchedules(?int $classId = null, ?string $dayOfWeek = null, ?string $search = null): array
    {
        $conditions = [];
        $params = [];

        if ($classId !== null) {
            $conditions[] = 's.class_id = :class_id';
            $params[':class_id'] = $classId;
        }

        if ($dayOfWeek !== null) {
            $conditions[] = 's.day_of_week = :day_of_week';
            $params[':day_of_week'] = $dayOfWeek;
        }

        if ($search !== null && $search !== '') {
            $conditions[] = '(sub.subject_name LIKE :search OR u.full_name LIKE :search)';
            $params[':search'] = '%' . $search . '%';
        }

        $sql = 'SELECT s.schedule_id, s.class_id, c.class_name, c.grade_level AS class_grade,
                       s.subject_id, sub.subject_name, sub.grade_level AS subject_grade,
                       s.teacher_id, u.full_name AS teacher_name,
                       s.day_of_week, s.start_time, s.end_time
                FROM schedules s
                INNER JOIN classes c ON c.class_id = s.class_id
                INNER JOIN subjects sub ON sub.subject_id = s.subject_id
                INNER JOIN users u ON u.user_id = s.teacher_id';

        if ($conditions !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }

        $sql .= ' ORDER BY FIELD(s.day_of_week, "Monday","Tuesday","Wednesday","Thursday","Friday","Saturday","Sunday"), s.start_time ASC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        /** @var list<Schedule> $schedules */
        $schedules = $this->hydrateMany($stmt, Schedule::class);

        return $schedules;
    }

    public function find(int $id): ?Schedule
    {
        $sql = 'SELECT s.schedule_id, s.class_id, c.class_name, c.grade_level AS class_grade,
                       s.subject_id, sub.subject_name, sub.grade_level AS subject_grade,
                       s.teacher_id, u.full_name AS teacher_name,
                       s.day_of_week, s.start_time, s.end_time
                FROM schedules s
                INNER JOIN classes c ON c.class_id = s.class_id
                INNER JOIN subjects sub ON sub.subject_id = s.subject_id
                INNER JOIN users u ON u.user_id = s.teacher_id
                WHERE s.schedule_id = :id
                LIMIT 1';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $id]);

        /** @var Schedule|null $schedule */
        $schedule = $this->hydrateOne($stmt, Schedule::class);

        return $schedule;
    }

    public function create(array $data): int
    {
        $sql = 'INSERT INTO schedules (class_id, subject_id, teacher_id, day_of_week, start_time, end_time)
                VALUES (:class_id, :subject_id, :teacher_id, :day_of_week, :start_time, :end_time)';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':class_id' => $data['class_id'],
            ':subject_id' => $data['subject_id'],
            ':teacher_id' => $data['teacher_id'],
            ':day_of_week' => $data['day_of_week'],
            ':start_time' => $data['start_time'],
            ':end_time' => $data['end_time'],
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $sql = 'UPDATE schedules
                SET class_id = :class_id,
                    subject_id = :subject_id,
                    teacher_id = :teacher_id,
                    day_of_week = :day_of_week,
                    start_time = :start_time,
                    end_time = :end_time
                WHERE schedule_id = :id';

        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            ':id' => $id,
            ':class_id' => $data['class_id'],
            ':subject_id' => $data['subject_id'],
            ':teacher_id' => $data['teacher_id'],
            ':day_of_week' => $data['day_of_week'],
            ':start_time' => $data['start_time'],
            ':end_time' => $data['end_time'],
        ]);
    }

    public function delete(int $id): bool
    {
        $sql = 'DELETE FROM schedules WHERE schedule_id = :id';
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([':id' => $id]);
    }

    /**
     * @return list<Classroom>
     */
    public function fetchClassOptions(): array
    {
        $sql = 'SELECT class_id, class_name, grade_level FROM classes ORDER BY class_name ASC';
        $stmt = $this->pdo->query($sql);

        /** @var list<Classroom> $classes */
        $classes = $this->hydrateMany($stmt, Classroom::class);

        return $classes;
    }

    /**
     * @return list<Subject>
     */
    public function fetchSubjectOptions(): array
    {
        $sql = 'SELECT subject_id, subject_name, grade_level FROM subjects ORDER BY subject_name ASC';
        $stmt = $this->pdo->query($sql);

        /** @var list<Subject> $subjects */
        $subjects = $this->hydrateMany($stmt, Subject::class);

        return $subjects;
    }

    /**
     * @return list<User>
     */
    public function fetchTeacherOptions(): array
    {
        $sql = 'SELECT u.user_id, u.full_name
                FROM users u
                INNER JOIN roles r ON r.role_id = u.role_id AND r.role_name = "Teacher"
                ORDER BY u.full_name ASC';

        $stmt = $this->pdo->query($sql);

        /** @var list<User> $teachers */
        $teachers = $this->hydrateMany($stmt, User::class);

        return $teachers;
    }

    /**
     * @return list<User>
     */
    public function fetchTeacherOptionsFor(int $classId, int $subjectId): array
    {
        $sql = 'SELECT u.user_id, u.full_name
                FROM assignments a
                INNER JOIN users u ON u.user_id = a.teacher_id
                INNER JOIN roles r ON r.role_id = u.role_id AND r.role_name = "Teacher"
                WHERE a.class_id = :class_id AND a.subject_id = :subject_id
                ORDER BY u.full_name ASC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':class_id' => $classId,
            ':subject_id' => $subjectId,
        ]);

        /** @var list<User> $teachers */
        $teachers = $this->hydrateMany($stmt, User::class);

        return $teachers;
    }

    public function findClass(int $classId): ?Classroom
    {
        $stmt = $this->pdo->prepare('SELECT class_id, class_name, grade_level FROM classes WHERE class_id = :id LIMIT 1');
        $stmt->execute([':id' => $classId]);

        /** @var Classroom|null $classroom */
        $classroom = $this->hydrateOne($stmt, Classroom::class);

        return $classroom;
    }

    public function classExists(int $classId): bool
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM classes WHERE class_id = :id');
        $stmt->execute([':id' => $classId]);

        return (int) $stmt->fetchColumn() > 0;
    }

    public function subjectExists(int $subjectId): bool
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM subjects WHERE subject_id = :id');
        $stmt->execute([':id' => $subjectId]);

        return (int) $stmt->fetchColumn() > 0;
    }

    public function teacherExists(int $teacherId): bool
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*)
            FROM users u
            INNER JOIN roles r ON r.role_id = u.role_id AND r.role_name = "Teacher"
            WHERE u.user_id = :id');
        $stmt->execute([':id' => $teacherId]);

        return (int) $stmt->fetchColumn() > 0;
    }

    public function subjectMatchesClassGrade(int $subjectId, int $classId): bool
    {
        $sql = 'SELECT s.subject_id
                FROM subjects s
                INNER JOIN classes c ON c.grade_level = s.grade_level
                WHERE s.subject_id = :subject_id AND c.class_id = :class_id
                LIMIT 1';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':subject_id' => $subjectId,
            ':class_id' => $classId,
        ]);

        return (bool) $stmt->fetchColumn();
    }

    public function assignmentExists(int $teacherId, int $classId, int $subjectId): bool
    {
        $sql = 'SELECT COUNT(*)
                FROM assignments
                WHERE teacher_id = :teacher_id AND class_id = :class_id AND subject_id = :subject_id';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':teacher_id' => $teacherId,
            ':class_id' => $classId,
            ':subject_id' => $subjectId,
        ]);

        return (int) $stmt->fetchColumn() > 0;
    }

    public function hasClassConflict(int $classId, string $dayOfWeek, string $startTime, string $endTime, ?int $excludeId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM schedules
                WHERE class_id = :class_id
                  AND day_of_week = :day_of_week
                  AND start_time < :end_time
                  AND end_time > :start_time';

        $params = [
            ':class_id' => $classId,
            ':day_of_week' => $dayOfWeek,
            ':start_time' => $startTime,
            ':end_time' => $endTime,
        ];

        if ($excludeId !== null) {
            $sql .= ' AND schedule_id <> :exclude_id';
            $params[':exclude_id'] = $excludeId;
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn() > 0;
    }

    public function hasTeacherConflict(int $teacherId, string $dayOfWeek, string $startTime, string $endTime, ?int $excludeId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM schedules
                WHERE teacher_id = :teacher_id
                  AND day_of_week = :day_of_week
                  AND start_time < :end_time
                  AND end_time > :start_time';

        $params = [
            ':teacher_id' => $teacherId,
            ':day_of_week' => $dayOfWeek,
            ':start_time' => $startTime,
            ':end_time' => $endTime,
        ];

        if ($excludeId !== null) {
            $sql .= ' AND schedule_id <> :exclude_id';
            $params[':exclude_id'] = $excludeId;
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn() > 0;
    }
}
