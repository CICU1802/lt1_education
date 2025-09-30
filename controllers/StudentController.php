<?php
namespace controllers;

use core\Controller;
use services\StudentService;

class StudentController extends Controller
{
    private $studentService;

    public function __construct()
    {
        parent::__construct();
        $this->studentService = new StudentService();
    }

    /**
     * Hiển thị trang Bảng điều khiển của học sinh
     */
    public function dashboard()
    {
        // Lấy user_id của học sinh đang đăng nhập từ session
        $userId = $_SESSION['user_id'] ?? null;
        if (!$userId) {
            // Xử lý trường hợp không có user_id (ví dụ: chuyển hướng về login)
            header('Location: /lt1_education/login');
            exit;
        }

        // Gọi service để lấy toàn bộ dữ liệu động
        $dashboardData = $this->studentService->getDashboardData($userId);

        if (!$dashboardData) {
            // Xử lý trường hợp không tìm thấy thông tin học sinh
            echo "Lỗi: Không tìm thấy dữ liệu cho học sinh này.";
            exit;
        }

        $data = array_merge(
            ['pageTitle' => 'Bảng điều khiển'],
            ['dashboardData' => $dashboardData] // Truyền mảng dữ liệu đã đóng gói
        );
        
        $this->render('student/dashboard', $data);
    
    }

    public function learningHub()
    {
        $data = [
            'pageTitle' => 'Trung tâm Học tập'
        ];
        $this->render('student/learning_hub', $data);
    }
}
    // Các phương thức khác cho 'grades', 'learning-hub', etc. sẽ được thêm sau
    // public function grades() { ... }
    // public function learningHub() { ... }


