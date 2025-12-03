<?php

declare(strict_types=1);

namespace App\Http\Controllers\Teacher;

use App\Core\App;
use App\Core\Controller;
use App\Core\Session;
use App\Services\Teacher\TeacherGradeService;

class GradeController extends Controller
{
    private TeacherGradeService $service;

    public function __construct(?TeacherGradeService $service = null)
    {
        parent::__construct();

        if ($service === null) {
            $service = App::get(TeacherGradeService::class);
        }

        $this->service = $service;
    }

    public function index(): void
    {
        $this->addScript('js/teacher/grade-modal.js');


        $user = Session::get('user');
        if ($user === null) {
            $this->redirectToLogin();
        }

        $classId = isset($_GET['class_id']) ? (int) $_GET['class_id'] : 0;
        if ($classId <= 0) {
            Session::flash('errors', ['Thiếu thông tin lớp học.']);
            $this->redirectToClasses();
        }

        $teacherId = (int) ($user['user_id'] ?? 0);
        $classContext = $this->service->getClassContext($teacherId, $classId);
        if ($classContext === null) {
            Session::flash('errors', ['Bạn không có quyền truy cập lớp học này.']);
            $this->redirectToClasses();
        }

        $columns = $this->service->listGradeColumns($teacherId, $classId);
        $subjectOptions = $this->service->getSubjectOptions($teacherId, $classId);
        $oldInput = Session::flash('old') ?? [];

        $data = [
            'pageTitle' => 'Quản lý điểm số',
            'currentUser' => $user,
            'success' => Session::flash('success'),
            'errors' => Session::flash('errors') ?? [],
            'columns' => $columns,
            'subjectOptions' => $subjectOptions,
            'classId' => $classId,
            'classContext' => $classContext,
            'oldInput' => $oldInput,
        ];

        $this->render('teacher/grades/index', $data);
    }

    public function storeColumn(): void
    {
        $this->ensurePost('teacher/grades');

        $user = Session::get('user');
        if ($user === null) {
            $this->redirectToLogin();
        }

        $teacherId = (int) ($user['user_id'] ?? 0);
        $result = $this->service->createGradeColumn($teacherId, $_POST);

        if (!$result['success']) {
            Session::flash('errors', $result['errors']);
            Session::flash('old', $_POST);
        } else {
            Session::flash('success', 'Đã tạo cột điểm mới.');
            Session::flash('old', []);
        }

        $classId = (int) ($_POST['class_id'] ?? 0);
        $this->redirectWithQuery('teacher/grades', ['class_id' => $classId]);
    }

    public function updateColumn(): void
    {
        $this->ensurePost('teacher/grades');

        $user = Session::get('user');
        if ($user === null) {
            $this->redirectToLogin();
        }

        $columnId = (int) ($_POST['column_id'] ?? 0);
        if ($columnId <= 0) {
            Session::flash('errors', ['Thiếu mã cột điểm cần cập nhật.']);
            $this->redirectWithQuery('teacher/grades', ['class_id' => (int) ($_POST['class_id'] ?? 0)]);
        }

        $teacherId = (int) ($user['user_id'] ?? 0);
        $result = $this->service->updateGradeColumn($teacherId, $columnId, $_POST);

        if (!$result['success']) {
            Session::flash('errors', $result['errors']);
            Session::flash('old', $_POST);
        } else {
            Session::flash('success', 'Đã cập nhật cột điểm.');
            Session::flash('old', []);
        }

        $classId = (int) ($_POST['class_id'] ?? 0);
        $this->redirectWithQuery('teacher/grades', ['class_id' => $classId]);
    }

    public function deleteColumn(): void
    {
        $this->ensurePost('teacher/grades');

        $user = Session::get('user');
        if ($user === null) {
            $this->redirectToLogin();
        }

        $columnId = (int) ($_POST['column_id'] ?? 0);
        $classId = (int) ($_POST['class_id'] ?? 0);
        if ($columnId <= 0 || $classId <= 0) {
            Session::flash('errors', ['Thiếu dữ liệu để xóa cột điểm.']);
            $this->redirectWithQuery('teacher/grades', ['class_id' => $classId]);
        }

        $teacherId = (int) ($user['user_id'] ?? 0);
        $result = $this->service->deleteGradeColumn($teacherId, $columnId);

        if (!$result['success']) {
            Session::flash('errors', $result['errors']);
        } else {
            Session::flash('success', 'Đã xóa cột điểm và toàn bộ điểm liên quan.');
        }

        $this->redirectWithQuery('teacher/grades', ['class_id' => $classId]);
    }

    public function edit(): void
    {
        $user = Session::get('user');
        if ($user === null) {
            $this->redirectToLogin();
        }

        $columnId = isset($_GET['column_id']) ? (int) $_GET['column_id'] : 0;
        if ($columnId <= 0) {
            Session::flash('errors', ['Không xác định được cột điểm.']);
            $this->redirectToClasses();
        }

        $teacherId = (int) ($user['user_id'] ?? 0);
        $details = $this->service->getColumnDetails($teacherId, $columnId);
        if ($details === null) {
            Session::flash('errors', ['Bạn không có quyền truy cập cột điểm này.']);
            $this->redirectToClasses();
        }

        $subjectLabel = $details['subject_name'] ?: $details['name'];
        $classLabel = $details['class_name'] ?: ('Lớp ' . $details['class_id']);

        $data = [
            'pageTitle' => 'Nhập điểm - ' . $subjectLabel . ' · ' . $classLabel,
            'currentUser' => $user,
            'success' => Session::flash('success'),
            'errors' => Session::flash('errors') ?? [],
            'column' => $details,
        ];

        $this->render('teacher/grades/edit', $data);
    }

