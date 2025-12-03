<?php

declare(strict_types=1);

namespace App\Http\Controllers\Teacher;

use App\Core\Controller;
use App\Core\Session;
use App\Repositories\ClassRepository;
use App\Repositories\CommentRepository;
use App\Repositories\SubjectRepository;
use App\Services\CommentService;
use RuntimeException;
use function route_for_role;
use function role_matches;
use function url_for;

class CommentController extends Controller
{
    private CommentService $service;
    private ClassRepository $classRepository;
    private SubjectRepository $subjectRepository;

    public function __construct(
        ?CommentService $service = null,
        ?ClassRepository $classRepository = null,
        ?SubjectRepository $subjectRepository = null
    ) {
        parent::__construct();

        if ($service !== null && $classRepository !== null && $subjectRepository !== null) {
            $this->service = $service;
            $this->classRepository = $classRepository;
            $this->subjectRepository = $subjectRepository;
            return;
        }

        $database = $this->db;
        if ($database === null) {
            throw new RuntimeException('Không thể khởi tạo kết nối cơ sở dữ liệu.');
        }

        $this->classRepository = $classRepository ?? new ClassRepository($database);
        $this->subjectRepository = $subjectRepository ?? new SubjectRepository($database);
        $commentRepository = new CommentRepository($database);

        $this->service = $service ?? new CommentService(
            $commentRepository,
            $this->classRepository,
            $this->subjectRepository
        );
    }

    public function index(): void
    {



        $user = $this->requireTeacher();
        $teacherId = (int) ($user['user_id'] ?? 0);

        $filters = $this->extractFilters([
            'class_id' => static fn(?string $value) => $value !== null && $value !== '' ? (int) $value : null,
            'subject_id' => static fn(?string $value) => $value !== null && $value !== '' ? (int) $value : null,
            'comment_type' => static fn(?string $value) => $value !== null && $value !== '' ? $value : null,
            'start_date' => static fn(?string $value) => $value !== null && $value !== '' ? $value : null,
            'end_date' => static fn(?string $value) => $value !== null && $value !== '' ? $value : null,
        ]);

        $page = $this->getPositiveInt($_GET['page'] ?? '1', 1);
        $perPage = 20;

        $result = $this->service->getTeacherCommentsPaginated($teacherId, $filters, $page, $perPage);
        $classes = $this->mapModels($this->classRepository->getByTeacher($teacherId));
        $subjects = $this->subjectRepository->getAll();
        $commentTypes = $this->service->getCommentTypes();

        $data = [
            'pageTitle' => 'Quản lý Nhận xét',
            'currentUser' => $user,
            'comments' => $result['data'],
            'pagination' => $result['pagination'],
            'filters' => $filters,
            'classes' => $classes,
            'subjects' => $subjects,
            'commentTypes' => $commentTypes,
            'success' => Session::flash('success'),
            'errors' => Session::flash('errors') ?? [],
        ];

        $this->render('teacher/comments/index', $data);
    }

    public function create(): void
    {
        $user = $this->requireTeacher();
        $teacherId = (int) ($user['user_id'] ?? 0);

        $classes = $this->mapModels($this->classRepository->getByTeacher($teacherId));
        if ($classes === []) {
            Session::flash('errors', ['Bạn chưa được phân công lớp nào. Vui lòng liên hệ quản trị viên.']);
            $this->redirectTo('teacher/comments');
        }

        $subjects = $this->subjectRepository->getAll();
        $commentTypes = $this->service->getCommentTypes();

        $prefill = [
            'class_id' => isset($_GET['class_id']) ? (int) $_GET['class_id'] : null,
            'student_id' => isset($_GET['student_id']) ? (int) $_GET['student_id'] : null,
            'subject_id' => isset($_GET['subject_id']) ? (int) $_GET['subject_id'] : null,
        ];

        $oldInput = Session::flash('old') ?? [];
        $formData = [
            'class_id' => $oldInput['class_id'] ?? $prefill['class_id'] ?? '',
            'student_id' => $oldInput['student_id'] ?? $prefill['student_id'] ?? '',
            'subject_id' => $oldInput['subject_id'] ?? $prefill['subject_id'] ?? '',
            'comment_type' => $oldInput['comment_type'] ?? 'general',
            'comment_text' => $oldInput['comment_text'] ?? '',
            'comment_date' => $oldInput['comment_date'] ?? date('Y-m-d'),
        ];

        $data = [
            'pageTitle' => 'Tạo Nhận xét Mới',
            'currentUser' => $user,
            'classes' => $classes,
            'subjects' => $subjects,
            'commentTypes' => $commentTypes,
            'formData' => $formData,
            'errors' => Session::flash('errors') ?? [],
        ];

        $this->render('teacher/comments/create', $data);
    }

