<?php

declare(strict_types=1);

namespace App\Repositories\Admin;

use App\Core\Database;
use App\Models\Classroom;
use App\Models\Subject;
use App\Models\User;
use App\Models\Reports\ClassAcademicPerformance;
use App\Models\Reports\ClassAttendanceStatistic;
use App\Models\Reports\GradeDistributionBucket;
use App\Models\Reports\OverallStatistic;
use App\Models\Reports\StudentPerformance;
use App\Models\Reports\TeacherQualityStatistic;
use App\Repositories\Concerns\HydratesModels;
use App\Repositories\Interfaces\ReportRepositoryInterface;
use PDO;
use RuntimeException;

class ReportRepository implements ReportRepositoryInterface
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
     * @return list<ClassAcademicPerformance>
     */
    public function getAcademicPerformanceByClass(?int $classId = null, ?int $subjectId = null): array
    {
        $sql = '
            SELECT 
                c.class_id,
                c.class_name,
                s.subject_id,
                s.subject_name,
                COUNT(DISTINCT e.student_id) AS total_students,
                ROUND(AVG(g.score), 2) AS average_grade,
                ROUND(MIN(g.score), 2) AS min_grade,
                ROUND(MAX(g.score), 2) AS max_grade,
                SUM(CASE WHEN g.score >= 8 THEN 1 ELSE 0 END) AS excellent_count,
                SUM(CASE WHEN g.score >= 6.5 AND g.score < 8 THEN 1 ELSE 0 END) AS good_count,
                SUM(CASE WHEN g.score >= 5 AND g.score < 6.5 THEN 1 ELSE 0 END) AS average_count,
                SUM(CASE WHEN g.score < 5 THEN 1 ELSE 0 END) AS below_average_count
            FROM classes c
            INNER JOIN enrollments e ON c.class_id = e.class_id
            LEFT JOIN grades g ON e.student_id = g.student_id
            LEFT JOIN grade_columns gc ON g.column_id = gc.column_id AND c.class_id = gc.class_id
            LEFT JOIN subjects s ON gc.subject_id = s.subject_id
        ';

        $conditions = [];
        $params = [];

        if ($classId !== null) {
            $conditions[] = 'c.class_id = :class_id';
            $params[':class_id'] = $classId;
        }

        if ($subjectId !== null) {
            $conditions[] = 's.subject_id = :subject_id';
            $params[':subject_id'] = $subjectId;
        }

        if ($conditions !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }

        $sql .= ' GROUP BY c.class_id, c.class_name, s.subject_id, s.subject_name
                  ORDER BY c.class_name ASC, s.subject_name ASC';

        $statement = $this->pdo->prepare($sql);
        foreach ($params as $name => $value) {
            $statement->bindValue($name, $value, PDO::PARAM_INT);
        }

        $statement->execute();

        /** @var list<ClassAcademicPerformance> $rows */
        $rows = $this->hydrateMany($statement, ClassAcademicPerformance::class);

        return $rows;
    }

    /**
     * @return list<ClassAttendanceStatistic>
     */
    public function getAttendanceStatistics(?int $classId = null, ?string $startDate = null, ?string $endDate = null): array
    {
        $sql = '
            SELECT 
                c.class_id,
                c.class_name,
                COUNT(DISTINCT e.student_id) AS total_students,
                COUNT(DISTINCT a.attendance_date) AS total_sessions,
                SUM(CASE WHEN a.status = "present" THEN 1 ELSE 0 END) AS present_count,
                SUM(CASE WHEN a.status = "absent" THEN 1 ELSE 0 END) AS absent_count,
                SUM(CASE WHEN a.status = "late" THEN 1 ELSE 0 END) AS late_count,
                SUM(CASE WHEN a.status = "excused" THEN 1 ELSE 0 END) AS excused_count,
                ROUND(
                    (SUM(CASE WHEN a.status = "present" THEN 1 ELSE 0 END) * 100.0) /
                    NULLIF(COUNT(a.attendance_id), 0), 2
                ) AS attendance_rate
            FROM classes c
            INNER JOIN enrollments e ON c.class_id = e.class_id
            LEFT JOIN attendance a ON e.student_id = a.student_id AND c.class_id = a.class_id
        ';

        $conditions = [];
        $params = [];

        if ($classId !== null) {
            $conditions[] = 'c.class_id = :class_id';
            $params[':class_id'] = $classId;
        }

        if ($startDate !== null) {
            $conditions[] = 'a.attendance_date >= :start_date';
            $params[':start_date'] = $startDate;
        }

        if ($endDate !== null) {
            $conditions[] = 'a.attendance_date <= :end_date';
            $params[':end_date'] = $endDate;
        }

        if ($conditions !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }

        $sql .= ' GROUP BY c.class_id, c.class_name
                  ORDER BY c.class_name ASC';

        $statement = $this->pdo->prepare($sql);
        foreach ($params as $name => $value) {
            $parameterType = str_contains($name, 'date') ? PDO::PARAM_STR : PDO::PARAM_INT;
            $statement->bindValue($name, $value, $parameterType);
        }

        $statement->execute();

        /** @var list<ClassAttendanceStatistic> $rows */
        $rows = $this->hydrateMany($statement, ClassAttendanceStatistic::class);

        return $rows;
    }

    /**
     * @return list<TeacherQualityStatistic>
     */
    public function getTeachingQualityReport(?int $teacherId = null): array
    {
        $sql = '
            SELECT 
                u.user_id AS teacher_id,
                u.full_name AS teacher_name,
                COUNT(DISTINCT a.class_id) AS total_classes,
                COUNT(DISTINCT s.subject_id) AS total_subjects,
                COUNT(DISTINCT e.student_id) AS total_students,
                ROUND(AVG(g.score), 2) AS average_student_grade,
                COUNT(DISTINCT at.attendance_id) AS total_attendance_records,
                ROUND(
                    (SUM(CASE WHEN at.status = "present" THEN 1 ELSE 0 END) * 100.0) /
                    NULLIF(COUNT(at.attendance_id), 0), 2
                ) AS class_attendance_rate
            FROM users u
            INNER JOIN assignments a ON u.user_id = a.teacher_id
            INNER JOIN classes c ON a.class_id = c.class_id
            LEFT JOIN subjects s ON a.subject_id = s.subject_id
            LEFT JOIN enrollments e ON c.class_id = e.class_id
            LEFT JOIN grade_columns gc ON c.class_id = gc.class_id AND s.subject_id = gc.subject_id
            LEFT JOIN grades g ON e.student_id = g.student_id AND gc.column_id = g.column_id
            LEFT JOIN attendance at ON c.class_id = at.class_id
            WHERE u.role_id = 2
        ';

        if ($teacherId !== null) {
            $sql .= ' AND u.user_id = :teacher_id';
        }

        $sql .= ' GROUP BY u.user_id, u.full_name
                  ORDER BY u.full_name ASC';

        $statement = $this->pdo->prepare($sql);
        if ($teacherId !== null) {
            $statement->bindValue(':teacher_id', $teacherId, PDO::PARAM_INT);
        }

        $statement->execute();

        /** @var list<TeacherQualityStatistic> $rows */
        $rows = $this->hydrateMany($statement, TeacherQualityStatistic::class);

        return $rows;
    }

    /**
     * @return list<StudentPerformance>
     */
    public function getStudentPerformanceByClass(int $classId): array
    {
        $sql = '
            SELECT 
                u.user_id,
                u.full_name,
                u.email,
                COUNT(DISTINCT g.column_id) AS total_grades,
                ROUND(AVG(g.score), 2) AS average_grade,
                SUM(CASE WHEN a.status = "present" THEN 1 ELSE 0 END) AS present_count,
                SUM(CASE WHEN a.status = "absent" THEN 1 ELSE 0 END) AS absent_count,
                SUM(CASE WHEN a.status = "late" THEN 1 ELSE 0 END) AS late_count,
                COUNT(DISTINCT a.attendance_date) AS total_sessions,
                ROUND(
                    (SUM(CASE WHEN a.status = "present" THEN 1 ELSE 0 END) * 100.0) /
                    NULLIF(COUNT(a.attendance_id), 0), 2
                ) AS attendance_rate
            FROM users u
            INNER JOIN enrollments e ON u.user_id = e.student_id
            LEFT JOIN grade_columns gc ON e.class_id = gc.class_id
            LEFT JOIN grades g ON u.user_id = g.student_id AND gc.column_id = g.column_id
            LEFT JOIN attendance a ON u.user_id = a.student_id AND e.class_id = a.class_id
            WHERE e.class_id = :class_id AND u.role_id = 3
            GROUP BY u.user_id, u.full_name, u.email
            ORDER BY u.full_name ASC
        ';

        $statement = $this->pdo->prepare($sql);
        $statement->bindValue(':class_id', $classId, PDO::PARAM_INT);
        $statement->execute();

        /** @var list<StudentPerformance> $rows */
        $rows = $this->hydrateMany($statement, StudentPerformance::class);

        return $rows;
    }

    public function getOverallStatistics(): OverallStatistic
    {
        $sql = '
            SELECT 
                (SELECT COUNT(*) FROM users WHERE role_id = 3) AS total_students,
                (SELECT COUNT(*) FROM users WHERE role_id = 2) AS total_teachers,
                (SELECT COUNT(*) FROM classes) AS total_classes,
                (SELECT COUNT(*) FROM subjects) AS total_subjects,
                (SELECT COUNT(*) FROM documents) AS total_documents,
                (SELECT ROUND(AVG(score), 2) FROM grades) AS overall_average_grade,
                (SELECT COUNT(*) FROM attendance WHERE status = "present") AS total_present,
                (SELECT COUNT(*) FROM attendance) AS total_attendance_records,
                ROUND(
                    ((SELECT COUNT(*) FROM attendance WHERE status = "present") * 100.0) /
                    NULLIF((SELECT COUNT(*) FROM attendance), 0), 2
                ) AS overall_attendance_rate
        ';

        $statement = $this->pdo->query($sql);

        /** @var OverallStatistic|null $statistic */
        $statistic = $this->hydrateOne($statement, OverallStatistic::class);

        return $statistic ?? new OverallStatistic();
    }

    /**
     * @return list<GradeDistributionBucket>
     */
    public function getGradeDistribution(?int $classId = null, ?int $subjectId = null): array
    {
        $sql = '
            SELECT 
                CASE 
                    WHEN g.score >= 9 THEN "9-10 (Xuất sắc)"
                    WHEN g.score >= 8 THEN "8-9 (Giỏi)"
                    WHEN g.score >= 6.5 THEN "6.5-8 (Khá)"
                    WHEN g.score >= 5 THEN "5-6.5 (Trung bình)"
                    ELSE "0-5 (Yếu)"
                END AS grade_range,
                COUNT(*) AS count
            FROM grades g
            INNER JOIN grade_columns gc ON g.column_id = gc.column_id
            WHERE 1 = 1
        ';

        $params = [];

        if ($classId !== null) {
            $sql .= ' AND gc.class_id = :class_id';
            $params[':class_id'] = $classId;
        }

        if ($subjectId !== null) {
            $sql .= ' AND gc.subject_id = :subject_id';
            $params[':subject_id'] = $subjectId;
        }

        $sql .= ' GROUP BY grade_range
                  ORDER BY 
                      CASE grade_range
                          WHEN "9-10 (Xuất sắc)" THEN 1
                          WHEN "8-9 (Giỏi)" THEN 2
                          WHEN "6.5-8 (Khá)" THEN 3
                          WHEN "5-6.5 (Trung bình)" THEN 4
                          WHEN "0-5 (Yếu)" THEN 5
                      END';

        $statement = $this->pdo->prepare($sql);
        foreach ($params as $name => $value) {
            $statement->bindValue($name, $value, PDO::PARAM_INT);
        }

        $statement->execute();

        /** @var list<GradeDistributionBucket> $rows */
        $rows = $this->hydrateMany($statement, GradeDistributionBucket::class);

        return $rows;
    }

    /**
     * @return list<Classroom>
     */
    public function getAllClasses(): array
    {
        $statement = $this->pdo->query('SELECT class_id, class_name FROM classes ORDER BY class_name ASC');

        /** @var list<Classroom> $classes */
        $classes = $this->hydrateMany($statement, Classroom::class);

        return $classes;
    }

    /**
     * @return list<Subject>
     */
    public function getAllSubjects(): array
    {
        $statement = $this->pdo->query('SELECT subject_id, subject_name FROM subjects ORDER BY subject_name ASC');

        /** @var list<Subject> $subjects */
        $subjects = $this->hydrateMany($statement, Subject::class);

        return $subjects;
    }

    /**
     * @return list<User>
     */
    public function getAllTeachers(): array
    {
        $statement = $this->pdo->query('
            SELECT user_id, full_name 
            FROM users 
            WHERE role_id = 2 
            ORDER BY full_name ASC
        ');

        /** @var list<User> $teachers */
        $teachers = $this->hydrateMany($statement, User::class);

        return $teachers;
    }
}
