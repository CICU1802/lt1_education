<?php
namespace core; // <--- THÊM DÒNG NÀY

use \PDO;

/**
 * Lớp Database - Quản lý kết nối CSDL sử dụng Singleton Pattern.
 */
class Database
{
    private static $instance = null;
    private $pdo;

    private function __construct()
    {
        require_once BASE_PATH . '/config/database.php';
        try {
            // Sử dụng các hằng số đã được định nghĩa trong file config
            $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4";
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];
            $this->pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (\PDOException $e) {
            die('Không thể kết nối đến CSDL: ' . $e->getMessage());
        }
    }

    public static function getInstance()
    {
        if (self::$instance === null) {
            self::$instance = new Database();
        }
        return self::$instance;
    }

    public function getConnection()
    {
        return $this->pdo;
    }

    private function __clone() {}
    public function __wakeup() {}
}



