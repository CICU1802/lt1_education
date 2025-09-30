<?php
namespace services;

use repositories\StudentRepository;

class StudentService
{
    private $studentRepository;

    public function __construct()
    {
        $this->studentRepository = new StudentRepository();
    }

    /**
     * Lấy tất cả dữ liệu cần thiết cho trang Student Dashboard
     */
    public function getDashboardData($userId)
    {
        $studentInfo = $this->studentRepository->findStudentInfoByUserId($userId);
        if (!$studentInfo) {
            return null; // Hoặc trả về lỗi
        }
        $studentId = $studentInfo['student_id'];

        // Lấy dữ liệu từ repository
        $gpa = $this->studentRepository->getStudentGPA($studentId);
        $grades = $this->studentRepository->getStudentGrades($studentId);

        // Giả lập các dữ liệu khác
        $attendanceRate = 98; // Logic tính toán sẽ được thêm sau
        $classRank = 5;       // Logic tính toán sẽ được thêm sau
        $schedule = [
            ['time' => 'Tiết 1', 'subject' => 'Toán học'],
            ['time' => 'Tiết 2', 'subject' => 'Vật lý']
        ];
        $chartData = [
            'labels' => ['Tháng 9', 'Tháng 10', 'Tháng 11', 'Tháng 12'],
            'scores' => [8.2, 8.5, 8.4, $gpa ?? 8.0] // Sử dụng GPA mới nhất cho biểu đồ
        ];


        // Đóng gói dữ liệu và trả về
        return [
            'studentName'    => $studentInfo['full_name'],
            'gpa'            => $gpa ?? 'N/A',
            'attendanceRate' => $attendanceRate,
            'classRank'      => $classRank,
            'grades'         => $grades,
            'todaySchedule'  => $schedule,
            'chartData'      => $chartData
        ];
    }
}
