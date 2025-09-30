<?php
namespace services;

use \repositories\ClassRepository;
use \services\ActivityLogService;

class ClassService
{
    private $classRepository;
    private $db;

    public function __construct()
    {
        $this->classRepository = new ClassRepository();
        $this->db = \core\Database::getInstance()->getConnection();
    }

    public function getAllClasses()
    {
        return $this->classRepository->findAllWithDetails();
    }

    public function getFormData()
    {
        return [
            'teachers' => $this->classRepository->getAllTeachers(),
            'academicYears' => $this->classRepository->getAllAcademicYears()
        ];
    }
    
    public function getClassById($classId)
    {
        return $this->classRepository->findById($classId);
    }

    public function createClass($data)
    {
        try {
            $stmt = $this->db->prepare(
                "INSERT INTO classes (class_name, homeroom_teacher_id, academic_year_id) VALUES (?, ?, ?)"
            );
            $stmt->execute([
                $data['class_name'],
                $data['homeroom_teacher_id'],
                $data['academic_year_id']
            ]);

            $adminName = $_SESSION['username'] ?? 'Admin';
            ActivityLogService::log('CLASS_CREATE', "Admin '{$adminName}' đã tạo lớp học mới '{$data['class_name']}'.", $_SESSION['user_id']);
            return true;
        } catch (\PDOException $e) {
            error_log("ClassService createClass Error: " . $e->getMessage());
            return "Đã có lỗi xảy ra khi tạo lớp học.";
        }
    }

    public function updateClass($data)
    {
        try {
            $stmt = $this->db->prepare(
                "UPDATE classes SET class_name = ?, homeroom_teacher_id = ?, academic_year_id = ? WHERE class_id = ?"
            );
            $stmt->execute([
                $data['class_name'],
                $data['homeroom_teacher_id'],
                $data['academic_year_id'],
                $data['class_id']
            ]);

            $adminName = $_SESSION['username'] ?? 'Admin';
            ActivityLogService::log('CLASS_UPDATE', "Admin '{$adminName}' đã cập nhật thông tin lớp '{$data['class_name']}'.", $_SESSION['user_id']);
            return true;
        } catch (\PDOException $e) {
            error_log("ClassService updateClass Error: " . $e->getMessage());
            return "Đã có lỗi xảy ra khi cập nhật lớp học.";
        }
    }
    
    public function deleteClass($classId)
    {
        try {
            $class = $this->classRepository->findById($classId);
            if (!$class) return false;

            $stmt = $this->db->prepare("DELETE FROM classes WHERE class_id = ?");
            $stmt->execute([$classId]);

            $adminName = $_SESSION['username'] ?? 'Admin';
            ActivityLogService::log('CLASS_DELETE', "Admin '{$adminName}' đã xóa lớp học '{$class['class_name']}'.", $_SESSION['user_id']);
            return true;
        } catch (\PDOException $e) {
            error_log("ClassService deleteClass Error: " . $e->getMessage());
            return false;
        }
    }

    public function getClassDetailsForView($classId) {
        return [
            'classInfo' => $this->classRepository->findDetailsById($classId),
            'students' => $this->classRepository->findStudentsInClass($classId),
            'availableStudents' => $this->classRepository->findStudentsNotInClass($classId),
            'assignedTeachers' => $this->classRepository->findAssignedTeachers($classId),
            'availableTeachers' => $this->classRepository->getAllTeachers(), // Tạm thời lấy tất cả giáo viên
            'subjects' => $this->classRepository->getAllSubjects()
        ];
    }
    
    public function addStudentToClass($classId, $studentId) {
        try {
            $stmt = $this->db->prepare("INSERT INTO student_classes (class_id, student_id) VALUES (?, ?)");
            return $stmt->execute([$classId, $studentId]);
        } catch (\PDOException $e) { return false; }
    }
    
    public function removeStudentFromClass($classId, $studentId) {
        try {
            $stmt = $this->db->prepare("DELETE FROM student_classes WHERE class_id = ? AND student_id = ?");
            return $stmt->execute([$classId, $studentId]);
        } catch (\PDOException $e) { return false; }
    }
    
    public function assignSubjectTeacher($classId, $teacherId, $subjectId, $academicYearId) {
        try {
            $stmt = $this->db->prepare("INSERT INTO teacher_assignments (class_id, teacher_id, subject_id, academic_year_id) VALUES (?, ?, ?, ?)");
            return $stmt->execute([$classId, $teacherId, $subjectId, $academicYearId]);
        } catch (\PDOException $e) { return false; }
    }
}
