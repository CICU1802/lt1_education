<?php
namespace controllers;
use core\Controller;
use \services\AdminService;
use \services\UserService;
use \services\ClassService;
use \services\SubjectService;
use \services\ReportService;

class AdminController extends Controller
{
    private $adminService;
    private $userService;
    private $classService;
    private $subjectService;
    private $reportService;
    public function __construct()
    {
        parent::__construct();
        $this->adminService = new AdminService();
        $this->userService = new UserService();
        $this->classService = new ClassService();
        $this->subjectService = new SubjectService();
        $this->reportService = new ReportService();
    }

    public function dashboard()
    {
        $dashboardData = $this->adminService->getDashboardData();
        $data = array_merge(
            ['pageTitle' => 'Bảng Điều Khiển Admin'],
            $dashboardData
        );
        $this->render('admin/dashboard', $data);
    }

    //================================================
    // USER MANAGEMENT METHODS
    //================================================

    public function manageUsers()
    {
        $successMessage = $_SESSION['success_message'] ?? null;
        unset($_SESSION['success_message']);
        $errorMessage = $_SESSION['error_message'] ?? null;
        unset($_SESSION['error_message']);

        $users = $this->userService->getAllUsers();
        $data = [
            'pageTitle' => 'Quản Lý Người Dùng',
            'users' => $users,
            'successMessage' => $successMessage,
            'errorMessage' => $errorMessage
        ];
        $this->render('admin/manage_users', $data);
    }
    
