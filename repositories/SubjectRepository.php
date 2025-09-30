<?php
namespace repositories;

use \core\Database;
use \PDO;

class SubjectRepository
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    public function findAll()
    {
        $stmt = $this->db->query("SELECT * FROM subjects ORDER BY subject_name ASC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findById($subjectId)
    {
        $stmt = $this->db->prepare("SELECT * FROM subjects WHERE subject_id = ?");
        $stmt->execute([$subjectId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