    public function store(): void
    {
        $this->ensurePost('teacher/comments');

        $user = $this->requireTeacher();
        $teacherId = (int) ($user['user_id'] ?? 0);

        $rawInput = [
            'class_id' => trim((string) ($_POST['class_id'] ?? '')),
            'student_id' => trim((string) ($_POST['student_id'] ?? '')),
            'subject_id' => trim((string) ($_POST['subject_id'] ?? '')),
            'comment_type' => trim((string) ($_POST['comment_type'] ?? '')),
            'comment_text' => trim((string) ($_POST['comment_text'] ?? '')),
            'comment_date' => trim((string) ($_POST['comment_date'] ?? date('Y-m-d'))),
        ];

        $payload = [
            'student_id' => $rawInput['student_id'] !== '' ? (int) $rawInput['student_id'] : 0,
            'teacher_id' => $teacherId,
            'class_id' => $rawInput['class_id'] !== '' ? (int) $rawInput['class_id'] : 0,
            'subject_id' => $rawInput['subject_id'] !== '' ? (int) $rawInput['subject_id'] : 0,
            'comment_type' => $rawInput['comment_type'],
            'comment_text' => $rawInput['comment_text'],
            'comment_date' => $rawInput['comment_date'] !== '' ? $rawInput['comment_date'] : date('Y-m-d'),
        ];

        $result = $this->service->create($payload);

        if (!$result['success']) {
            Session::flash('errors', $result['errors']);
            Session::flash('old', $rawInput);
            $this->redirectTo('teacher/comments/create');
        }

        Session::flash('success', 'Nhận xét đã được tạo thành công!');
        Session::flash('old', []);
        $this->redirectTo('teacher/comments');
    }

    public function edit(string|int|null $id = null): void
    {
        $user = $this->requireTeacher();
        $teacherId = (int) ($user['user_id'] ?? 0);

        $commentId = $this->resolveIdentifier($id, $_GET['id'] ?? null);
        if ($commentId <= 0) {
            Session::flash('errors', ['Nhận xét không hợp lệ.']);
            $this->redirectTo('teacher/comments');
        }

        if (!$this->service->canTeacherManageComment($commentId, $teacherId)) {
            Session::flash('errors', ['Bạn không có quyền chỉnh sửa nhận xét này.']);
            $this->redirectTo('teacher/comments');
        }

        $comment = $this->service->getById($commentId);
        if ($comment === null) {
            Session::flash('errors', ['Nhận xét không tồn tại.']);
            $this->redirectTo('teacher/comments');
        }

        $classes = $this->mapModels($this->classRepository->getByTeacher($teacherId));
        $subjects = $this->subjectRepository->getAll();
        $commentTypes = $this->service->getCommentTypes();

        $oldInput = Session::flash('old') ?? [];
        $formData = array_merge($comment, $oldInput);
        if (empty($formData['comment_date'])) {
            $formData['comment_date'] = $comment['comment_date'];
        }

        $classIdForStudents = isset($formData['class_id']) ? (int) $formData['class_id'] : (int) ($comment['class_id'] ?? 0);
        $students = $classIdForStudents > 0
            ? $this->mapModels($this->classRepository->getStudentsByClass($classIdForStudents))
            : [];

        $data = [
            'pageTitle' => 'Chỉnh sửa Nhận xét',
            'currentUser' => $user,
            'comment' => $comment,
            'classes' => $classes,
            'subjects' => $subjects,
            'commentTypes' => $commentTypes,
            'formData' => $formData,
            'students' => $students,
            'errors' => Session::flash('errors') ?? [],
        ];

        $this->render('teacher/comments/edit', $data);
    }

