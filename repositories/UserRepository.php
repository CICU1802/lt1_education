<?php
namespace repositories;

use \core\Database; 
use \PDO;

class UserRepository
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    public function findByUsername($username)
    {
        try {
            $stmt = $this->db->prepare("SELECT user_id, username, password_hash, role FROM users WHERE username = :username");
            $stmt->bindParam(':username', $username, PDO::PARAM_STR);
            $stmt->execute();
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (\PDOException $e) {
            error_log("UserRepository Error: " . $e->getMessage());
            return false;
        }
    }

    public function findById($userId)
    {
        try {
            $stmt = $this->db->prepare("SELECT user_id, username, role FROM users WHERE user_id = :user_id");
            $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (\PDOException $e) {
            error_log("UserRepository Error: " . $e->getMessage());
            return false;
        }
    }

    public function findAllWithDetails()
    {
        try {
            $sql = "
                SELECT
                    u.user_id,
                    u.username,
                    u.role,
                    u.created_at,
                    COALESCE(s.full_name, t.full_name) AS full_name,
                    COALESCE(s.student_code, t.employee_code) AS code
                FROM
                    users u
                LEFT JOIN
                    students s ON u.user_id = s.user_id
                LEFT JOIN
                    teachers t ON u.user_id = t.user_id
                ORDER BY
                    u.created_at DESC
            ";
            $stmt = $this->db->query($sql);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (\PDOException $e) {
            error_log("UserRepository findAllWithDetails Error: " . $e->getMessage());
            return [];
        }
    }

    public function findUserDetailsById($userId)
    {
        try {
            $sql = "
                SELECT
                    u.user_id, u.username, u.role,
                    s.full_name AS student_full_name, s.student_code, s.date_of_birth,
                    t.full_name AS teacher_full_name, t.employee_code
                FROM users u
                LEFT JOIN students s ON u.user_id = s.user_id
                LEFT JOIN teachers t ON u.user_id = t.user_id
                WHERE u.user_id = :user_id
            ";
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (\PDOException $e) {
            error_log("UserRepository findUserDetailsById Error: " . $e->getMessage());
            return null;
        }
    }
}

