<?php
namespace services;

use \core\Database;

class AdminService
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Lấy tất cả dữ liệu cần thiết cho Bảng điều khiển.
     */
    public function getDashboardData()
    {
        return [
            'stats' => $this->getStats(),
            'recentActivities' => $this->getRecentActivities(5), // Lấy 5 hoạt động gần nhất
            'activeAnnouncements' => $this->getActiveAnnouncements()
        ];
    }

    /**
     * Lấy các số liệu thống kê.
     */
    private function getStats()
    {
        try {
            $studentCount = $this->db->query("SELECT COUNT(*) FROM students")->fetchColumn();
            $teacherCount = $this->db->query("SELECT COUNT(*) FROM teachers")->fetchColumn();
            $classCount = $this->db->query("SELECT COUNT(*) FROM classes WHERE academic_year_id = (SELECT year_id FROM academic_years WHERE is_active = 1)")->fetchColumn();
            $subjectCount = $this->db->query("SELECT COUNT(*) FROM subjects")->fetchColumn();
            
            return [
                'studentCount' => $studentCount,
                'teacherCount' => $teacherCount,
                'classCount' => $classCount,
                'subjectCount' => $subjectCount,
            ];
        } catch (\PDOException $e) {
            error_log("AdminService Stats Error: " . $e->getMessage());
            return [
                'studentCount' => 'N/A', 
                'teacherCount' => 'N/A', 
                'classCount' => 'N/A',
                'subjectCount' => 'N/A'
            ];
        }
    }

    /**
     * Lấy thống kê so sánh với tháng trước (nếu cần hiển thị trend).
     * Phương thức này có thể được gọi riêng để tính toán trend động.
     */
    public function getStatsWithTrend()
    {
        try {
            $currentStats = $this->getStats();
            
            // Lấy số liệu tháng trước để so sánh
            $lastMonth = date('Y-m-d', strtotime('-1 month'));
            
            $stmt = $this->db->prepare("
                SELECT 
                    (SELECT COUNT(*) FROM students WHERE created_at < :last_month) as prev_students,
                    (SELECT COUNT(*) FROM teachers WHERE created_at < :last_month) as prev_teachers,
                    (SELECT COUNT(*) FROM classes WHERE created_at < :last_month) as prev_classes,
                    (SELECT COUNT(*) FROM subjects WHERE created_at < :last_month) as prev_subjects
            ");
            $stmt->execute([':last_month' => $lastMonth]);
            $prevStats = $stmt->fetch();
            
            // Tính phần trăm thay đổi
            $trends = [];
            if ($prevStats) {
                $trends['studentTrend'] = $this->calculateTrendPercentage($prevStats['prev_students'], $currentStats['studentCount']);
                $trends['teacherTrend'] = $this->calculateTrendPercentage($prevStats['prev_teachers'], $currentStats['teacherCount']);
                $trends['classTrend'] = $this->calculateTrendPercentage($prevStats['prev_classes'], $currentStats['classCount']);
                $trends['subjectTrend'] = $this->calculateTrendPercentage($prevStats['prev_subjects'], $currentStats['subjectCount']);
            }
            
            return array_merge($currentStats, $trends);
            
        } catch (\PDOException $e) {
            error_log("AdminService StatsWithTrend Error: " . $e->getMessage());
            return $this->getStats(); // Fallback to basic stats
        }
    }

    /**
     * Tính phần trăm thay đổi giữa 2 giá trị.
     */
    private function calculateTrendPercentage($oldValue, $newValue)
    {
        if ($oldValue == 0) {
            return $newValue > 0 ? 100 : 0;
        }
        
        $percentage = (($newValue - $oldValue) / $oldValue) * 100;
        return [
            'percentage' => round($percentage, 1),
            'direction' => $percentage > 0 ? 'up' : ($percentage < 0 ? 'down' : 'stable'),
            'icon' => $percentage > 0 ? 'trending-up' : ($percentage < 0 ? 'trending-down' : 'minus')
        ];
    }

    /**
     * XÓA VĨNH VIỄN một hoạt động khỏi CSDL.
     * @param int $logId ID của log cần xóa.
     * @return bool
     */
    public function deleteActivity($logId)
    {
        try {
            $stmt = $this->db->prepare("DELETE FROM activity_logs WHERE log_id = :log_id");
            $stmt->bindParam(':log_id', $logId, \PDO::PARAM_INT);
            return $stmt->execute();
        } catch (\PDOException $e) {
            error_log("AdminService DeleteActivity Error: " . $e->getMessage());
            return false;
        }
    }


    /**
     * Lấy các hoạt động gần đây.
     * @param int $limit Số lượng hoạt động cần lấy.
     */
    private function getRecentActivities($limit = 5)
    {
        try {
            // Câu lệnh SELECT không cần thay đổi, vì bản ghi sẽ bị xóa thay vì chỉ đánh dấu
            $stmt = $this->db->prepare("SELECT * FROM activity_logs ORDER BY created_at DESC LIMIT :limit");
            $stmt->bindParam(':limit', $limit, \PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (\PDOException $e) {
            error_log("AdminService Activities Error: " . $e->getMessage());
            return []; // Trả về mảng rỗng nếu có lỗi
        }
    }

    /**
     * Lấy các thông báo hệ thống đang hoạt động.
     */
    private function getActiveAnnouncements()
    {
        try {
            $now = date('Y-m-d H:i:s');
            $stmt = $this->db->prepare("SELECT * FROM system_announcements WHERE is_active = 1 AND start_date <= :now AND end_date >= :now ORDER BY created_at DESC");
            $stmt->bindParam(':now', $now);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (\PDOException $e) {
            error_log("AdminService Announcements Error: " . $e->getMessage());
            return []; // Trả về mảng rỗng nếu có lỗi
        }
    }
}

