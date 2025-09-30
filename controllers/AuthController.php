<?php
namespace controllers;

use core\Controller;
use \services\AuthService;

class AuthController extends Controller
{
    private $authService;

    public function __construct()
    {
        $this->authService = new AuthService();
    }

    public function showLoginForm()
    {
        // Lấy thông báo thành công từ session nếu có
        $successMessage = $_SESSION['success_message'] ?? null;
        unset($_SESSION['success_message']); // Xóa đi sau khi lấy

        $data = [
            'pageTitle' => 'Đăng nhập',
            'successMessage' => $successMessage
        ];
        $this->render('auth/login', $data, 'auth');
    }

    public function login()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $username = $_POST['username'] ?? '';
            $password = $_POST['password'] ?? '';

            if ($this->authService->login($username, $password)) {
                $this->redirectBasedOnRole();
            } else {
                $_SESSION['error_message'] = 'Tên đăng nhập hoặc mật khẩu không chính xác.';
                header('Location: /lt1_education/login');
                exit;
            }
        }
    }

    public function logout()
    {
        $this->authService->logout();
        // Đặt thông báo thành công vào session
        $_SESSION['success_message'] = "Bạn đã đăng xuất thành công.";
        header('Location: /lt1_education/login');
        exit;
    }

    private function redirectBasedOnRole()
    {
        $role = AuthService::getRole();
        $redirectUrl = '/lt1_education/';

        switch ($role) {
            case 'admin':
                $redirectUrl = '/lt1_education/admin/dashboard';
                break;
            case 'teacher':
                $redirectUrl = '/lt1_education/teacher/dashboard';
                break;
            case 'student':
                $redirectUrl = '/lt1_education/student/dashboard';
                break;
        }
        header('Location: ' . $redirectUrl);
        exit;
    }
}

