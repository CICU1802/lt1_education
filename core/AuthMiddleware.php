<?php
namespace core;

use services\AuthService;

class AuthMiddleware
{
    /**
     * Xử lý request trước khi nó đến Router.
     * Kiểm tra xem người dùng có được phép truy cập route hiện tại hay không.
     */
    public static function handle()
    {
        // Lấy URI hiện tại
        $currentUri = $_GET['url'] ?? '';

        // Danh sách các trang CÔNG KHAI (không cần đăng nhập)
        $publicRoutes = [
            '',      // Trang chủ
            'login' // Trang đăng nhập
        ];

        // 1. Kiểm tra xem URI hiện tại có nằm trong danh sách công khai không
        if (in_array($currentUri, $publicRoutes)) {
            // Nếu là trang công khai, cho phép đi tiếp
            return;
        }

        // 2. Nếu không phải trang công khai, kiểm tra xem người dùng đã đăng nhập chưa
        if (!AuthService::check()) {
            // Nếu chưa đăng nhập, chuyển hướng về trang login
            header('Location: /lt1_education/login');
            exit;
        }

        // Nếu đã đăng nhập, cho phép đi tiếp
    }
}
