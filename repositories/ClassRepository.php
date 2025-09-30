<?php
namespace repositories;

use \core\Database;
use \PDO;

class ClassRepository
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Lấy danh sách tất cả các lớp học kèm thông tin chi tiết.
     */
    public function findAllWithDetails()
    {
        $sql = "
            SELECT
                c.class_id,
                c.class_name,
                t.full_name AS homeroom_teacher_name,
                ay.year_name AS academic_year_name,
                (SELECT COUNT(*) FROM student_classes sc WHERE sc.class_id = c.class_id) AS student_count
            FROM classes c
            LEFT JOIN teachers t ON c.homeroom_teacher_id = t.teacher_id
            LEFT JOIN academic_years ay ON c.academic_year_id = ay.year_id
            ORDER BY ay.year_name DESC, c.class_name ASC
        ";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Lấy danh sách tất cả giáo viên để làm dropdown.
     */
    public function getAllTeachers() {
        return $this->db->query("SELECT teacher_id, full_name FROM teachers ORDER BY full_name")->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Lấy danh sách tất cả năm học để làm dropdown.
     */
    public function getAllAcademicYears() {
        return $this->db->query("SELECT year_id, year_name FROM academic_years ORDER BY year_name DESC")->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Lấy thông tin một lớp bằng ID.
     */
    public function findById($classId)
    {
        $stmt = $this->db->prepare("SELECT * FROM classes WHERE class_id = ?");
        $stmt->execute([$classId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function findDetailsById($classId) {
        $sql = "SELECT c.class_id, c.class_name, c.academic_year_id, t.full_name AS homeroom_teacher_name, ay.year_name 
                FROM classes c
                LEFT JOIN teachers t ON c.homeroom_teacher_id = t.teacher_id
                LEFT JOIN academic_years ay ON c.academic_year_id = ay.year_id
                WHERE c.class_id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$classId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function findStudentsInClass($classId) {
        $sql = "SELECT s.student_id, s.student_code, s.full_name 
                FROM students s
                JOIN student_classes sc ON s.student_id = sc.student_id
                WHERE sc.class_id = ? ORDER BY s.full_name";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$classId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findStudentsNotInClass($classId) {
        $sql = "SELECT s.student_id, s.full_name, s.student_code FROM students s 
                WHERE s.student_id NOT IN (SELECT sc.student_id FROM student_classes sc WHERE sc.class_id = ?)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$classId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function findAssignedTeachers($classId) {
        $sql = "SELECT ta.assignment_id, t.full_name as teacher_name, s.subject_name 
                FROM teacher_assignments ta
                JOIN teachers t ON ta.teacher_id = t.teacher_id
                JOIN subjects s ON ta.subject_id = s.subject_id
                WHERE ta.class_id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$classId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getAllSubjects() {
        return $this->db->query("SELECT subject_id, subject_name FROM subjects ORDER BY subject_name")->fetchAll(PDO::FETCH_ASSOC);
    }
}
