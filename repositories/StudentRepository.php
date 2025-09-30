<?php
namespace repositories;

use \core\Database;
use \PDO;

class StudentRepository
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Lấy thông tin chi tiết của học sinh từ user_id
     */
    public function findStudentInfoByUserId($userId)
    {
        $stmt = $this->db->prepare("SELECT s.student_id, s.full_name FROM students s WHERE s.user_id = ?");
        $stmt->execute([$userId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Tính điểm GPA của một học sinh (ĐÃ SỬA LỖI)
     */
    public function getStudentGPA($studentId)
    {
        // Giả sử có bảng grades và grade_types với trọng số
        $sql = "SELECT SUM(g.score * gt.weight) / SUM(gt.weight) AS gpa
                FROM grades g
                JOIN grade_types gt ON g.type_id = gt.type_id
                WHERE g.student_id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$studentId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        // --- PHẦN SỬA LỖI ---
        // Kiểm tra xem kết quả GPA có phải là null không TRƯỚC KHI làm tròn.
        // Điều này xảy ra khi học sinh chưa có điểm nào.
        if ($result && $result['gpa'] !== null) {
            return round((float)$result['gpa'], 2);
        }

        // Nếu không có điểm, trả về null.
        return null;
    }

    /**
     * Lấy bảng điểm chi tiết của học sinh
     */
    public function getStudentGrades($studentId)
    {
        $sql = "SELECT sub.subject_name, t.full_name AS teacher_name, 
                       (SUM(g.score * gt.weight) / SUM(gt.weight)) AS average_score
                FROM grades g
                JOIN subjects sub ON g.subject_id = sub.subject_id
                JOIN teachers t ON g.teacher_id = t.teacher_id
                JOIN grade_types gt ON g.type_id = gt.type_id
                WHERE g.student_id = ?
                GROUP BY sub.subject_id, sub.subject_name, t.full_name
                ORDER BY sub.subject_name";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$studentId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Các hàm khác để lấy tỷ lệ chuyên cần, xếp hạng, lịch học... sẽ được thêm vào đây
}
