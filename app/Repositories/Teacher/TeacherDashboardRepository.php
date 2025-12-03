<?php

declare(strict_types=1);

namespace App\Repositories\Teacher;

use App\Core\Database;
use App\Repositories\Interfaces\TeacherDashboardRepositoryInterface;
use PDO;

class TeacherDashboardRepository implements TeacherDashboardRepositoryInterface
{
    private PDO $pdo;

    public function __construct(Database $database)
    {
        $pdo = $database->pdo();
        if ($pdo === null) {
            throw new \RuntimeException('Database connection is not available.');
        }

        $this->pdo = $pdo;
    }

    public function countAssignedClasses(int $teacherId): int
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(DISTINCT class_id) FROM assignments WHERE teacher_id = :teacher_id');
        $stmt->execute([':teacher_id' => $teacherId]);

        return (int) $stmt->fetchColumn();
    }

    public function countAssignedSubjects(int $teacherId): int
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(DISTINCT subject_id) FROM assignments WHERE teacher_id = :teacher_id');
        $stmt->execute([':teacher_id' => $teacherId]);

        return (int) $stmt->fetchColumn();
    }

    public function countStudentsForTeacher(int $teacherId): int
    {
        $sql = 'SELECT COUNT(DISTINCT e.student_id) AS total
                FROM assignments a
                INNER JOIN enrollments e ON e.class_id = a.class_id
                WHERE a.teacher_id = :teacher_id';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':teacher_id' => $teacherId]);

        return (int) ($stmt->fetchColumn() ?: 0);
    }

    public function getSchedulesForTeacher(int $teacherId): array
    {
        $sql = 'SELECT s.schedule_id, s.class_id, c.class_name, s.subject_id, sub.subject_name,
                       s.day_of_week, s.start_time, s.end_time
                FROM schedules s
                INNER JOIN classes c ON c.class_id = s.class_id
                INNER JOIN subjects sub ON sub.subject_id = s.subject_id
                WHERE s.teacher_id = :teacher_id';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':teacher_id' => $teacherId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function getAssignedClasses(int $teacherId): array
    {
        $sql = 'SELECT c.class_id, c.class_name, c.grade_level,
                       COUNT(DISTINCT a.subject_id) AS subject_count,
                       GROUP_CONCAT(DISTINCT sub.subject_name ORDER BY sub.subject_name SEPARATOR ", ") AS subject_names,
                       COUNT(DISTINCT e.student_id) AS student_count
                FROM assignments a
                INNER JOIN classes c ON c.class_id = a.class_id
                LEFT JOIN subjects sub ON sub.subject_id = a.subject_id
                LEFT JOIN enrollments e ON e.class_id = c.class_id
                WHERE a.teacher_id = :teacher_id
                GROUP BY c.class_id, c.class_name, c.grade_level
                ORDER BY c.class_name ASC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':teacher_id' => $teacherId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * @param array<int> $classIds
     * @return array<int, array<string, int>>
     */
    public function getAttendanceSummaryForClasses(int $teacherId, array $classIds, string $startDate, string $endDate): array
    {
        if ($classIds === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($classIds), '?'));

        $sql = "SELECT att.class_id,
                       COUNT(*) AS total_sessions,
                       SUM(att.status = 'Present') AS present_count,
                       SUM(att.status = 'Absent') AS absent_count,
                       SUM(att.status = 'Late') AS late_count
                FROM attendance att
                INNER JOIN assignments a ON a.class_id = att.class_id
                                        AND a.subject_id = att.subject_id
                                        AND a.teacher_id = ?
                WHERE att.class_id IN ($placeholders)
                  AND att.attendance_date BETWEEN ? AND ?
                GROUP BY att.class_id";

        $stmt = $this->pdo->prepare($sql);

        $params = array_merge([$teacherId], array_map('intval', $classIds), [$startDate, $endDate]);
        $stmt->execute($params);

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $results = [];
        foreach ($rows as $row) {
            $classId = (int) ($row['class_id'] ?? 0);
            if ($classId <= 0) {
                continue;
            }

            $results[$classId] = [
                'total_sessions' => (int) ($row['total_sessions'] ?? 0),
                'present_count' => (int) ($row['present_count'] ?? 0),
                'absent_count' => (int) ($row['absent_count'] ?? 0),
                'late_count' => (int) ($row['late_count'] ?? 0),
            ];
        }

        return $results;
    }

    public function getClassOverview(int $teacherId, int $classId): ?array
    {
        $sql = 'SELECT c.class_id, c.class_name, c.grade_level,
                       c.homeroom_teacher_id,
                       hr.full_name AS homeroom_teacher_name,
                       COUNT(DISTINCT e.student_id) AS student_count
                FROM classes c
                INNER JOIN assignments a ON a.class_id = c.class_id AND a.teacher_id = :teacher_id
                LEFT JOIN users hr ON hr.user_id = c.homeroom_teacher_id
                LEFT JOIN enrollments e ON e.class_id = c.class_id
                WHERE c.class_id = :class_id
                GROUP BY c.class_id, c.class_name, c.grade_level, c.homeroom_teacher_id, hr.full_name';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':teacher_id' => $teacherId,
            ':class_id' => $classId,
        ]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;

        return $row ?: null;
    }

    public function getClassSubjects(int $teacherId, int $classId): array
    {
        $sql = 'SELECT sub.subject_id, sub.subject_name
                FROM assignments a
                INNER JOIN subjects sub ON sub.subject_id = a.subject_id
                WHERE a.teacher_id = :teacher_id AND a.class_id = :class_id
                ORDER BY sub.subject_name ASC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':teacher_id' => $teacherId,
            ':class_id' => $classId,
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function getClassSchedule(int $teacherId, int $classId): array
    {
        $sql = 'SELECT s.day_of_week, s.start_time, s.end_time, sub.subject_name
                FROM schedules s
                INNER JOIN subjects sub ON sub.subject_id = s.subject_id
                WHERE s.teacher_id = :teacher_id AND s.class_id = :class_id
                ORDER BY FIELD(s.day_of_week, "Monday","Tuesday","Wednesday","Thursday","Friday","Saturday","Sunday"),
                         s.start_time ASC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':teacher_id' => $teacherId,
            ':class_id' => $classId,
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function getClassStudents(int $classId): array
    {
        $sql = 'SELECT u.user_id, u.full_name, u.email
                FROM enrollments e
                INNER JOIN users u ON u.user_id = e.student_id
                WHERE e.class_id = :class_id
                ORDER BY u.full_name ASC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':class_id' => $classId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function getClassDocuments(int $teacherId, int $classId, int $limit = 5): array
    {
        $sql = 'SELECT d.document_id, d.title, d.file_path, d.file_type, d.uploaded_at, sub.subject_name
                FROM documents d
                INNER JOIN subjects sub ON sub.subject_id = d.subject_id
                INNER JOIN assignments a ON a.class_id = d.class_id AND a.subject_id = d.subject_id AND a.teacher_id = :teacher_id
                WHERE d.class_id = :class_id
                ORDER BY d.uploaded_at DESC
                LIMIT :limit';
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':teacher_id', $teacherId, PDO::PARAM_INT);
        $stmt->bindValue(':class_id', $classId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function getAttendanceSummaryForClass(int $teacherId, int $classId, string $startDate, string $endDate): array
    {
        $rows = $this->getAttendanceSummaryForClasses($teacherId, [$classId], $startDate, $endDate);

        return $rows[$classId] ?? [
            'total_sessions' => 0,
            'present_count' => 0,
            'absent_count' => 0,
            'late_count' => 0,
        ];
    }

    public function getFlaggedStudentsForClass(int $teacherId, int $classId, string $startDate, string $endDate, int $limit = 5): array
    {
        $sql = "SELECT att.student_id,
                       u.full_name,
                       u.email,
                       SUM(att.status = 'Present') AS present_count,
                       SUM(att.status = 'Absent') AS absent_count,
                       SUM(att.status = 'Late') AS late_count,
                       COUNT(*) AS session_count
                FROM attendance att
                INNER JOIN assignments a ON a.class_id = att.class_id
                                        AND a.subject_id = att.subject_id
                                        AND a.teacher_id = :teacher_id
                INNER JOIN users u ON u.user_id = att.student_id
                WHERE att.class_id = :class_id
                  AND att.attendance_date BETWEEN :start_date AND :end_date
                GROUP BY att.student_id, u.full_name, u.email
                HAVING SUM(att.status = 'Absent') > 0
                    OR SUM(att.status = 'Late') > 0
                ORDER BY absent_count DESC, late_count DESC, u.full_name ASC
                LIMIT :limit";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':teacher_id', $teacherId, PDO::PARAM_INT);
        $stmt->bindValue(':class_id', $classId, PDO::PARAM_INT);
        $stmt->bindValue(':start_date', $startDate);
        $stmt->bindValue(':end_date', $endDate);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function getTeacherAnnouncements(int $limit = 3): array
    {
        $sql = 'SELECT a.announcement_id, a.title, a.content, a.target_role, a.created_at, u.full_name
                FROM announcements a
                INNER JOIN users u ON u.user_id = a.author_id
                WHERE a.target_role IN ("ALL", "TEACHER")
                ORDER BY a.created_at DESC
                LIMIT :limit';
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }
}
