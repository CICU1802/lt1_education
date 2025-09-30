<?php
namespace services;

use \core\Database;
use \services\ActivityLogService;

class GradeService
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Thêm hoặc cập nhật điểm cho học sinh.
     */
    public function addOrUpdateGrade($studentId, $subjectId, $typeId, $score)
    {
        try {
            // Logic thêm/sửa điểm sẽ ở đây (ví dụ)
            // INSERT INTO grades (...) VALUES (...) ON DUPLICATE KEY UPDATE score = ...;
            
            // --- Ghi lại hoạt động ---
            $teacherId = $_SESSION['user_id'];
            
            // Lấy thông tin cần thiết cho mô tả
            $teacherName = $this->getUserFullName($teacherId);
            $studentName = $this->getUserFullName($studentId, 'student'); // Cần viết hàm này
            $subjectName = $this->getSubjectName($subjectId); // Cần viết hàm này

            $description = "Giáo viên '{$teacherName}' đã cập nhật điểm môn {$subjectName} cho học sinh '{$studentName}'.";
            ActivityLogService::log('GRADE_UPDATE', $description, $teacherId);

            return true;
        } catch (\PDOException $e) {
            error_log("GradeService Error: " . $e->getMessage());
            return false;
        }
    }

    // Các hàm phụ trợ để lấy tên (cần được hoàn thiện)
    private function getUserFullName($userId, $role) { /* ... */ return "Tên Người Dùng"; }
    private function getSubjectName($subjectId) { /* ... */ return "Tên Môn Học"; }
}
