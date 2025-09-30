<?php
namespace services;

use \core\Database;
use \services\ActivityLogService;
use \repositories\UserRepository;
use \PDO;

class UserService
{
    private $db;
    private $userRepository;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
        $this->userRepository = new UserRepository();
    }
    
    public function getAllUsers()
    {
        return $this->userRepository->findAllWithDetails();
    }

    public function getUserDetailsById($userId)
    {
        return $this->userRepository->findUserDetailsById($userId);
    }

    /**
     * Tạo người dùng mới với transaction.
     */
    public function createUser($data)
    {
        $this->db->beginTransaction();
        try {
            // 1. Kiểm tra username tồn tại
            $existingUser = $this->userRepository->findByUsername($data['username']);
            if ($existingUser) {
                return "Tên đăng nhập '{$data['username']}' đã tồn tại.";
            }

            // 2. Thêm vào bảng `users`
            $passwordHash = password_hash($data['password'], PASSWORD_DEFAULT);
            $stmt = $this->db->prepare("INSERT INTO users (username, password_hash, role) VALUES (?, ?, ?)");
            $stmt->execute([$data['username'], $passwordHash, $data['role']]);
            $userId = $this->db->lastInsertId();

            // 3. Thêm vào bảng `students` hoặc `teachers`
            if ($data['role'] === 'student') {
                $stmt = $this->db->prepare("INSERT INTO students (user_id, student_code, full_name, date_of_birth) VALUES (?, ?, ?, ?)");
                $dob = !empty($data['date_of_birth']) ? $data['date_of_birth'] : null;
                $stmt->execute([$userId, $data['code'], $data['full_name'], $dob]);
            } elseif ($data['role'] === 'teacher') {
                $stmt = $this->db->prepare("INSERT INTO teachers (user_id, employee_code, full_name) VALUES (?, ?, ?)");
                $stmt->execute([$userId, $data['code'], $data['full_name']]);
            }
            
            $this->db->commit();
            
            // 4. Ghi log
            $adminName = $_SESSION['username'] ?? 'Admin';
            $description = "Admin '{$adminName}' đã tạo tài khoản '{$data['username']}' (vai trò: {$data['role']}).";
            ActivityLogService::log('USER_CREATE', $description, $_SESSION['user_id']);

            return true;
        } catch (\PDOException $e) {
            $this->db->rollBack();
            error_log("UserService createUser Error: " . $e->getMessage());
            return "Đã xảy ra lỗi CSDL khi tạo người dùng.";
        }
    }

    /**
     * Cập nhật thông tin người dùng với transaction.
     */
    public function updateUser($data)
    {
        $this->db->beginTransaction();
        try {
            // Cập nhật bảng `users`
            $stmt = $this->db->prepare("UPDATE users SET role = ? WHERE user_id = ?");
            $stmt->execute([$data['role'], $data['user_id']]);

            // Cập nhật mật khẩu nếu có
            if (!empty($data['password'])) {
                $passwordHash = password_hash($data['password'], PASSWORD_DEFAULT);
                $stmt = $this->db->prepare("UPDATE users SET password_hash = ? WHERE user_id = ?");
                $stmt->execute([$passwordHash, $data['user_id']]);
            }

            // Xử lý logic thay đổi vai trò một cách an toàn
            if ($data['role'] === 'student') {
                $this->db->prepare("DELETE FROM teachers WHERE user_id = ?")->execute([$data['user_id']]);
                $stmt = $this->db->prepare(
                    "INSERT INTO students (user_id, full_name, student_code, date_of_birth) VALUES (?, ?, ?, ?)
                     ON DUPLICATE KEY UPDATE full_name = VALUES(full_name), student_code = VALUES(student_code), date_of_birth = VALUES(date_of_birth)"
                );
                $dob = !empty($data['date_of_birth']) ? $data['date_of_birth'] : null;
                $stmt->execute([$data['user_id'], $data['full_name'], $data['code'], $dob]);

            } elseif ($data['role'] === 'teacher') {
                $this->db->prepare("DELETE FROM students WHERE user_id = ?")->execute([$data['user_id']]);
                $stmt = $this->db->prepare(
                    "INSERT INTO teachers (user_id, full_name, employee_code) VALUES (?, ?, ?)
                     ON DUPLICATE KEY UPDATE full_name = VALUES(full_name), employee_code = VALUES(employee_code)"
                );
                $stmt->execute([$data['user_id'], $data['full_name'], $data['code']]);

            } else { // Admin
                $this->db->prepare("DELETE FROM students WHERE user_id = ?")->execute([$data['user_id']]);
                $this->db->prepare("DELETE FROM teachers WHERE user_id = ?")->execute([$data['user_id']]);
            }
            
            $this->db->commit();
            
            // Ghi log
            $adminName = $_SESSION['username'] ?? 'Admin';
            $description = "Admin '{$adminName}' đã cập nhật thông tin tài khoản '{$data['username_hidden']}'.";
            ActivityLogService::log('USER_UPDATE', $description, $_SESSION['user_id']);

            return true;
        } catch (\PDOException $e) {
            $this->db->rollBack();
            error_log("UserService updateUser Error: " . $e->getMessage());
            return "Đã xảy ra lỗi CSDL khi cập nhật.";
        }
    }
    
    /**
     * Xóa người dùng.
     */
    public function deleteUser($userId) {
        try {
            $user = $this->userRepository->findById($userId);
            if(!$user) return false;

            $stmt = $this->db->prepare("DELETE FROM users WHERE user_id = ?");
            $stmt->execute([$userId]);
            
            // Ghi log
            $adminName = $_SESSION['username'] ?? 'Admin';
            $description = "Admin '{$adminName}' đã xóa tài khoản '{$user['username']}'.";
            ActivityLogService::log('USER_DELETE', $description, $_SESSION['user_id']);
            
            return true;
        } catch (\PDOException $e) {
            error_log("UserService deleteUser Error: " . $e->getMessage());
            return false;
        }
    }
}
