<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\ClassRepository;
use App\Repositories\DocumentRepository;
use App\Repositories\SubjectRepository;

class DocumentService
{
    private const ALLOWED_FILE_TYPES = [
        'pdf' => 'application/pdf',
        'doc' => 'application/msword',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'xls' => 'application/vnd.ms-excel',
        'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'ppt' => 'application/vnd.ms-powerpoint',
        'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'txt' => 'text/plain',
        'zip' => 'application/zip',
        'rar' => 'application/x-rar-compressed',
        'mp4' => 'video/mp4',
        'avi' => 'video/x-msvideo',
        'mov' => 'video/quicktime',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'gif' => 'image/gif',
    ];

    private const MAX_FILE_SIZE = 50 * 1024 * 1024; // 50 MB

    private DocumentRepository $documentRepository;
    private ClassRepository $classRepository;
    private SubjectRepository $subjectRepository;
    private string $publicPath;

    public function __construct(
        DocumentRepository $documentRepository,
        ClassRepository $classRepository,
        SubjectRepository $subjectRepository,
        ?string $publicPath = null
    ) {
        $this->documentRepository = $documentRepository;
        $this->classRepository = $classRepository;
        $this->subjectRepository = $subjectRepository;
        $this->publicPath = $publicPath ?? dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'public';
    }

    public function getAllPaginated(array $filters = [], int $page = 1, int $perPage = 20): array
    {
        $offset = ($page - 1) * $perPage;
        $data = $this->documentRepository->getAll($filters, $perPage, $offset);
        $total = $this->documentRepository->count($filters);

        return $this->buildPaginationPayload($data, $page, $perPage, $total);
    }

    public function getTeacherDocumentsPaginated(int $teacherId, array $filters = [], int $page = 1, int $perPage = 20): array
    {
        $offset = ($page - 1) * $perPage;
        $data = $this->documentRepository->getByTeacherAssignment($teacherId, $filters, $perPage, $offset);
        $total = $this->documentRepository->countByTeacherAssignment($teacherId, $filters);

        return $this->buildPaginationPayload($data, $page, $perPage, $total);
    }

    public function getStudentDocumentsPaginated(int $studentId, array $filters = [], int $page = 1, int $perPage = 20): array
    {
        $offset = ($page - 1) * $perPage;
        $data = $this->documentRepository->getByStudentEnrollment($studentId, $filters, $perPage, $offset);
        $total = $this->documentRepository->countByStudentEnrollment($studentId, $filters);

        return $this->buildPaginationPayload($data, $page, $perPage, $total);
    }

    public function getTeacherClasses(int $teacherId): array
    {
        return array_map(
            static fn ($class): array => method_exists($class, 'toArray') ? $class->toArray() : (array) $class,
            $this->classRepository->getByTeacher($teacherId)
        );
    }

    public function getAllSubjects(): array
    {
        return $this->subjectRepository->getAll();
    }

    public function teacherHasClassAccess(int $teacherId, int $classId): bool
    {
        return $this->classRepository->isTeacherAssignedToClass($teacherId, $classId);
    }

    public function getById(int $documentId): ?array
    {
        return $this->documentRepository->getById($documentId);
    }

    public function create(array $data, array $file): array
    {
        $validation = $this->validateDocumentData($data);
        if (!$validation['success']) {
            return $validation;
        }

        $fileValidation = $this->validateFile($file);
        if (!$fileValidation['success']) {
            return $fileValidation;
        }

        $upload = $this->uploadFile($file, (int) $data['class_id'], (int) $data['subject_id']);
        if (!$upload['success']) {
            return $upload;
        }

        $documentId = $this->documentRepository->create([
            'title' => trim((string) $data['title']),
            'file_path' => $upload['relative_path'],
            'file_type' => $upload['file_type'],
            'uploaded_by_id' => (int) $data['uploaded_by_id'],
            'class_id' => (int) $data['class_id'],
            'subject_id' => (int) $data['subject_id'],
        ]);

        if ($documentId === false) {
            $this->cleanupUploadedFile($upload['absolute_path']);

            return [
                'success' => false,
                'message' => 'Không thể tạo tài liệu. Vui lòng thử lại.',
            ];
        }

        return [
            'success' => true,
            'message' => 'Tài liệu đã được tải lên thành công.',
            'document_id' => $documentId,
        ];
    }

