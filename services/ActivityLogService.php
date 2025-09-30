<?php
namespace services;

use \core\Database;

class ActivityLogService
{
    /**
     * Ghi lại một hoạt động vào CSDL.
     */
    public static function log($actionType, $description, $userId = null)
    {
        try {
            $db = Database::getInstance()->getConnection();
            $stmt = $db->prepare(
                "INSERT INTO activity_logs (user_id, action_type, description) VALUES (:user_id, :action_type, :description)"
            );
            $stmt->bindParam(':user_id', $userId);
            $stmt->bindParam(':action_type', $actionType);
            $stmt->bindParam(':description', $description);
            $stmt->execute();
        } catch (\PDOException $e) {
            error_log("ActivityLogService Error: " . $e->getMessage());
        }
    }

    /**
     * Lấy tên đầy đủ của người dùng (học sinh hoặc giáo viên) từ user_id.
     * @return string Tên đầy đủ hoặc username nếu không tìm thấy.
     */
    private static function getUserFullName($userId)
    {
        $db = Database::getInstance()->getConnection();
        // Thử tìm trong bảng teachers trước
        $stmt = $db->prepare("SELECT full_name FROM teachers WHERE user_id = :id");
        $stmt->execute(['id' => $userId]);
        $name = $stmt->fetchColumn();
        if ($name) return $name;

        // Nếu không phải teacher, thử tìm trong bảng students
        $stmt = $db->prepare("SELECT full_name FROM students WHERE user_id = :id");
        $stmt->execute(['id' => $userId]);
        $name = $stmt->fetchColumn();
        if ($name) return $name;

        // Nếu không tìm thấy, trả về username
        $stmt = $db->prepare("SELECT username FROM users WHERE user_id = :id");
        $stmt->execute(['id' => $userId]);
        return $stmt->fetchColumn() ?? 'Không rõ';
    }
}

