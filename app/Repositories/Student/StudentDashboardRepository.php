<?php

declare(strict_types=1);

namespace App\Repositories\Student;

use App\Core\Database as AppDatabase;
use App\Repositories\Interfaces\StudentDashboardRepositoryInterface;
use PDO;
use RuntimeException;

class StudentDashboardRepository implements StudentDashboardRepositoryInterface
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

    public function getStudentInfo(int $studentId): ?array
    {
        $sql = 'SELECT u.user_id, u.full_name, u.email, u.phone_number, u.date_of_birth, u.address,
                       c.class_id, c.class_name, c.grade_level,
                       c.homeroom_teacher_id,
                       hr.full_name AS homeroom_teacher_name,
                       hr.email AS homeroom_teacher_email,
                       hr.phone_number AS homeroom_teacher_phone
                FROM users u
                LEFT JOIN enrollments e ON e.student_id = u.user_id
                LEFT JOIN classes c ON c.class_id = e.class_id
                LEFT JOIN users hr ON hr.user_id = c.homeroom_teacher_id
                WHERE u.user_id = :student_id
                LIMIT 1';

        $statement = $this->pdo->prepare($sql);
        $statement->bindValue(':student_id', $studentId, PDO::PARAM_INT);
        $statement->execute();

        $row = $statement->fetch(PDO::FETCH_ASSOC) ?: null;

        return $row ?: null;
    }

    public function getClassmates(int $classId, int $excludeStudentId, int $limit = 5): array
    {
        $sql = 'SELECT u.user_id, u.full_name, u.email
                FROM enrollments e
                INNER JOIN users u ON u.user_id = e.student_id
                WHERE e.class_id = :class_id AND e.student_id <> :student_id
                ORDER BY u.full_name ASC
                LIMIT :limit';

        $statement = $this->pdo->prepare($sql);
        $statement->bindValue(':class_id', $classId, PDO::PARAM_INT);
        $statement->bindValue(':student_id', $excludeStudentId, PDO::PARAM_INT);
        $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function getClassSchedule(int $classId): array
    {
        $sql = 'SELECT s.schedule_id, s.day_of_week, s.start_time, s.end_time,
                       s.subject_id, sub.subject_name,
                       s.teacher_id,
                       t.full_name AS teacher_name
                FROM schedules s
                INNER JOIN subjects sub ON sub.subject_id = s.subject_id
                LEFT JOIN users t ON t.user_id = s.teacher_id
                WHERE s.class_id = :class_id
                ORDER BY FIELD(s.day_of_week, "Monday","Tuesday","Wednesday","Thursday","Friday","Saturday","Sunday"),
                         s.start_time ASC';

        $statement = $this->pdo->prepare($sql);
        $statement->bindValue(':class_id', $classId, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function getRecentDocuments(int $classId, int $limit = 5): array
    {
        $sql = $this->buildDocumentBaseSelect() . ' ORDER BY d.uploaded_at DESC LIMIT :limit';

        $statement = $this->pdo->prepare($sql);
        $statement->bindValue(':class_id', $classId, PDO::PARAM_INT);
        $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function getDocumentsForClass(int $classId, ?int $subjectId = null, int $limit = 50, int $offset = 0, ?string $search = null): array
    {
        $params = [':class_id' => $classId];
        $filters = $this->buildDocumentFilters($params, $subjectId, $search);

        $sql = $this->buildDocumentBaseSelect() . $filters . ' ORDER BY d.uploaded_at DESC LIMIT :limit OFFSET :offset';
        $statement = $this->pdo->prepare($sql);
        foreach ($params as $name => $value) {
            $statement->bindValue($name, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function countDocumentsForClass(int $classId, ?int $subjectId = null, ?string $search = null): int
    {
        $params = [':class_id' => $classId];
        $filters = $this->buildDocumentFilters($params, $subjectId, $search);

        $sql = 'SELECT COUNT(*) FROM documents d
                INNER JOIN subjects sub ON sub.subject_id = d.subject_id
                WHERE d.class_id = :class_id' . $filters;

        $statement = $this->pdo->prepare($sql);
        foreach ($params as $name => $value) {
            $statement->bindValue($name, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $statement->execute();

        return (int) $statement->fetchColumn();
    }

    public function getDocumentSubjectSummary(int $classId, ?int $subjectId = null, ?string $search = null, int $limit = 5): array
    {
        $params = [':class_id' => $classId];
        $filters = $this->buildDocumentFilters($params, $subjectId, $search);

        $sql = 'SELECT sub.subject_name, COUNT(*) AS document_count
                FROM documents d
                INNER JOIN subjects sub ON sub.subject_id = d.subject_id
                WHERE d.class_id = :class_id' . $filters . '
                GROUP BY sub.subject_name
                ORDER BY document_count DESC
                LIMIT :summary_limit';

        $statement = $this->pdo->prepare($sql);
        foreach ($params as $name => $value) {
            $statement->bindValue($name, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $statement->bindValue(':summary_limit', $limit, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    protected function buildDocumentBaseSelect(): string
    {
        return 'SELECT d.document_id, d.title, d.file_path, d.file_type, d.uploaded_at,
                       d.subject_id, sub.subject_name,
                       d.uploaded_by_id,
                       u.full_name AS author_name
                FROM documents d
                INNER JOIN subjects sub ON sub.subject_id = d.subject_id
                LEFT JOIN users u ON u.user_id = d.uploaded_by_id
                WHERE d.class_id = :class_id';
    }

    protected function buildDocumentFilters(array &$params, ?int $subjectId, ?string $search): string
    {
        $clauses = '';

        if ($subjectId !== null) {
            $clauses .= ' AND d.subject_id = :subject_id';
            $params[':subject_id'] = $subjectId;
        }

        if ($search !== null && $search !== '') {
            $clauses .= ' AND (d.title LIKE :search OR sub.subject_name LIKE :search)';
            $params[':search'] = '%' . $search . '%';
        }

        return $clauses;
    }

    public function getClassSubjects(int $classId): array
    {
        $sql = 'SELECT DISTINCT sub.subject_id, sub.subject_name
                FROM schedules s
                INNER JOIN subjects sub ON sub.subject_id = s.subject_id
                WHERE s.class_id = :class_id
                ORDER BY sub.subject_name ASC';

        $statement = $this->pdo->prepare($sql);
        $statement->bindValue(':class_id', $classId, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function getAnnouncements(int $limit = 3): array
    {
        $sql = 'SELECT a.announcement_id, a.title, a.content, a.target_role, a.created_at,
                       a.author_id, u.full_name AS author_name
                FROM announcements a
                LEFT JOIN users u ON u.user_id = a.author_id
                WHERE a.target_role IN ("ALL", "STUDENT")
                ORDER BY a.created_at DESC
                LIMIT :limit';

        $statement = $this->pdo->prepare($sql);
        $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function getGradeColumnsAndGrades(int $studentId): array
    {
        $sql = 'SELECT gc.column_id, gc.class_id, gc.subject_id, gc.column_name, gc.weight,
                       sub.subject_name,
                       g.grade_id, g.score, g.grade_date
                FROM grade_columns gc
                INNER JOIN enrollments e ON e.class_id = gc.class_id AND e.student_id = :student_id_enrollment
                INNER JOIN subjects sub ON sub.subject_id = gc.subject_id
                LEFT JOIN grades g ON g.column_id = gc.column_id AND g.student_id = :student_id_grade
                ORDER BY (g.grade_date IS NULL) ASC, g.grade_date DESC, gc.column_name ASC';

        $statement = $this->pdo->prepare($sql);
        $statement->bindValue(':student_id_enrollment', $studentId, PDO::PARAM_INT);
        $statement->bindValue(':student_id_grade', $studentId, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function updateStudentProfile(int $studentId, array $fields): bool
    {
        $allowed = ['full_name', 'email', 'phone_number', 'address', 'date_of_birth'];
        $columns = [];
        $params = [':student_id' => $studentId];

        foreach ($allowed as $column) {
            if (array_key_exists($column, $fields)) {
                $param = ':' . $column;
                $columns[] = "$column = $param";
                $params[$param] = $fields[$column];
            }
        }

        if ($columns === []) {
            return false;
        }

        $sql = 'UPDATE users SET ' . implode(', ', $columns) . ' WHERE user_id = :student_id LIMIT 1';
        $statement = $this->pdo->prepare($sql);

        return $statement->execute($params);
    }

    public function emailExistsForAnotherUser(string $email, int $excludeUserId): bool
    {
        $sql = 'SELECT 1 FROM users WHERE email = :email AND user_id <> :exclude LIMIT 1';
        $statement = $this->pdo->prepare($sql);
        $statement->bindValue(':email', $email, PDO::PARAM_STR);
        $statement->bindValue(':exclude', $excludeUserId, PDO::PARAM_INT);
        $statement->execute();

        return (bool) $statement->fetchColumn();
    }

    public function getAttendanceSummary(int $studentId, string $startDate, string $endDate): array
    {
        $sql = "SELECT COUNT(*) AS total_sessions,
                       SUM(att.status = 'Present') AS present_count,
                       SUM(att.status = 'Absent') AS absent_count,
                       SUM(att.status = 'Late') AS late_count
                FROM attendance att
                WHERE att.student_id = :student_id
                  AND att.attendance_date BETWEEN :start_date AND :end_date";

        $statement = $this->pdo->prepare($sql);
        $statement->bindValue(':student_id', $studentId, PDO::PARAM_INT);
        $statement->bindValue(':start_date', $startDate, PDO::PARAM_STR);
        $statement->bindValue(':end_date', $endDate, PDO::PARAM_STR);
        $statement->execute();

        $row = $statement->fetch(PDO::FETCH_ASSOC) ?: [];

        return [
            'total_sessions' => (int) ($row['total_sessions'] ?? 0),
            'present_count' => (int) ($row['present_count'] ?? 0),
            'absent_count' => (int) ($row['absent_count'] ?? 0),
            'late_count' => (int) ($row['late_count'] ?? 0),
        ];
    }

    public function getAttendanceTimeline(int $studentId, string $startDate, string $endDate): array
    {
        $sql = "SELECT att.attendance_date AS day,
                       SUM(att.status = 'Present') AS present_count,
                       SUM(att.status = 'Absent') AS absent_count,
                       SUM(att.status = 'Late') AS late_count,
                       COUNT(*) AS session_count
                FROM attendance att
                WHERE att.student_id = :student_id
                  AND att.attendance_date BETWEEN :start_date AND :end_date
                GROUP BY att.attendance_date
                ORDER BY att.attendance_date ASC";

        $statement = $this->pdo->prepare($sql);
        $statement->bindValue(':student_id', $studentId, PDO::PARAM_INT);
        $statement->bindValue(':start_date', $startDate, PDO::PARAM_STR);
        $statement->bindValue(':end_date', $endDate, PDO::PARAM_STR);
        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }
}
