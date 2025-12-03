<?php

declare(strict_types=1);

namespace App\Repositories\Teacher;

use App\Core\Database;
use App\Repositories\Interfaces\TeacherAttendanceRepositoryInterface;
use PDO;
use PDOStatement;
use RuntimeException;

class TeacherAttendanceRepository implements TeacherAttendanceRepositoryInterface
{
    private PDO $pdo;

    public function __construct(Database $database)
    {
        $pdo = $database->pdo();
        if ($pdo === null) {
            throw new RuntimeException('Database connection is not available.');
        }

        $this->pdo = $pdo;
    }

    public function listSubjectsForClass(int $teacherId, int $classId): array
    {
        $sql = 'SELECT sub.subject_id, sub.subject_name
                FROM assignments a
                INNER JOIN subjects sub ON sub.subject_id = a.subject_id
                WHERE a.teacher_id = :teacher_id
                  AND a.class_id = :class_id
                ORDER BY sub.subject_name ASC';

        $stmt = $this->prepareAndExecute($sql, [
            ':teacher_id' => $teacherId,
            ':class_id' => $classId,
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function getClassContext(int $teacherId, int $classId): ?array
    {
        $sql = 'SELECT c.class_id, c.class_name, c.grade_level,
                       COUNT(DISTINCT e.student_id) AS student_count
                FROM classes c
                INNER JOIN assignments a ON a.class_id = c.class_id AND a.teacher_id = :teacher_id
                LEFT JOIN enrollments e ON e.class_id = c.class_id
                WHERE c.class_id = :class_id
                GROUP BY c.class_id, c.class_name, c.grade_level';

        $stmt = $this->prepareAndExecute($sql, [
            ':teacher_id' => $teacherId,
            ':class_id' => $classId,
        ]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;

        return $row ?: null;
    }

    public function verifyAssignment(int $teacherId, int $classId, int $subjectId): bool
    {
        $sql = 'SELECT COUNT(*) FROM assignments
                WHERE teacher_id = :teacher_id
                  AND class_id = :class_id
                  AND subject_id = :subject_id';

        $stmt = $this->prepareAndExecute($sql, [
            ':teacher_id' => $teacherId,
            ':class_id' => $classId,
            ':subject_id' => $subjectId,
        ]);

        return (int) $stmt->fetchColumn() > 0;
    }

    public function listAttendanceRows(int $teacherId, int $classId, int $subjectId, string $date): array
    {
        $sql = 'SELECT u.user_id AS student_id,
                       u.full_name,
                       u.email,
                       att.status
                FROM enrollments e
                INNER JOIN users u ON u.user_id = e.student_id
                INNER JOIN assignments a ON a.class_id = e.class_id AND a.teacher_id = :teacher_id AND a.subject_id = :subject_id_assign
                LEFT JOIN attendance att ON att.student_id = e.student_id
                                        AND att.class_id = :class_id_att
                                        AND att.subject_id = :subject_id_att
                                        AND att.attendance_date = :attendance_date
                WHERE e.class_id = :class_id_where
                ORDER BY u.full_name ASC';

        $stmt = $this->prepareAndExecute($sql, [
            ':teacher_id' => $teacherId,
            ':subject_id_assign' => $subjectId,
            ':class_id_att' => $classId,
            ':subject_id_att' => $subjectId,
            ':attendance_date' => $date,
            ':class_id_where' => $classId,
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * @param array<int, array{student_id: int, status: string}> $records
     */
    public function saveAttendanceBatch(int $classId, int $subjectId, string $date, array $records): void
    {
        if ($records === []) {
            return;
        }

        $sql = 'INSERT INTO attendance (student_id, class_id, subject_id, attendance_date, status)
                VALUES (:student_id, :class_id, :subject_id, :attendance_date, :status)
                ON DUPLICATE KEY UPDATE status = VALUES(status)';

        $stmt = $this->pdo->prepare($sql);
        foreach ($records as $record) {
            $stmt->execute([
                ':student_id' => $record['student_id'],
                ':class_id' => $classId,
                ':subject_id' => $subjectId,
                ':attendance_date' => $date,
                ':status' => $record['status'],
            ]);
        }
    }

    public function getSummaryForDate(int $classId, int $subjectId, string $date): array
    {
        $sql = 'SELECT status, COUNT(*) AS total
                FROM attendance
                WHERE class_id = :class_id
                  AND subject_id = :subject_id
                  AND attendance_date = :attendance_date
                GROUP BY status';

        $stmt = $this->prepareAndExecute($sql, [
            ':class_id' => $classId,
            ':subject_id' => $subjectId,
            ':attendance_date' => $date,
        ]);

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $summary = [
            'Present' => 0,
            'Absent' => 0,
            'Late' => 0,
        ];

        foreach ($rows as $row) {
            $status = $row['status'] ?? null;
            if ($status !== null && isset($summary[$status])) {
                $summary[$status] = (int) $row['total'];
            }
        }

        return $summary;
    }

    public function summarizeRange(int $classId, int $subjectId, string $startDate, string $endDate): array
    {
        $sql = 'SELECT status, COUNT(*) AS total
                FROM attendance
                WHERE class_id = :class_id
                  AND subject_id = :subject_id
                  AND attendance_date BETWEEN :start_date AND :end_date
                GROUP BY status';

        $stmt = $this->prepareAndExecute($sql, [
            ':class_id' => $classId,
            ':subject_id' => $subjectId,
            ':start_date' => $startDate,
            ':end_date' => $endDate,
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function getDailyCounts(int $classId, int $subjectId, string $startDate, string $endDate): array
    {
        $sql = "SELECT attendance_date,
                       SUM(status = 'Present') AS present_count,
                       SUM(status = 'Absent') AS absent_count,
                       SUM(status = 'Late') AS late_count
                FROM attendance
                WHERE class_id = :class_id
                  AND subject_id = :subject_id
                  AND attendance_date BETWEEN :start_date AND :end_date
                GROUP BY attendance_date
                ORDER BY attendance_date ASC";

        $stmt = $this->prepareAndExecute($sql, [
            ':class_id' => $classId,
            ':subject_id' => $subjectId,
            ':start_date' => $startDate,
            ':end_date' => $endDate,
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function getStudentTotals(int $classId, int $subjectId, string $startDate, string $endDate): array
    {
        $sql = "SELECT u.user_id AS student_id,
                       u.full_name,
                       u.email,
                       SUM(status = 'Present') AS present_count,
                       SUM(status = 'Absent') AS absent_count,
                       SUM(status = 'Late') AS late_count,
                       COUNT(*) AS session_count
                FROM attendance att
                INNER JOIN users u ON u.user_id = att.student_id
                WHERE att.class_id = :class_id
                  AND att.subject_id = :subject_id
                  AND att.attendance_date BETWEEN :start_date AND :end_date
                GROUP BY u.user_id, u.full_name, u.email
                ORDER BY absent_count DESC, late_count DESC, u.full_name ASC";

        $stmt = $this->prepareAndExecute($sql, [
            ':class_id' => $classId,
            ':subject_id' => $subjectId,
            ':start_date' => $startDate,
            ':end_date' => $endDate,
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function getDetailedRows(int $classId, int $subjectId, string $startDate, string $endDate): array
    {
        $sql = 'SELECT att.attendance_date,
                       u.full_name,
                       u.email,
                       att.status
                FROM attendance att
                INNER JOIN users u ON u.user_id = att.student_id
                WHERE att.class_id = :class_id
                  AND att.subject_id = :subject_id
                  AND att.attendance_date BETWEEN :start_date AND :end_date
                ORDER BY att.attendance_date ASC, u.full_name ASC';

        $stmt = $this->prepareAndExecute($sql, [
            ':class_id' => $classId,
            ':subject_id' => $subjectId,
            ':start_date' => $startDate,
            ':end_date' => $endDate,
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function getStudentAttendanceHistory(int $studentId, int $classId, int $limit = 30): array
    {
        $sql = 'SELECT att.attendance_id, att.attendance_date, att.status,
                       sub.subject_name,
                       DATE_FORMAT(att.attendance_date, "%d/%m/%Y") AS formatted_date
                FROM attendance att
                INNER JOIN subjects sub ON sub.subject_id = att.subject_id
                WHERE att.student_id = :student_id
                  AND att.class_id = :class_id
                ORDER BY att.attendance_date DESC
                LIMIT :limit';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':student_id', $studentId, PDO::PARAM_INT);
        $stmt->bindValue(':class_id', $classId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    private function prepareAndExecute(string $sql, array $params): PDOStatement
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt;
    }
}
