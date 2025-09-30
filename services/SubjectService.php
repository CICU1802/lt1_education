<?php
namespace services;

use \repositories\SubjectRepository;
use \services\ActivityLogService;
use \core\Database;

class SubjectService
{
    private $subjectRepository;
    private $db;

    public function __construct()
    {
        $this->subjectRepository = new SubjectRepository();
        $this->db = Database::getInstance()->getConnection();
    }

    public function getAllSubjects()
    {
        return $this->subjectRepository->findAll();
    }

    public function getSubjectById($subjectId)
    {
        return $this->subjectRepository->findById($subjectId);
    }

    public function createSubject($subjectName)
    {
        try {
            $stmt = $this->db->prepare("INSERT INTO subjects (subject_name) VALUES (?)");
            $stmt->execute([$subjectName]);

            $adminName = $_SESSION['username'] ?? 'Admin';
            ActivityLogService::log('SUBJECT_CREATE', "Admin '{$adminName}' đã tạo môn học mới '{$subjectName}'.", $_SESSION['user_id']);
            return true;
        } catch (\PDOException $e) {
            error_log("SubjectService createSubject Error: " . $e->getMessage());
            return "Đã có lỗi xảy ra khi tạo môn học.";
        }
    }

    public function updateSubject($subjectId, $subjectName)
    {
        try {
            $stmt = $this->db->prepare("UPDATE subjects SET subject_name = ? WHERE subject_id = ?");
            $stmt->execute([$subjectName, $subjectId]);

            $adminName = $_SESSION['username'] ?? 'Admin';
            ActivityLogService::log('SUBJECT_UPDATE', "Admin '{$adminName}' đã cập nhật môn học ID: {$subjectId}.", $_SESSION['user_id']);
            return true;
        } catch (\PDOException $e) {
            error_log("SubjectService updateSubject Error: " . $e->getMessage());
            return "Đã có lỗi xảy ra khi cập nhật môn học.";
        }
    }

    public function deleteSubject($subjectId)
    {
        try {
            $subject = $this->subjectRepository->findById($subjectId);
            if (!$subject) return false;

            $stmt = $this->db->prepare("DELETE FROM subjects WHERE subject_id = ?");
            $stmt->execute([$subjectId]);

            $adminName = $_SESSION['username'] ?? 'Admin';
            ActivityLogService::log('SUBJECT_DELETE', "Admin '{$adminName}' đã xóa môn học '{$subject['subject_name']}'.", $_SESSION['user_id']);
            return true;
        } catch (\PDOException $e) {
            error_log("SubjectService deleteSubject Error: " . $e->getMessage());
            return false;
        }
    }
}
