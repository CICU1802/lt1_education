<?php
namespace services;

use \repositories\UserRepository;
use \services\ActivityLogService;

class AuthService
{
    private $userRepository;

    public function __construct()
    {
        $this->userRepository = new UserRepository();
    }

    /**
     * Xác thực đăng nhập người dùng và ghi lại hoạt động.
     *
     * @param string $username
     * @param string $password
     * @return bool
     */
    public function login($username, $password)
    {
        $cleanUsername = trim($username);
        $cleanPassword = trim($password);
        
        $user = $this->userRepository->findByUsername($cleanUsername);

        if (!$user) {
            return false;
        }

        if (password_verify($cleanPassword, $user['password_hash'])) {
            // Mật khẩu đúng, tạo lại session ID để tăng cường bảo mật
            session_regenerate_id(true);

            // Lưu thông tin người dùng vào session
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];

            // --- GHI LẠI HOẠT ĐỘNG ĐĂNG NHẬP ---
            // $description = ucfirst($user['role']) . " '" . $user['username'] . "' đã đăng nhập vào hệ thống.";
            // ActivityLogService::log('USER_LOGIN', $description, $user['user_id']);
            // ------------------------------------

            return true;
        }

        return false;
    }
    
    /**
     * Đăng xuất người dùng bằng cách hủy session.
     */
    public function logout()
    {
        $_SESSION = [];
        session_destroy();
    }

    /**
     * Kiểm tra xem người dùng đã đăng nhập hay chưa.
     *
     * @return bool
     */
    public static function check()
    {
        return isset($_SESSION['user_id']);
    }
    
    /**
     * Lấy vai trò của người dùng đang đăng nhập.
     *
     * @return string|null
     */
    public static function getRole()
    {
        return $_SESSION['role'] ?? null;
    }
}