    public function update(string|int|null $id = null): void
    {
        $this->ensurePost('teacher/comments');

        $user = $this->requireTeacher();
        $teacherId = (int) ($user['user_id'] ?? 0);

        $commentId = $this->resolveIdentifier($id, $_POST['comment_id'] ?? null);
        if ($commentId <= 0) {
            Session::flash('errors', ['Nhận xét không hợp lệ.']);
            $this->redirectTo('teacher/comments');
        }

        if (!$this->service->canTeacherManageComment($commentId, $teacherId)) {
            Session::flash('errors', ['Bạn không có quyền chỉnh sửa nhận xét này.']);
            $this->redirectTo('teacher/comments');
        }

        $rawInput = [
            'class_id' => trim((string) ($_POST['class_id'] ?? '')),
            'student_id' => trim((string) ($_POST['student_id'] ?? '')),
            'subject_id' => trim((string) ($_POST['subject_id'] ?? '')),
            'comment_type' => trim((string) ($_POST['comment_type'] ?? '')),
            'comment_text' => trim((string) ($_POST['comment_text'] ?? '')),
            'comment_date' => trim((string) ($_POST['comment_date'] ?? date('Y-m-d'))),
        ];

        $payload = [
            'student_id' => $rawInput['student_id'] !== '' ? (int) $rawInput['student_id'] : 0,
            'teacher_id' => $teacherId,
            'class_id' => $rawInput['class_id'] !== '' ? (int) $rawInput['class_id'] : 0,
            'subject_id' => $rawInput['subject_id'] !== '' ? (int) $rawInput['subject_id'] : 0,
            'comment_type' => $rawInput['comment_type'],
            'comment_text' => $rawInput['comment_text'],
            'comment_date' => $rawInput['comment_date'] !== '' ? $rawInput['comment_date'] : date('Y-m-d'),
        ];

        $result = $this->service->update($commentId, $payload);

        if (!$result['success']) {
            Session::flash('errors', $result['errors']);
            Session::flash('old', $rawInput);
            $this->redirectWithId('teacher/comments/{id}/edit', $commentId);
        }

        Session::flash('success', 'Nhận xét đã được cập nhật thành công!');
        Session::flash('old', []);
        $this->redirectTo('teacher/comments');
    }

    public function destroy(): void
    {
        $this->ensurePost('teacher/comments');

        $user = $this->requireTeacher();
        $teacherId = (int) ($user['user_id'] ?? 0);
        $commentId = isset($_POST['comment_id']) ? (int) $_POST['comment_id'] : 0;

        if ($commentId <= 0) {
            Session::flash('errors', ['Nhận xét không hợp lệ.']);
            $this->redirectTo('teacher/comments');
        }

        $result = $this->service->delete($commentId, $teacherId);
        if (!$result['success']) {
            Session::flash('errors', $result['errors']);
        } else {
            Session::flash('success', 'Nhận xét đã được xóa thành công!');
        }

        $this->redirectTo('teacher/comments');
    }

    public function getStudentsByClass(): void
    {
        header('Content-Type: application/json');

        $user = $this->requireTeacher();
        $teacherId = (int) ($user['user_id'] ?? 0);
        $classId = isset($_GET['class_id']) ? (int) $_GET['class_id'] : 0;

        if ($classId <= 0) {
            echo json_encode(['success' => false, 'message' => 'Lớp học không hợp lệ']);
            return;
        }

        if (!$this->classRepository->isTeacherAssignedToClass($teacherId, $classId)) {
            echo json_encode(['success' => false, 'message' => 'Bạn không có quyền xem danh sách lớp này']);
            return;
        }

        $students = $this->mapModels($this->classRepository->getStudentsByClass($classId));

        echo json_encode([
            'success' => true,
            'students' => $students,
        ]);
    }

    private function requireTeacher(): array
    {
        $user = Session::get('user');
        if ($user === null || !isset($user['role_name']) || !role_matches((string) $user['role_name'], ['teacher', 'admin'])) {
            Session::flash('errors', ['auth' => 'Bạn không có quyền truy cập khu vực giáo viên.']);
            $redirect = $user && isset($user['role_name']) ? route_for_role((string) $user['role_name']) : url_for('login');
            header('Location: ' . $redirect);
            exit;
        }

        return $user;
    }

    private function ensurePost(string $fallback): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->redirectTo($fallback);
        }
    }

    private function redirectTo(string $route): void
    {
        header('Location: ' . url_for($route));
        exit;
    }

    private function redirectWithId(string $pattern, int $id): void
    {
        $path = str_replace('{id}', (string) $id, $pattern);
        $this->redirectTo($path);
    }

    private function extractFilters(array $map): array
    {
        $result = [];

        foreach ($map as $key => $callback) {
            $raw = $_GET[$key] ?? null;
            $value = $callback($raw === '' ? null : (is_string($raw) ? $raw : (string) $raw));
            if ($value !== null) {
                $result[$key] = $value;
            }
        }

        return $result;
    }

    private function getPositiveInt(string $value, int $default): int
    {
        $intValue = (int) $value;
        return $intValue > 0 ? $intValue : $default;
    }

    private function resolveIdentifier(string|int|null $provided, mixed $fallback): int
    {
        if ($provided !== null) {
            $providedInt = is_numeric($provided) ? (int) $provided : 0;
            if ($providedInt > 0) {
                return $providedInt;
            }
        }

        $fallbackId = is_numeric($fallback) ? (int) $fallback : 0;
        return $fallbackId > 0 ? $fallbackId : 0;
    }

    private function mapModels(array $items): array
    {
        return array_map(static function ($item): array {
            if (is_object($item) && method_exists($item, 'toArray')) {
                return $item->toArray();
            }

            return (array) $item;
        }, $items);
    }
}
