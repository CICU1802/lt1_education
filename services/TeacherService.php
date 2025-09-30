<?php
namespace services;

use \core\Database;
use \services\ActivityLogService;

class TeacherService
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Phân công giáo viên dạy một lớp.
     */
    public function assignTeacherToClass($teacherId, $classId, $subjectId)
    {
        try {
            // Logic phân công giảng dạy (INSERT vào bảng teacher_assignments)
            
            // --- Ghi lại hoạt động ---
            $adminId = $_SESSION['user_id'];
            $adminName = $_SESSION['username'];
            
            // Lấy thông tin cần thiết
            $teacherName = $this->getUserFullName($teacherId); // Cần viết hàm này
            $className = $this->getClassName($classId); // Cần viết hàm này
            $subjectName = $this->getSubjectName($subjectId); // Cần viết hàm này

            $description = "Admin '{$adminName}' đã phân công giáo viên '{$teacherName}' dạy môn {$subjectName} cho lớp {$className}.";
            ActivityLogService::log('TEACHER_ASSIGN', $description, $adminId);

            return true;
        } catch (\PDOException $e) {
            error_log("TeacherService Error: " . $e->getMessage());
            return false;
        }
    }
    
    // Các hàm phụ trợ (cần được hoàn thiện)
    private function getUserFullName($userId) { /* ... */ return "Tên Giáo Viên"; }
    private function getClassName($classId) { /* ... */ return "Tên Lớp"; }
    private function getSubjectName($subjectId) { /* ... */ return "Tên Môn Học"; }
}
