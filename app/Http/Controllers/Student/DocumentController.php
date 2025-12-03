<?php

declare(strict_types=1);

namespace App\Http\Controllers\Student;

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
        $this->addCss('css/student/documents.css');
        $this->addScript('js/student/document-viewer.js');

        $user = $this->getAuthenticatedStudent();
        $studentId = (int) ($user['user_id'] ?? 0);

        $filters = $this->extractFilters([
            'subject_id' => static fn (?string $value) => $value !== null ? max((int) $value, 0) : null,
            'search' => static fn (?string $value) => $value !== null && trim($value) !== '' ? trim($value) : null,
        ]);

        $page = $this->getPositiveInt($_GET['page'] ?? '1', 1);
        $perPage = 20;

        $result = $this->service->getStudentDocumentsPaginated($studentId, $filters, $page, $perPage);
        $subjects = $this->service->getAllSubjects();

        $data = [
            'pageTitle' => 'Tài liệu học tập',
            'currentUser' => $user,
            'documents' => $result['data'],
            'pagination' => $result['pagination'],
            'filters' => $filters,
            'subjects' => $subjects,
            'success' => Session::flash('success'),
            'errors' => Session::flash('errors') ?? [],
        ];

        $this->render('student/documents/index', $data);
    }

    public function show(int $id = null): void
    {
        $user = $this->getAuthenticatedStudent();
        $studentId = (int) ($user['user_id'] ?? 0);

        $documentId = $this->resolveDocumentId($id, $_GET['id'] ?? null);
        if ($documentId <= 0) {
            Session::flash('errors', ['Tài liệu không hợp lệ.']);
            $this->redirectTo('student/documents');
        }

        if (!$this->service->canStudentAccess($documentId, $studentId)) {
            Session::flash('errors', ['Bạn không có quyền xem tài liệu này.']);
            $this->redirectTo('student/documents');
        }

        $document = $this->service->getById($documentId);
        if ($document === null) {
            Session::flash('errors', ['Tài liệu không tồn tại.']);
            $this->redirectTo('student/documents');
        }

        $data = [
            'pageTitle' => $document['title'] ?? 'Tài liệu học tập',
            'currentUser' => $user,
            'document' => $document,
            'success' => Session::flash('success'),
            'errors' => Session::flash('errors') ?? [],
        ];

        $this->render('student/documents/show', $data);
    }

    public function download(int $id = null): void
    {
        $user = $this->getAuthenticatedStudent();
        $studentId = (int) ($user['user_id'] ?? 0);

        $documentId = $this->resolveDocumentId($id, $_GET['id'] ?? null);
        if ($documentId <= 0) {
            Session::flash('errors', ['Tài liệu không hợp lệ.']);
            $this->redirectTo('student/documents');
        }

        if (!$this->service->canStudentAccess($documentId, $studentId)) {
            Session::flash('errors', ['Bạn không có quyền tải tài liệu này.']);
            $this->redirectTo('student/documents');
        }

        $download = $this->service->getDownloadInfo($documentId);
        if ($download === null) {
            Session::flash('errors', ['Không tìm thấy file tài liệu.']);
            $this->redirectTo('student/documents');
        }

        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . $download['file_name'] . '"');
        header('Content-Length: ' . filesize($download['file_path']));
        header('Cache-Control: must-revalidate');
        header('Pragma: public');

        readfile($download['file_path']);
        exit;
    }

    private function getAuthenticatedStudent(): array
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

    private function redirectTo(string $route): void
    {
        header('Location: ' . url_for($route));
        exit;
    }
}
