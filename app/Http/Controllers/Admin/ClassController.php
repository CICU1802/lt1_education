<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Core\App;
use App\Core\Controller;
use App\Core\Session;
use App\Services\Admin\ClassService;

class ClassController extends Controller
{
    private ClassService $service;

    public function __construct(?ClassService $service = null)
    {
        parent::__construct();

        $this->service = $service ?? App::get(ClassService::class);
    }

    public function index(): void
    {
        $this->addCss('css/admin/classes.css');
        $this->addScriptArray([
            'js/admin/classes-schedule.js',
            'js/calendar.js',
        ]);

        $grade = $_GET['grade'] ?? 'all';
        $search = trim((string) ($_GET['search'] ?? ''));
        $page = max(1, (int) ($_GET['page'] ?? 1));

        $gradeOptions = $this->service->getGradeOptions();
        $normalizedGrade = $this->normalizeGradeFilterForView($grade, $gradeOptions);

        $classesResult = $this->service->listClasses($normalizedGrade, $search, $page);
        $teacherOptions = $this->service->getTeacherOptions();

        $filters = [
            'grade' => $normalizedGrade ?? 'all',
            'search' => $search,
        ];

        $formMode = Session::flash('class_form_mode');
        $formOld = Session::flash('class_form_old') ?? [];
        $formErrors = Session::flash('class_form_errors') ?? [];

        $data = [
            'pageTitle' => 'Quản lý lớp học',
            'currentUser' => Session::get('user'),
            'success' => Session::flash('success'),
            'errors' => Session::flash('errors') ?? [],
            'classes' => $classesResult['data'],
            'gradeOptions' => $gradeOptions,
            'filters' => $filters,
            'pagination' => $classesResult['pagination'],
            'teacherOptions' => $teacherOptions,
            'formState' => [
                'mode' => $formMode,
                'old' => $formOld,
                'errors' => $formErrors,
            ],
        ];

        $this->render('admin/classes/index', $data);
    }

    public function create(): void
    {
        $grade = $_GET['grade'] ?? 'all';
        $old = Session::flash('class_form_old') ?? [];
        if (!isset($old['grade']) && $this->service->isValidGrade($grade)) {
            $old['grade'] = $grade;
        }

        Session::flash('class_form_mode', 'create');
        Session::flash('class_form_old', $old);
        Session::flash('class_form_errors', Session::flash('errors') ?? []);

        $this->redirectToIndex(['grade' => $grade]);
    }

    public function store(): void
    {
        $this->ensurePostRequest('admin/classes');

        $input = $_POST;
        $result = $this->service->createClass($input);

        $redirectGrade = $input['redirect_grade'] ?? ($input['grade'] ?? 'all');
        $redirectSearch = $input['redirect_search'] ?? ($input['search'] ?? '');

        if (!$result['success']) {
            Session::flash('class_form_mode', 'create');
            Session::flash('class_form_errors', $result['errors']);
            Session::flash('class_form_old', $result['data'] ?? $input);
            $this->redirectToIndex([
                'grade' => $redirectGrade,
                'search' => $redirectSearch,
            ]);
        }

        Session::flash('success', 'Đã tạo lớp học mới.');
        $this->redirectToIndex([
            'grade' => $redirectGrade,
            'search' => $redirectSearch,
        ]);
    }

    public function edit(): void
    {
        $id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
        if ($id <= 0) {
            Session::flash('errors', ['Không xác định được lớp học cần chỉnh sửa.']);
            $this->redirectToIndex();
        }

        $class = $this->service->getClass($id);
        if ($class === null) {
            Session::flash('errors', ['Lớp học không tồn tại.']);
            $this->redirectToIndex();
        }

        $old = Session::flash('class_form_old') ?? [
            'id' => $class['id'],
            'name' => $class['name'],
            'grade' => $class['grade'],
            'homeroom_teacher_id' => $class['homeroom_teacher_id'],
        ];

        Session::flash('class_form_mode', 'edit');
        Session::flash('class_form_old', $old);
        Session::flash('class_form_errors', Session::flash('errors') ?? []);

        $grade = $_GET['grade'] ?? ($class['grade'] ?? 'all');
        $search = $_GET['search'] ?? '';

        $this->redirectToIndex([
            'grade' => $grade,
            'search' => $search,
        ]);
    }

    public function update(): void
    {
        $this->ensurePostRequest('admin/classes');
        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            Session::flash('errors', ['Thiếu mã lớp học cần cập nhật.']);
            $this->redirectToIndex();
        }

        $input = $_POST;
        $result = $this->service->updateClass($id, $input);

        $redirectGrade = $input['redirect_grade'] ?? ($input['grade'] ?? 'all');
        $redirectSearch = $input['redirect_search'] ?? ($input['search'] ?? '');

        if (!$result['success']) {
            $old = $result['data'] ?? $input;
            $old['id'] = $id;
            Session::flash('class_form_mode', 'edit');
            Session::flash('class_form_errors', $result['errors']);
            Session::flash('class_form_old', $old);
            $this->redirectToIndex([
                'grade' => $redirectGrade,
                'search' => $redirectSearch,
            ]);
        }

