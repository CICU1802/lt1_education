<?php
namespace repositories;

use \core\Database;
use \PDO;

class ReportRepository
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }
    
    /**
     * Lấy các chỉ số thống kê tổng quan cho trang báo cáo.
     * Tính GPA trung bình, đếm số HS Giỏi.
     */
    public function getOverallStats()
    {
        $sql = "
            WITH StudentGPAs AS (
                SELECT
                    s.student_id,
                    SUM(g.score * gt.weight) / SUM(gt.weight) AS gpa
                FROM grades g
                JOIN students s ON g.student_id = s.student_id
                JOIN grade_types gt ON g.type_id = gt.type_id
                -- Join để lọc theo năm học hiện tại (nếu cần)
                JOIN student_classes sc ON s.student_id = sc.student_id
                JOIN classes c ON sc.class_id = c.class_id
                WHERE c.academic_year_id = (SELECT year_id FROM academic_years WHERE is_active = 1)
                GROUP BY s.student_id
                HAVING gpa IS NOT NULL
            )
            SELECT
                AVG(gpa) AS overall_gpa,
                COUNT(CASE WHEN gpa >= 8.5 THEN 1 END) AS excellent_students_count
            FROM StudentGPAs;
        ";
        $stmt = $this->db->query($sql);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }


    /**
     * Tính điểm trung bình chung (GPA) của từng học sinh trong năm học hiện tại.
     * Công thức: SUM(score * weight) / SUM(weight)
     */
    public function calculateAllStudentGPAs()
    {
        $sql = "
            SELECT
                s.student_id,
                s.full_name,
                SUM(g.score * gt.weight) / SUM(gt.weight) AS gpa
            FROM grades g
            JOIN students s ON g.student_id = s.student_id
            JOIN grade_types gt ON g.type_id = gt.type_id
            JOIN subjects subj ON g.subject_id = subj.subject_id
            JOIN teacher_assignments ta ON g.subject_id = ta.subject_id AND g.teacher_id = ta.teacher_id
            WHERE ta.academic_year_id = (SELECT year_id FROM academic_years WHERE is_active = 1)
            GROUP BY s.student_id, s.full_name
        ";
        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Tính điểm trung bình chung (GPA) của từng lớp trong năm học hiện tại.
     */
    public function calculateAllClassGPAs()
    {
        $sql = "
            WITH StudentGPA AS (
                SELECT
                    g.student_id,
                    SUM(g.score * gt.weight) / SUM(gt.weight) AS gpa
                FROM grades g
                JOIN grade_types gt ON g.type_id = gt.type_id
                GROUP BY g.student_id
            )
            SELECT
                c.class_name,
                AVG(sg.gpa) AS average_gpa
            FROM classes c
            JOIN student_classes sc ON c.class_id = sc.class_id
            JOIN StudentGPA sg ON sc.student_id = sg.student_id
            WHERE c.academic_year_id = (SELECT year_id FROM academic_years WHERE is_active = 1)
            GROUP BY c.class_id, c.class_name
            ORDER BY average_gpa DESC
        ";
        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Lấy tất cả điểm số theo từng môn học.
     */
    public function getAllGradesBySubject()
    {
        $sql = "
            SELECT s.subject_name, g.score
            FROM grades g
            JOIN subjects s ON g.subject_id = s.subject_id
        ";
        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    // === CÁC HÀM MỚI CHO BÁO CÁO CHI TIẾT ===

    /**
     * Lấy Top N học sinh có GPA cao nhất.
     */
    public function getTopPerformingStudents($limit = 10)
    {
        // Sử dụng lại hàm đã có để tính GPA
        $studentGPAs = $this->calculateAllStudentGPAs();
        // Sắp xếp và lấy top N
        usort($studentGPAs, fn($a, $b) => $b['gpa'] <=> $a['gpa']);
        return array_slice($studentGPAs, 0, $limit);
    }

    /**
     * Tìm học sinh cần cảnh báo (có nhiều hơn X môn dưới điểm Y).
     */
    public function getAtRiskStudents($gradeThreshold = 5.0, $subjectCountThreshold = 2)
    {
        $sql = "
            SELECT s.student_id, s.full_name, s.student_code, COUNT(g.grade_id) as low_grade_count
            FROM students s
            JOIN grades g ON s.student_id = g.student_id
            WHERE g.score < :grade_threshold
            GROUP BY s.student_id, s.full_name, s.student_code
            HAVING low_grade_count >= :subject_count_threshold
            ORDER BY low_grade_count DESC
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':grade_threshold', $gradeThreshold);
        $stmt->bindValue(':subject_count_threshold', $subjectCountThreshold, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Lấy thống kê phân công của giáo viên.
     */
    public function getTeacherAssignmentStats()
    {
        $sql = "
            SELECT 
                t.full_name,
                COUNT(ta.assignment_id) as assignment_count
            FROM teachers t
            LEFT JOIN teacher_assignments ta ON t.teacher_id = ta.teacher_id
            GROUP BY t.teacher_id, t.full_name
            ORDER BY assignment_count DESC
        ";
        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Lấy toàn bộ điểm của một lớp cụ thể.
     */
    public function getGradesForClass($classId)
    {
        $sql = "
            SELECT 
                s.student_id, s.full_name AS student_name,
                subj.subject_id, subj.subject_name,
                -- Tính điểm trung bình môn có trọng số cho mỗi học sinh
                SUM(g.score * gt.weight) / SUM(gt.weight) as average_score
            FROM grades g
            JOIN students s ON g.student_id = s.student_id
            JOIN subjects subj ON g.subject_id = subj.subject_id
            JOIN grade_types gt ON g.type_id = gt.type_id
            WHERE s.student_id IN (SELECT student_id FROM student_classes WHERE class_id = ?)
            GROUP BY s.student_id, s.full_name, subj.subject_id, subj.subject_name
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$classId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