    public function update(int $documentId, array $data): array
    {
        $document = $this->documentRepository->getById($documentId);
        if ($document === null) {
            return [
                'success' => false,
                'message' => 'Tài liệu không tồn tại.',
            ];
        }

        $validation = $this->validateDocumentData($data);
        if (!$validation['success']) {
            return $validation;
        }

        $updated = $this->documentRepository->update($documentId, [
            'title' => trim((string) $data['title']),
            'class_id' => (int) $data['class_id'],
            'subject_id' => (int) $data['subject_id'],
        ]);

        if (!$updated) {
            return [
                'success' => false,
                'message' => 'Không thể cập nhật tài liệu. Vui lòng thử lại.',
            ];
        }

        return [
            'success' => true,
            'message' => 'Tài liệu đã được cập nhật thành công.',
        ];
    }

    public function delete(int $documentId): array
    {
        $document = $this->documentRepository->getById($documentId);
        if ($document === null) {
            return [
                'success' => false,
                'message' => 'Tài liệu không tồn tại.',
            ];
        }

        $deleted = $this->documentRepository->delete($documentId);
        if (!$deleted) {
            return [
                'success' => false,
                'message' => 'Không thể xóa tài liệu. Vui lòng thử lại.',
            ];
        }

        $absolute = $this->resolveDocumentPath((string) ($document['file_path'] ?? ''));
        if ($absolute !== null) {
            $this->cleanupUploadedFile($absolute);
        }

        return [
            'success' => true,
            'message' => 'Tài liệu đã được xóa thành công.',
        ];
    }

    public function canTeacherAccess(int $documentId, int $teacherId): bool
    {
        $document = $this->documentRepository->getById($documentId);
        if ($document === null) {
            return false;
        }

        if ((int) ($document['uploaded_by_id'] ?? 0) === $teacherId) {
            return true;
        }

        return $this->documentRepository->canTeacherAccess($documentId, $teacherId);
    }

    public function canStudentAccess(int $documentId, int $studentId): bool
    {
        return $this->documentRepository->canStudentAccess($documentId, $studentId);
    }

    public function getDownloadInfo(int $documentId): ?array
    {
        $document = $this->documentRepository->getById($documentId);
        if ($document === null) {
            return null;
        }

        $relative = (string) ($document['file_path'] ?? '');
        $absolute = $this->resolveDocumentPath($relative);
        if ($absolute === null) {
            return null;
        }

        return [
            'file_path' => $absolute,
            'relative_path' => $relative,
            'file_name' => basename($relative),
            'file_type' => $document['file_type'] ?? '',
            'title' => $document['title'] ?? '',
        ];
    }

    public function getAllowedFileTypes(): array
    {
        return array_keys(self::ALLOWED_FILE_TYPES);
    }

    public function getMaxFileSizeMB(): int
    {
        return (int) round(self::MAX_FILE_SIZE / (1024 * 1024));
    }

    private function buildPaginationPayload(array $data, int $page, int $perPage, int $total): array
    {
        $totalPages = $perPage > 0 ? (int) ceil($total / $perPage) : 1;

        return [
            'data' => $data,
            'pagination' => [
                'current_page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'total_pages' => $totalPages,
            ],
        ];
    }