        Session::flash('success', 'Cập nhật lớp học thành công.');
        $this->redirectToIndex([
            'grade' => $redirectGrade,
            'search' => $redirectSearch,
            'page' => $input['redirect_page'] ?? null,
        ]);
    }

    public function destroy(): void
    {
        $this->ensurePostRequest('admin/classes');
        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            Session::flash('errors', ['Thiếu mã lớp học cần xóa.']);
            $this->redirectToIndex();
        }

        $result = $this->service->deleteClass($id);
        if ($result['success']) {
            Session::flash('success', 'Đã xóa lớp học khỏi hệ thống.');
        } else {
            Session::flash('errors', ['Không thể xóa lớp học. Kiểm tra các ràng buộc liên quan (thời khóa biểu, phân công...).']);
        }

        $this->redirectToIndex([
            'grade' => $_POST['redirect_grade'] ?? 'all',
            'search' => $_POST['redirect_search'] ?? '',
            'page' => $_POST['redirect_page'] ?? null,
        ]);
    }

    public function show(): void
    {
        $this->addCss('css/admin/class-details.css');
        $this->addScriptArray([
            'js/admin/class-students.js',
            'js/admin/student-enrollment.js',
        ]);

        $id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
        if ($id <= 0) {
            Session::flash('errors', ['Không tìm thấy lớp học được yêu cầu.']);
            $this->redirectToIndex();
        }

        $search = trim((string) ($_GET['student_search'] ?? ''));
        $page = max(1, (int) ($_GET['student_page'] ?? 1));

        $class = $this->service->getClassDetails($id);
        if ($class === null) {
            Session::flash('errors', ['Lớp học không tồn tại.']);
            $this->redirectToIndex();
        }

        $studentsResult = $this->service->getClassStudents($id, $search, $page);
        $availableStudents = $this->service->getAvailableStudents($id);

        $modalToOpen = Session::flash('class_view_modal');
        $modalErrors = Session::flash('class_view_errors') ?? [];

        $data = [
            'pageTitle' => 'Chi tiết lớp ' . $class['name'],
            'currentUser' => Session::get('user'),
            'success' => Session::flash('success'),
            'errors' => Session::flash('errors') ?? [],
            'class' => $class,
            'students' => $studentsResult['data'],
            'studentPagination' => $studentsResult['pagination'],
            'studentSearch' => $search,
            'availableStudents' => $availableStudents,
            'modalState' => [
                'open' => $modalToOpen,
                'errors' => $modalErrors,
            ],
        ];

        $this->render('admin/classes/show', $data);
    }

    public function enrollStudent(): void
    {
        $this->ensurePostRequest('admin/classes');

        $classId = (int) ($_POST['class_id'] ?? 0);
        $studentId = (int) ($_POST['student_id'] ?? 0);
        $search = $_POST['redirect_student_search'] ?? '';
        $page = $_POST['redirect_student_page'] ?? null;

        $result = $this->service->enrollStudent($classId, $studentId);

        if (!$result['success']) {
            Session::flash('errors', $result['errors']);
            Session::flash('class_view_modal', 'enroll');
            Session::flash('class_view_errors', $result['errors']);
        } else {
            Session::flash('success', 'Đã thêm học sinh vào lớp.');
        }

        $this->redirectToShow($classId, [
            'student_search' => $search,
            'student_page' => $page,
        ]);
    }

    public function unenrollStudent(): void
    {
        $this->ensurePostRequest('admin/classes');

        $classId = (int) ($_POST['class_id'] ?? 0);
        $studentId = (int) ($_POST['student_id'] ?? 0);
        $search = $_POST['redirect_student_search'] ?? '';
        $page = $_POST['redirect_student_page'] ?? null;

        $result = $this->service->unenrollStudent($classId, $studentId);

        if ($result['success']) {
            Session::flash('success', 'Đã xóa học sinh khỏi lớp.');
        } else {
            Session::flash('errors', $result['errors']);
        }

        $this->redirectToShow($classId, [
            'student_search' => $search,
            'student_page' => $page,
        ]);
    }

    private function ensurePostRequest(string $fallback): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            header('Location: ' . url_for($fallback));
            exit;
        }
    }

    private function redirectToIndex(array $params = []): void
    {
        $baseUrl = url_for('admin/classes');
        $query = $this->buildQueryParams($params);
        header('Location: ' . $baseUrl . ($query ? '?' . $query : ''));
        exit;
    }

    private function redirectToShow(int $classId, array $params = []): void
    {
        $baseUrl = url_for('admin/classes/show');
        $queryParams = array_merge(['id' => $classId], array_filter($params, static function ($value) {
            return $value !== null && $value !== '';
        }));
        header('Location: ' . $baseUrl . '?' . http_build_query($queryParams));
        exit;
    }

    private function buildQueryParams(array $params): string
    {
        $queryParams = [];

        $grade = trim((string) ($params['grade'] ?? ''));
        if ($grade !== '' && $grade !== 'all' && $this->service->isValidGrade($grade)) {
            $queryParams['grade'] = $grade;
        } elseif ($grade === 'all') {
            $queryParams['grade'] = 'all';
        }

        $search = trim((string) ($params['search'] ?? ''));
        if ($search !== '') {
            $queryParams['search'] = $search;
        }

        $page = isset($params['page']) ? (int) $params['page'] : null;
        if ($page !== null && $page > 1) {
            $queryParams['page'] = $page;
        }

        return http_build_query($queryParams);
    }

    private function normalizeGradeFilterForView(string $grade, array $gradeOptions): ?string
    {
        $grade = trim($grade);
        if ($grade === '' || $grade === 'all') {
            return null;
        }

        return array_key_exists($grade, $gradeOptions) ? $grade : null;
    }
}
