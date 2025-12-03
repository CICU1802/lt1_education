<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Comment;
use App\Repositories\ClassRepository;
use App\Repositories\CommentRepository;
use App\Repositories\SubjectRepository;
use DateTime;
use Exception;

class CommentService
{
    private CommentRepository $commentRepository;
    private ClassRepository $classRepository;
    private SubjectRepository $subjectRepository;

    public function __construct(
        CommentRepository $commentRepository,
        ClassRepository $classRepository,
        SubjectRepository $subjectRepository
    ) {
        $this->commentRepository = $commentRepository;
        $this->classRepository = $classRepository;
        $this->subjectRepository = $subjectRepository;
    }

    public function getTeacherCommentsPaginated(int $teacherId, array $filters, int $page = 1, int $perPage = 20): array
    {
        $filters['teacher_id'] = $teacherId;
        return $this->paginate($filters, $page, $perPage);
    }

    public function getStudentCommentsPaginated(int $studentId, array $filters, int $page = 1, int $perPage = 20): array
    {
        $filters['student_id'] = $studentId;
        return $this->paginate($filters, $page, $perPage);
    }

    public function getRecentForStudent(int $studentId, int $limit = 5): array
    {
        return array_map(static fn (Comment $comment): array => $comment->toArray(), $this->commentRepository->getRecentForStudent($studentId, $limit));
    }

    public function getRecentCommentsForStudent(int $studentId, int $days = 30): array
    {
        return array_map(static fn (Comment $comment): array => $comment->toArray(), $this->commentRepository->getRecentCommentsForStudent($studentId, $days));
    }

    public function getById(int $commentId): ?array
    {
        $comment = $this->commentRepository->getById($commentId);
        return $comment?->toArray();
    }

    public function getCommentTypes(): array
    {
        return $this->commentRepository->getCommentTypes();
    }

    public function create(array $data): array
    {
        $errors = $this->validateComment($data);
        if ($errors !== []) {
            return [
                'success' => false,
                'errors' => $errors,
            ];
        }

        try {
            $commentId = $this->commentRepository->create($data);
            return [
                'success' => true,
                'comment_id' => $commentId,
                'errors' => [],
            ];
        } catch (Exception $exception) {
            return [
                'success' => false,
                'errors' => ['Có lỗi xảy ra khi tạo nhận xét: ' . $exception->getMessage()],
            ];
        }
    }

    public function update(int $commentId, array $data): array
    {
        $errors = $this->validateComment($data, $commentId);
        if ($errors !== []) {
            return [
                'success' => false,
                'errors' => $errors,
            ];
        }

        try {
            $updated = $this->commentRepository->update($commentId, $data);
            return [
                'success' => $updated,
                'errors' => $updated ? [] : ['Không thể cập nhật nhận xét.'],
            ];
        } catch (Exception $exception) {
            return [
                'success' => false,
                'errors' => ['Có lỗi xảy ra khi cập nhật nhận xét: ' . $exception->getMessage()],
            ];
        }
    }

    public function delete(int $commentId, int $teacherId): array
    {
        $comment = $this->commentRepository->getById($commentId);
        if ($comment === null) {
            return [
                'success' => false,
                'errors' => ['Nhận xét không tồn tại.'],
            ];
        }

        if ((int) $comment->get('teacher_id') !== $teacherId) {
            return [
                'success' => false,
                'errors' => ['Bạn không có quyền xóa nhận xét này.'],
            ];
        }

        try {
            $deleted = $this->commentRepository->delete($commentId);
            return [
                'success' => $deleted,
                'errors' => $deleted ? [] : ['Không thể xóa nhận xét.'],
            ];
        } catch (Exception $exception) {
            return [
                'success' => false,
                'errors' => ['Có lỗi xảy ra khi xóa nhận xét: ' . $exception->getMessage()],
            ];
        }
    }

    public function canTeacherManageComment(int $commentId, int $teacherId): bool
    {
        return $this->commentRepository->teacherOwnsComment($commentId, $teacherId);
    }

    public function canStudentViewComment(int $commentId, int $studentId): bool
    {
        return $this->commentRepository->studentOwnsComment($commentId, $studentId);
    }

    private function paginate(array $filters, int $page, int $perPage): array
    {
        $page = max($page, 1);
        $perPage = max($perPage, 1);
        $offset = ($page - 1) * $perPage;

        $data = $this->commentRepository->getAll($filters, $perPage, $offset);
        $total = $this->commentRepository->count($filters);

        $items = array_map(static fn (Comment $comment): array => $comment->toArray(), $data);
        $totalPages = max((int) ceil($total / $perPage), 1);

        return [
            'data' => $items,
            'pagination' => [
                'currentPage' => $page,
                'perPage' => $perPage,
                'total' => $total,
                'totalPages' => $totalPages,
                'hasMore' => $page < $totalPages,
                'current_page' => $page,
                'per_page' => $perPage,
                'total_pages' => $totalPages,
                'has_more' => $page < $totalPages,
            ],
        ];
    }

    private function validateComment(array $data, ?int $commentId = null): array
    {
        $errors = [];

        $studentId = isset($data['student_id']) ? (int) $data['student_id'] : 0;
        $teacherId = isset($data['teacher_id']) ? (int) $data['teacher_id'] : 0;
        $classId = isset($data['class_id']) ? (int) $data['class_id'] : 0;
        $subjectId = isset($data['subject_id']) ? (int) $data['subject_id'] : 0;
        $commentType = (string) ($data['comment_type'] ?? '');
        $commentText = (string) ($data['comment_text'] ?? '');
        $commentDate = (string) ($data['comment_date'] ?? '');

        if ($studentId <= 0) {
            $errors[] = 'Vui lòng chọn học sinh.';
        }

        if ($teacherId <= 0) {
            $errors[] = 'Thiếu thông tin giáo viên.';
        }

        if ($classId <= 0) {
            $errors[] = 'Vui lòng chọn lớp học.';
        } elseif ($this->classRepository->getById($classId) === null) {
            $errors[] = 'Lớp học không tồn tại.';
        }

        if ($studentId > 0 && $classId > 0 && !$this->classRepository->isStudentInClass($classId, $studentId)) {
            $errors[] = 'Học sinh không thuộc lớp đã chọn.';
        }

        if ($teacherId > 0 && $classId > 0 && !$this->classRepository->isTeacherAssignedToClass($teacherId, $classId)) {
            $errors[] = 'Bạn không được phân công lớp học này.';
        }

        if ($subjectId > 0 && $this->subjectRepository->getById($subjectId) === null) {
            $errors[] = 'Môn học không tồn tại.';
        }

        $validTypes = array_keys($this->getCommentTypes());
        if ($commentType === '' || !in_array($commentType, $validTypes, true)) {
            $errors[] = 'Loại nhận xét không hợp lệ.';
        }

        if ($commentText === '') {
            $errors[] = 'Vui lòng nhập nội dung nhận xét.';
        } elseif (mb_strlen($commentText) < 10) {
            $errors[] = 'Nội dung nhận xét phải có ít nhất 10 ký tự.';
        } elseif (mb_strlen($commentText) > 5000) {
            $errors[] = 'Nội dung nhận xét không được vượt quá 5000 ký tự.';
        }

        if ($commentDate === '') {
            $errors[] = 'Vui lòng chọn ngày nhận xét.';
        } else {
            $date = DateTime::createFromFormat('Y-m-d', $commentDate);
            if ($date === false || $date->format('Y-m-d') !== $commentDate) {
                $errors[] = 'Ngày nhận xét không hợp lệ.';
            }
        }

        return $errors;
    }
}