    public function updateGrades(): void
    {
        $this->ensurePost('teacher/grades');

        $user = Session::get('user');
        if ($user === null) {
            $this->redirectToLogin();
        }

        $columnId = (int) ($_POST['column_id'] ?? 0);
        if ($columnId <= 0) {
            Session::flash('errors', ['Thiếu mã cột điểm.']);
            $this->redirectToClasses();
        }

        $teacherId = (int) ($user['user_id'] ?? 0);
        $result = $this->service->saveGrades($teacherId, $columnId, $_POST);

        if (!$result['success']) {
            Session::flash('errors', $result['errors']);
        } else {
            Session::flash('success', 'Đã lưu điểm cho lớp.');
        }

        $this->redirectWithQuery('teacher/grades/edit', ['column_id' => $columnId]);
    }

    public function destroyGrade(): void
    {
        $this->ensurePost('teacher/grades');

        $user = Session::get('user');
        if ($user === null) {
            $this->redirectToLogin();
        }

        $columnId = (int) ($_POST['column_id'] ?? 0);
        $gradeId = (int) ($_POST['grade_id'] ?? 0);
        if ($columnId <= 0 || $gradeId <= 0) {
            Session::flash('errors', ['Thiếu dữ liệu để xóa điểm.']);
            $this->redirectToClasses();
        }

        $teacherId = (int) ($user['user_id'] ?? 0);
        $result = $this->service->deleteGrade($teacherId, $columnId, $gradeId);

        if (!$result['success']) {
            Session::flash('errors', $result['errors']);
        } else {
            Session::flash('success', 'Đã xóa điểm khỏi cột.');
        }

        $this->redirectWithQuery('teacher/grades/edit', ['column_id' => $columnId]);
    }

    public function saveGradeAjax(): void
    {
        if (!$this->isAjaxRequest()) {
            $this->respondJson(['success' => false, 'message' => 'Invalid request type'], 400);
        }

        $csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        $sessionToken = $_SESSION['csrf_token'] ?? '';
        if ($csrfToken === '' || $csrfToken !== $sessionToken) {
            $this->respondJson(['success' => false, 'message' => 'CSRF token validation failed'], 403);
        }

        $data = $this->getJsonBody();

        $user = Session::get('user');
        if ($user === null) {
            $this->respondJson(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $teacherId = (int) ($user['user_id'] ?? 0);

        $errors = [];
        if (empty($data['student_id'])) {
            $errors['student_id'] = 'Student ID is required';
        }
        if (empty($data['column_id'])) {
            $errors['column_id'] = 'Column ID is required';
        }

        if (!isset($data['score']) || $data['score'] === '') {
            $data['score'] = null;
        } elseif (!is_numeric($data['score']) || (float) $data['score'] < 0 || (float) $data['score'] > 10) {
            $errors['score'] = 'Điểm phải từ 0 đến 10';
        }

        if ($errors !== []) {
            $this->respondJson(['success' => false, 'message' => 'Dữ liệu không hợp lệ', 'errors' => $errors], 422);
        }

        $columnId = (int) $data['column_id'];
        $studentId = (int) $data['student_id'];
        $score = $data['score'] !== null ? (float) $data['score'] : null;
        $gradeId = !empty($data['grade_id']) ? (int) $data['grade_id'] : null;

        $column = $this->service->getColumnDetails($teacherId, $columnId);
        if ($column === null) {
            $this->respondJson(['success' => false, 'message' => 'Bạn không có quyền chỉnh sửa cột điểm này'], 403);
        }

        $result = $this->service->saveGradeAjax($teacherId, $columnId, $studentId, $score, $gradeId);
        if (!$result['success']) {
            $message = $result['message'] ?? 'Lỗi khi lưu điểm';
            $this->respondJson(['success' => false, 'message' => $message], 500);
        }

        $this->respondJson([
            'success' => true,
            'message' => 'Đã lưu điểm thành công',
            'data' => [
                'grade_id' => $result['grade_id'],
                'score' => $score,
                'grade_date' => $result['grade_date'] ?? date('Y-m-d'),
            ],
        ]);
    }

    private function ensurePost(string $fallbackRoute): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->redirectTo($fallbackRoute);
        }
    }

    private function redirectTo(string $route): void
    {
        header('Location: ' . url_for($route));
        exit;
    }

    private function redirectToLogin(): void
    {
        $this->redirectTo('login');
    }

    private function redirectToClasses(): void
    {
        $this->redirectTo('teacher/classes');
    }

    private function redirectWithQuery(string $route, array $params = []): void
    {
        $filtered = array_filter($params, static fn($value) => $value !== null && $value !== '');
        $query = $filtered ? ('?' . http_build_query($filtered)) : '';
        header('Location: ' . url_for($route) . $query);
        exit;
    }

    private function isAjaxRequest(): bool
    {
        return !empty($_SERVER['HTTP_X_REQUESTED_WITH'])
            && strtolower((string) $_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }

    private function getJsonBody(): array
    {
        $json = file_get_contents('php://input');
        $decoded = json_decode($json, true);

        return is_array($decoded) ? $decoded : [];
    }

    private function respondJson(array $payload, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE);
        exit;
    }
}