    public function storeUser()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $result = $this->userService->createUser($_POST);
            if ($result === true) {
                $_SESSION['success_message'] = "Đã tạo người dùng mới thành công!";
            } else {
                $_SESSION['error_message'] = $result;
            }
            header('Location: /lt1_education/admin/users');
            exit;
        }
    }

    public function editUser()
    {
        $userId = $_GET['id'] ?? null;
        if ($userId) {
            $user = $this->userService->getUserDetailsById($userId);
            header('Content-Type: application/json');
            echo json_encode($user);
            exit;
        }
    }
    
    public function updateUser()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $result = $this->userService->updateUser($_POST);
            if ($result === true) {
                $_SESSION['success_message'] = "Đã cập nhật thông tin người dùng thành công!";
            } else {
                $_SESSION['error_message'] = $result;
            }
            header('Location: /lt1_education/admin/users');
            exit;
        }
    }

    public function deleteUser()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $input = json_decode(file_get_contents('php://input'), true);
            $userId = $input['user_id'] ?? null;

            if ($userId && $this->userService->deleteUser($userId)) {
                header('Content-Type: application/json');
                echo json_encode(['success' => true]);
            } else {
                header('Content-Type: application/json', true, 500);
                echo json_encode(['success' => false, 'message' => 'Không thể xóa người dùng.']);
            }
            exit;
        }
    }

    //================================================
    // CLASS MANAGEMENT METHODS
    //================================================

    public function manageClasses()
    {
        $successMessage = $_SESSION['success_message'] ?? null;
        unset($_SESSION['success_message']);
        $errorMessage = $_SESSION['error_message'] ?? null;
        unset($_SESSION['error_message']);

        $data = [
            'pageTitle' => 'Quản Lý Lớp Học',
            'classes' => $this->classService->getAllClasses(),
            'formData' => $this->classService->getFormData(),
            'successMessage' => $successMessage,
            'errorMessage' => $errorMessage
        ];
        $this->render('admin/manage_classes', $data);
    }
    
    public function storeClass()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $result = $this->classService->createClass($_POST);
            if ($result === true) {
                $_SESSION['success_message'] = "Đã tạo lớp học mới thành công!";
            } else {
                $_SESSION['error_message'] = $result;
            }
            header('Location: /lt1_education/admin/classes');
            exit;
        }
    }
    
    public function editClass()
    {
        $classId = $_GET['id'] ?? null;
        if ($classId) {
            $class = $this->classService->getClassById($classId);
            header('Content-Type: application/json');
            echo json_encode($class);
            exit;
        }
    }

    public function updateClass()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $result = $this->classService->updateClass($_POST);
            if ($result === true) {
                $_SESSION['success_message'] = "Đã cập nhật thông tin lớp học thành công!";
            } else {
                $_SESSION['error_message'] = $result;
            }
            header('Location: /lt1_education/admin/classes');
            exit;
        }
    }
    
    public function deleteClass()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $input = json_decode(file_get_contents('php://input'), true);
            $classId = $input['class_id'] ?? null;

            if ($classId && $this->classService->deleteClass($classId)) {
                header('Content-Type: application/json');
                echo json_encode(['success' => true]);
            } else {
                header('Content-Type: application/json', true, 500);
                echo json_encode(['success' => false, 'message' => 'Không thể xóa lớp học.']);
            }
            exit;
        }
    }

    public function viewClass()
    {
        $classId = $_GET['id'] ?? null;
        if (!$classId) {
            header('Location: /lt1_education/admin/classes');
            exit;
        }
        
        $data = $this->classService->getClassDetailsForView($classId);
        $classInfo = $data['classInfo'];
        if (!$classInfo) {
            header('Location: /lt1_education/admin/classes');
            exit;
        }
        $data['pageTitle'] = 'Chi Tiết Lớp: ' . htmlspecialchars($classInfo['class_name']);
        
        $this->render('admin/view_class', $data);
    }
    
    public function addStudentToClass()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $classId = $_POST['class_id'];
            $studentId = $_POST['student_id'];
            $result = $this->classService->addStudentToClass($classId, $studentId);
            if ($result !== true) { $_SESSION['error_message'] = $result; }
            header('Location: /lt1_education/admin/classes/view?id=' . $classId);
            exit;
        }
    }

    public function removeStudentFromClass()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $input = json_decode(file_get_contents('php://input'), true);
            $classId = $input['class_id'] ?? null;
            $studentId = $input['student_id'] ?? null;

            if ($classId && $studentId && $this->classService->removeStudentFromClass($classId, $studentId)) {
                header('Content-Type: application/json');
                echo json_encode(['success' => true]);
            } else {
                header('Content-Type: application/json', true, 500);
                echo json_encode(['success' => false, 'message' => 'Không thể xóa học sinh.']);
            }
            exit;
        }
    }

    public function assignSubjectTeacher()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $classId = $_POST['class_id'];
            $teacherId = $_POST['teacher_id'];
            $subjectId = $_POST['subject_id'];
            $academicYearId = $_POST['academic_year_id'];
            
            $result = $this->classService->assignSubjectTeacher($classId, $teacherId, $subjectId, $academicYearId);
            
            if ($result !== true) { 
                $_SESSION['error_message'] = $result; 
            }
            header('Location: /lt1_education/admin/classes/view?id=' . $classId);
            exit;
        }
    }

    //================================================
    // OTHER ADMIN METHODS
    //================================================

    public function deleteActivity()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $input = json_decode(file_get_contents('php://input'), true);
            $logId = $input['log_id'] ?? null;

            if ($logId && $this->adminService->deleteActivity($logId)) {
                header('Content-Type: application/json');
                echo json_encode(['success' => true]);
            } else {
                header('Content-Type: application/json', true, 500);
                echo json_encode(['success' => false, 'message' => 'Không thể xóa hoạt động.']);
            }
            exit;
        }
    }

    // === SUBJECT MANAGEMENT METHODS ===
    public function manageSubjects()
    {
        $data = [
            'pageTitle' => 'Quản Lý Môn Học',
            'subjects' => $this->subjectService->getAllSubjects(),
        ];
        $this->render('admin/manage_subjects', $data);
    }

    public function storeSubject()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->subjectService->createSubject($_POST['subject_name']);
            header('Location: /lt1_education/admin/subjects');
            exit;
        }
    }

    public function editSubject()
    {
        $subjectId = $_GET['id'] ?? null;
        if ($subjectId) {
            $subject = $this->subjectService->getSubjectById($subjectId);
            header('Content-Type: application/json');
            echo json_encode($subject);
            exit;
        }
    }

    public function updateSubject()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->subjectService->updateSubject($_POST['subject_id'], $_POST['subject_name']);
            header('Location: /lt1_education/admin/subjects');
            exit;
        }
    }

    public function deleteSubject()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $input = json_decode(file_get_contents('php://input'), true);
            $subjectId = $input['subject_id'] ?? null;
            if ($subjectId && $this->subjectService->deleteSubject($subjectId)) {
                header('Content-Type: application/json');
                echo json_encode(['success' => true]);
            } else {
                header('Content-Type: application/json', true, 500);
                echo json_encode(['success' => false, 'message' => 'Không thể xóa môn học.']);
            }
            exit;
        }
    }

    //================================================
    // REPORTS METHODS
    //================================================

    public function reports()
    {
        // Lấy dữ liệu cho cả 2 phần: Phân tích và Báo cáo chi tiết
        $performanceData = $this->reportService->getAcademicPerformanceReport();
        $detailedData = $this->reportService->getDetailedReports();
        
        $data = [
            'pageTitle' => 'Báo cáo & Thống kê',
            'performanceData' => $performanceData,
            'detailedData' => $detailedData
        ];

        $this->render('admin/reports', $data);
    }
    
    /**
     * API: Lấy bảng điểm của một lớp và trả về dưới dạng JSON.
     */
    public function getClassGradeSheetApi()
    {
        $classId = $_GET['class_id'] ?? null;
        if (!$classId) {
            header('Content-Type: application/json', true, 400); // Bad Request
            echo json_encode(['error' => 'Thiếu class_id.']);
            exit;
        }

        $gradeSheet = $this->reportService->processClassGradeSheet($classId);
        header('Content-Type: application/json');
        echo json_encode($gradeSheet);
        exit;
    }
}

