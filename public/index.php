<?php
// ===== BẮT ĐẦU CODE GỠ LỖI =====
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
// ===== KẾT THÚC CODE GỠ LỖI =====

/**
 * LT1 EDUCATION - FRONT CONTROLLER
 */

session_start();
define('BASE_PATH', dirname(__DIR__));

spl_autoload_register(function ($class_name) {
    $file = BASE_PATH . '/' . str_replace('\\', '/', $class_name) . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
});

// ==========================================================
// GỌI MIDDLEWARE TẠI ĐÂY - TRƯỚC KHI ROUTER CHẠY
// Tên namespace đầy đủ của middleware
use core\AuthMiddleware; 

// Yêu cầu middleware xử lý request
AuthMiddleware::handle(); 
// ==========================================================


// Khởi tạo Router
$router = new core\Router();

// Tải file định nghĩa các routes
require_once BASE_PATH . '/config/routes.php';

// Lấy URL từ biến `url`
$request_uri = $_GET['url'] ?? '';

// Yêu cầu Router phân tích URL và gọi Controller
$router->dispatch($request_uri);



