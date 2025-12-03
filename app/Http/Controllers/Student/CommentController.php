<?php

declare(strict_types=1);

namespace App\Http\Controllers\Student;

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

    public function __construct(?CommentService $service = null)
    {
        parent::__construct();

        if ($service !== null) {
            $this->service = $service;
            return;
        }

        $database = $this->db;
        if ($database === null) {
            throw new RuntimeException('Không thể khởi tạo kết nối cơ sở dữ liệu.');
        }

        $classRepository = new ClassRepository($database);
        $subjectRepository = new SubjectRepository($database);
        $commentRepository = new CommentRepository($database);

        $this->service = new CommentService($commentRepository, $classRepository, $subjectRepository);
    }

    public function index(): void
    {
        $this->addCss('css/student/comments.css');
        $this->addScript('js/student/comment-reader.js');

        $user = $this->requireStudent();
        $studentId = (int) ($user['user_id'] ?? 0);

        $filters = $this->extractFilters([
            'comment_type' => static fn (?string $value) => $value !== null && $value !== '' ? $value : null,
            'start_date' => static fn (?string $value) => $value !== null && $value !== '' ? $value : null,
            'end_date' => static fn (?string $value) => $value !== null && $value !== '' ? $value : null,
        ]);

        $page = $this->getPositiveInt($_GET['page'] ?? '1', 1);
        $perPage = 15;

        $result = $this->service->getStudentCommentsPaginated($studentId, $filters, $page, $perPage);
        $commentTypes = $this->service->getCommentTypes();

        $data = [
            'pageTitle' => 'Nhận xét từ Giáo viên',
            'currentUser' => $user,
            'comments' => $result['data'],
            'pagination' => $result['pagination'],
            'filters' => $filters,
            'commentTypes' => $commentTypes,
            'success' => Session::flash('success'),
            'errors' => Session::flash('errors') ?? [],
        ];

        $this->render('student/comments/index', $data);
    }

    public function show(int $id = null): void
    {
        $user = $this->requireStudent();
        $studentId = (int) ($user['user_id'] ?? 0);

        $commentId = $this->resolveIdentifier($id, $_GET['id'] ?? null);
        if ($commentId <= 0) {
            Session::flash('errors', ['Nhận xét không hợp lệ.']);
            $this->redirectTo('student/comments');
        }

        if (!$this->service->canStudentViewComment($commentId, $studentId)) {
            Session::flash('errors', ['Bạn không có quyền xem nhận xét này.']);
            $this->redirectTo('student/comments');
        }

        $comment = $this->service->getById($commentId);
        if ($comment === null) {
            Session::flash('errors', ['Nhận xét không tồn tại.']);
            $this->redirectTo('student/comments');
        }

        $data = [
            'pageTitle' => 'Chi tiết Nhận xét',
            'currentUser' => $user,
            'comment' => $comment,
        ];

        $this->render('student/comments/show', $data);
    }

    private function requireStudent(): array
    {
        $user = Session::get('user');
        if ($user === null || !isset($user['role_name']) || !role_matches((string) $user['role_name'], ['student'])) {
            Session::flash('errors', ['auth' => 'Bạn không có quyền truy cập khu vực học sinh.']);
            $redirect = $user && isset($user['role_name']) ? route_for_role((string) $user['role_name']) : url_for('login');
            header('Location: ' . $redirect);
            exit;
        }

        return $user;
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

    private function resolveIdentifier(?int $provided, mixed $fallback): int
    {
        if ($provided !== null && $provided > 0) {
            return $provided;
        }

        $fallbackId = is_numeric($fallback) ? (int) $fallback : 0;
        return $fallbackId > 0 ? $fallbackId : 0;
    }

    private function redirectTo(string $route): void
    {
        header('Location: ' . url_for($route));
        exit;
    }
}
