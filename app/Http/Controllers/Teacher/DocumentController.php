<?php

declare(strict_types=1);

namespace App\Http\Controllers\Teacher;

use App\Core\Controller;
use App\Core\Session;
use App\Repositories\ClassRepository;
use App\Repositories\DocumentRepository;
use App\Repositories\SubjectRepository;
use App\Services\DocumentService;
use RuntimeException;

class DocumentController extends Controller
{
    private DocumentService $service;

    public function __construct(?DocumentService $service = null)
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

        $documentRepository = new DocumentRepository($database);
        $classRepository = new ClassRepository($database);
        $subjectRepository = new SubjectRepository($database);

        $this->service = new DocumentService($documentRepository, $classRepository, $subjectRepository);
    }

    public function index(): void
    {



        $user = $this->getAuthenticatedTeacher();
        $teacherId = (int) ($user['user_id'] ?? 0);

        $filters = $this->extractFilters([
            'class_id' => static fn(?string $value) => $value !== null ? max((int) $value, 0) : null,
            'subject_id' => static fn(?string $value) => $value !== null ? max((int) $value, 0) : null,
            'search' => static fn(?string $value) => $value !== null && trim($value) !== '' ? trim($value) : null,
        ]);

        $page = $this->getPositiveInt($_GET['page'] ?? '1', 1);
        $perPage = 20;

        $result = $this->service->getTeacherDocumentsPaginated($teacherId, $filters, $page, $perPage);
        $classes = $this->service->getTeacherClasses($teacherId);
        $subjects = $this->service->getAllSubjects();

        $data = [
            'pageTitle' => 'Quản lý Tài liệu',
            'currentUser' => $user,
            'documents' => $result['data'],
            'pagination' => $result['pagination'],
            'filters' => $filters,
            'classes' => $classes,
            'subjects' => $subjects,
            'success' => Session::flash('success'),
            'errors' => Session::flash('errors') ?? [],
            'maxFileSizeMB' => $this->service->getMaxFileSizeMB(),
            'allowedFileTypes' => $this->service->getAllowedFileTypes(),
        ];

        $this->render('teacher/documents/index', $data);
    }

    public function create(): void
    {
        $user = $this->getAuthenticatedTeacher();
        $teacherId = (int) ($user['user_id'] ?? 0);

        $classes = $this->service->getTeacherClasses($teacherId);
        if ($classes === []) {
            Session::flash('errors', ['Bạn chưa được phân công lớp nào. Vui lòng liên hệ quản trị viên.']);
            $this->redirectTo('teacher/documents');
        }

        $subjects = $this->service->getAllSubjects();

        $data = [
            'pageTitle' => 'Tải lên Tài liệu',
            'currentUser' => $user,
            'classes' => $classes,
            'subjects' => $subjects,
            'errors' => Session::flash('errors') ?? [],
            'oldInput' => Session::flash('old_input') ?? [],
            'maxFileSizeMB' => $this->service->getMaxFileSizeMB(),
            'allowedFileTypes' => $this->service->getAllowedFileTypes(),
        ];

        $this->render('teacher/documents/create', $data);
    }

    public function store(): void
    {
        $this->ensurePost('teacher/documents/create');

        $user = $this->getAuthenticatedTeacher();
        $teacherId = (int) ($user['user_id'] ?? 0);

        $payload = [
            'title' => (string) ($_POST['title'] ?? ''),
            'class_id' => (int) ($_POST['class_id'] ?? 0),
            'subject_id' => (int) ($_POST['subject_id'] ?? 0),
            'uploaded_by_id' => $teacherId,
        ];

        $file = $_FILES['document_file'] ?? null;
        if (!is_array($file) || empty($file['tmp_name'])) {
            Session::flash('errors', ['Vui lòng chọn file để tải lên.']);
            Session::flash('old_input', $payload);
            $this->redirectTo('teacher/documents/create');
        }

        if (!$this->service->teacherHasClassAccess($teacherId, $payload['class_id'])) {
            Session::flash('errors', ['Bạn không có quyền tải tài liệu cho lớp này.']);
            Session::flash('old_input', $payload);
            $this->redirectTo('teacher/documents/create');
        }

        $result = $this->service->create($payload, $file);

        if (!$result['success']) {
            $messages = $result['errors'] ?? [$result['message'] ?? 'Không thể tải lên tài liệu.'];
            Session::flash('errors', $messages);
            Session::flash('old_input', $payload);
            $this->redirectTo('teacher/documents/create');
        }

        Session::flash('success', $result['message']);
        Session::flash('old_input', []);
        $this->redirectTo('teacher/documents');
    }

    public function edit(string $id): void
    {
        $user = $this->getAuthenticatedTeacher();
        $teacherId = (int) ($user['user_id'] ?? 0);

        $documentId = $this->resolveDocumentId((int) $id, $_GET['id'] ?? null);
        if ($documentId <= 0) {
            Session::flash('errors', ['Tài liệu không hợp lệ.']);
            $this->redirectTo('teacher/documents');
        }

        if (!$this->service->canTeacherAccess($documentId, $teacherId)) {
            Session::flash('errors', ['Bạn không có quyền chỉnh sửa tài liệu này.']);
            $this->redirectTo('teacher/documents');
        }

        $document = $this->service->getById($documentId);
        if ($document === null) {
            Session::flash('errors', ['Tài liệu không tồn tại.']);
            $this->redirectTo('teacher/documents');
        }

        $classes = $this->service->getTeacherClasses($teacherId);
        $subjects = $this->service->getAllSubjects();

        $data = [
            'pageTitle' => 'Chỉnh sửa Tài liệu',
            'currentUser' => $user,
            'document' => $document,
            'classes' => $classes,
            'subjects' => $subjects,
            'errors' => Session::flash('errors') ?? [],
            'oldInput' => Session::flash('old_input') ?? [],
        ];

        $this->render('teacher/documents/edit', $data);
    }

    public function update(string $id): void
    {
        $this->ensurePost('teacher/documents');

        $user = $this->getAuthenticatedTeacher();
        $teacherId = (int) ($user['user_id'] ?? 0);

        $documentId = $this->resolveDocumentId((int) $id, $_POST['document_id'] ?? null);
        if ($documentId <= 0) {
            Session::flash('errors', ['Tài liệu không hợp lệ.']);
            $this->redirectTo('teacher/documents');
        }

        if (!$this->service->canTeacherAccess($documentId, $teacherId)) {
            Session::flash('errors', ['Bạn không có quyền chỉnh sửa tài liệu này.']);
            $this->redirectTo('teacher/documents');
        }

        $payload = [
            'title' => (string) ($_POST['title'] ?? ''),
            'class_id' => (int) ($_POST['class_id'] ?? 0),
            'subject_id' => (int) ($_POST['subject_id'] ?? 0),
        ];

        if (!$this->service->teacherHasClassAccess($teacherId, $payload['class_id'])) {
            Session::flash('errors', ['Bạn không có quyền gán tài liệu cho lớp này.']);
            Session::flash('old_input', $payload);
            $this->redirectWithId('teacher/documents/{id}/edit', $documentId);
        }

        $result = $this->service->update($documentId, $payload);

        if (!$result['success']) {
            $messages = $result['errors'] ?? [$result['message'] ?? 'Không thể cập nhật tài liệu.'];
            Session::flash('errors', $messages);
            Session::flash('old_input', $payload);
            $this->redirectWithId('teacher/documents/{id}/edit', $documentId);
        }

        Session::flash('success', $result['message']);
        Session::flash('old_input', []);
        $this->redirectTo('teacher/documents');
    }

    public function destroy(string $id): void
    {
        $this->ensurePost('teacher/documents');

        $user = $this->getAuthenticatedTeacher();
        $teacherId = (int) ($user['user_id'] ?? 0);

        $documentId = $this->resolveDocumentId((int) $id, $_POST['document_id'] ?? null);
        if ($documentId <= 0) {
            Session::flash('errors', ['Tài liệu không hợp lệ.']);
            $this->redirectTo('teacher/documents');
        }

        if (!$this->service->canTeacherAccess($documentId, $teacherId)) {
            Session::flash('errors', ['Bạn không có quyền xóa tài liệu này.']);
            $this->redirectTo('teacher/documents');
        }

        $result = $this->service->delete($documentId);

        if (!$result['success']) {
            Session::flash('errors', [$result['message']]);
        } else {
            Session::flash('success', $result['message']);
        }

        $this->redirectTo('teacher/documents');
    }

    public function download(string $id): void
    {
        $user = $this->getAuthenticatedTeacher();
        $teacherId = (int) ($user['user_id'] ?? 0);

        $documentId = $this->resolveDocumentId((int) $id, $_GET['id'] ?? null);
        if ($documentId <= 0) {
            Session::flash('errors', ['Tài liệu không hợp lệ.']);
            $this->redirectTo('teacher/documents');
        }

        if (!$this->service->canTeacherAccess($documentId, $teacherId)) {
            Session::flash('errors', ['Bạn không có quyền tải tài liệu này.']);
            $this->redirectTo('teacher/documents');
        }

        $download = $this->service->getDownloadInfo($documentId);
        if ($download === null) {
            Session::flash('errors', ['Không tìm thấy file tài liệu.']);
            $this->redirectTo('teacher/documents');
        }

        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . $download['file_name'] . '"');
        header('Content-Length: ' . filesize($download['file_path']));
        header('Cache-Control: must-revalidate');
        header('Pragma: public');

        readfile($download['file_path']);
        exit;
    }

    public function show(?int $id = null): void
    {
        $user = $this->getAuthenticatedTeacher();
        $teacherId = (int) ($user['user_id'] ?? 0);

        $documentId = $this->resolveDocumentId($id, $_GET['id'] ?? null);
        if ($documentId <= 0) {
            Session::flash('errors', ['Tài liệu không hợp lệ.']);
            $this->redirectTo('teacher/documents');
        }

        if (!$this->service->canTeacherAccess($documentId, $teacherId)) {
            Session::flash('errors', ['Bạn không có quyền xem tài liệu này.']);
            $this->redirectTo('teacher/documents');
        }

        $document = $this->service->getById($documentId);
        if ($document === null) {
            Session::flash('errors', ['Tài liệu không tồn tại.']);
            $this->redirectTo('teacher/documents');
        }

        $data = [
            'pageTitle' => $document['title'] ?? 'Chi tiết tài liệu',
            'currentUser' => $user,
            'document' => $document,
            'success' => Session::flash('success'),
            'errors' => Session::flash('errors') ?? [],
        ];

        $this->render('teacher/documents/show', $data);
    }

    private function getAuthenticatedTeacher(): array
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
            if ($value !== null && $value !== 0 && $value !== '') {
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

    private function resolveDocumentId(?int $provided, mixed $fallback): int
    {
        if ($provided !== null && $provided > 0) {
            return $provided;
        }

        $fallbackId = is_numeric($fallback) ? (int) $fallback : 0;
        return $fallbackId > 0 ? $fallbackId : 0;
    }
}