    private function validateDocumentData(array $data): array
    {
        $errors = [];

        $title = trim((string) ($data['title'] ?? ''));
        if ($title === '') {
            $errors[] = 'Tiêu đề tài liệu không được để trống.';
        } elseif (mb_strlen($title) > 255) {
            $errors[] = 'Tiêu đề tài liệu không được vượt quá 255 ký tự.';
        }

        $classId = isset($data['class_id']) ? (int) $data['class_id'] : 0;
        if ($classId <= 0) {
            $errors[] = 'Vui lòng chọn lớp học.';
        } elseif ($this->classRepository->getById($classId) === null) {
            $errors[] = 'Lớp học không tồn tại.';
        }

        $subjectId = isset($data['subject_id']) ? (int) $data['subject_id'] : 0;
        if ($subjectId <= 0) {
            $errors[] = 'Vui lòng chọn môn học.';
        } elseif ($this->subjectRepository->getById($subjectId) === null) {
            $errors[] = 'Môn học không tồn tại.';
        }

        if ($errors !== []) {
            return [
                'success' => false,
                'message' => 'Dữ liệu không hợp lệ.',
                'errors' => $errors,
            ];
        }

        return ['success' => true];
    }

    private function validateFile(array $file): array
    {
        if (!isset($file['tmp_name']) || (string) $file['tmp_name'] === '') {
            return [
                'success' => false,
                'message' => 'Vui lòng chọn file để tải lên.',
            ];
        }

        if ((int) ($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            return [
                'success' => false,
                'message' => 'Có lỗi xảy ra khi tải file lên. Vui lòng thử lại.',
            ];
        }

        $size = (int) ($file['size'] ?? 0);
        if ($size > self::MAX_FILE_SIZE) {
            return [
                'success' => false,
                'message' => 'File không được vượt quá ' . $this->getMaxFileSizeMB() . 'MB.',
            ];
        }

        $extension = strtolower((string) pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
        if ($extension === '' || !array_key_exists($extension, self::ALLOWED_FILE_TYPES)) {
            return [
                'success' => false,
                'message' => 'Định dạng file không được hỗ trợ. Các định dạng được phép: ' . implode(', ', array_keys(self::ALLOWED_FILE_TYPES)),
            ];
        }

        return ['success' => true];
    }

    private function uploadFile(array $file, int $classId, int $subjectId): array
    {
        $extension = strtolower((string) pathinfo((string) $file['name'], PATHINFO_EXTENSION));
        $fileName = 'doc_' . time() . '_' . uniqid('', true) . '.' . $extension;

        $relativeDir = 'uploads/documents/class_' . $classId . '/subject_' . $subjectId;
        $absoluteDir = $this->publicPath . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativeDir);

        if (!is_dir($absoluteDir) && !mkdir($absoluteDir, 0755, true) && !is_dir($absoluteDir)) {
            return [
                'success' => false,
                'message' => 'Không thể tạo thư mục lưu trữ file.',
            ];
        }

        $absolutePath = $absoluteDir . DIRECTORY_SEPARATOR . $fileName;
        $relativePath = $relativeDir . '/' . $fileName;

        if (!move_uploaded_file((string) $file['tmp_name'], $absolutePath)) {
            return [
                'success' => false,
                'message' => 'Không thể lưu file. Vui lòng thử lại.',
            ];
        }

        return [
            'success' => true,
            'relative_path' => $relativePath,
            'absolute_path' => $absolutePath,
            'file_type' => $extension,
        ];
    }

    private function resolveDocumentPath(string $relativePath): ?string
    {
        $normalized = ltrim(str_replace(['\\', '//'], '/', $relativePath), '/');
        if ($normalized === '') {
            return null;
        }

        $primary = $this->publicPath . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $normalized);
        if (is_file($primary)) {
            return $primary;
        }

        if (str_starts_with($normalized, 'dashboard/')) {
            $trimmed = substr($normalized, strlen('dashboard/'));
            if ($trimmed !== '') {
                $fallback = $this->publicPath . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $trimmed);
                if (is_file($fallback)) {
                    return $fallback;
                }
            }
        }

        return null;
    }

    private function cleanupUploadedFile(string $absolutePath): void
    {
        if (is_file($absolutePath)) {
            @unlink($absolutePath);
        }
    }
}
