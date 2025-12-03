<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Models\Subject;
use App\Models\User;
use App\Repositories\Interfaces\SubjectRepositoryInterface;

class SubjectService
{
    private ?array $cachedGradeOptions = null;

    public function __construct(private SubjectRepositoryInterface $repository)
    {
    }

    public function getGradeOptions(): array
    {
        if ($this->cachedGradeOptions !== null) {
            return $this->cachedGradeOptions;
        }

        $options = [
            '6' => 'Khối 6',
            '7' => 'Khối 7',
            '8' => 'Khối 8',
            '9' => 'Khối 9',
            '10' => 'Khối 10',
            '11' => 'Khối 11',
            '12' => 'Khối 12',
        ];

        $existing = $this->repository->fetchGradeLevels();
        foreach ($existing as $grade) {
            if (!isset($options[$grade])) {
                $options[$grade] = 'Khối ' . $grade;
            }
        }

        ksort($options, SORT_NATURAL);
        $this->cachedGradeOptions = $options;

        return $options;
    }

    public function listSubjects(?string $gradeFilter = null, ?string $search = null, int $page = 1, int $perPage = 10): array
    {
        $normalizedGrade = $this->normalizeGradeFilter($gradeFilter);
        $searchTerm = $search ? trim($search) : null;

        $perPage = max(1, min(50, $perPage));
        $page = max(1, $page);
        $offset = ($page - 1) * $perPage;

        $total = $this->repository->countSubjects($normalizedGrade, $searchTerm);
        $totalPages = (int) max(1, ceil($total / $perPage));

        if ($page > $totalPages) {
            $page = $totalPages;
            $offset = ($page - 1) * $perPage;
        }

        /** @var list<Subject> $rows */
        $rows = $this->repository->listSubjects($normalizedGrade, $searchTerm, $perPage, $offset);

        $data = array_map(function (Subject $subject): array {
            $grade = (string) ($subject->gradeLevel() ?? '');

            return [
                'id' => (int) ($subject->id() ?? 0),
                'name' => $subject->name() ?? '',
                'grade' => $grade,
                'grade_label' => $this->labelForGrade($grade),
                'teacher_count' => $subject->teacherCount(),
                'teacher_names' => $subject->teacherNames(),
                'teacher_ids' => $subject->teacherIds(),
            ];
        }, $rows);

        return [
            'data' => $data,
            'pagination' => [
                'page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'total_pages' => $totalPages,
            ],
        ];
    }

    public function getSubject(int $id): ?array
    {
        $subject = $this->repository->find($id);
        if ($subject === null) {
            return null;
        }

        $grade = (string) ($subject->gradeLevel() ?? '');
        $teacherIds = $this->repository->getAssignedTeacherIds($id);

        return [
            'id' => (int) ($subject->id() ?? 0),
            'name' => $subject->name() ?? '',
            'grade' => $grade,
            'grade_label' => $this->labelForGrade($grade),
            'teacher_ids' => $teacherIds,
        ];
    }

    public function createSubject(array $input): array
    {
        $payload = $this->sanitizeInput($input);
        $validation = $this->validate($payload);

        if (!$validation['valid']) {
            return ['success' => false, 'errors' => $validation['errors'], 'data' => $validation['payload']];
        }

        $clean = $validation['payload'];
        $id = $this->repository->create([
            'subject_name' => $clean['name'],
            'grade_level' => $clean['grade'],
        ]);

        try {
            $this->repository->syncSubjectTeachers($id, $clean['teacher_ids']);
        } catch (\Throwable $exception) {
            return [
                'success' => false,
                'errors' => ['teacher_ids' => 'Không thể cập nhật phân công giáo viên.'],
                'data' => array_merge($clean, ['id' => $id]),
            ];
        }

        return ['success' => true, 'id' => $id];
    }

    public function updateSubject(int $id, array $input): array
    {
        $payload = $this->sanitizeInput($input);
        $payload['id'] = $id;
        $validation = $this->validate($payload);

        if (!$validation['valid']) {
            return ['success' => false, 'errors' => $validation['errors'], 'data' => $validation['payload']];
        }

        $clean = $validation['payload'];
        $result = $this->repository->update($id, [
            'subject_name' => $clean['name'],
            'grade_level' => $clean['grade'],
        ]);

        if ($result) {
            try {
                $this->repository->syncSubjectTeachers($id, $clean['teacher_ids']);
            } catch (\Throwable $exception) {
                return [
                    'success' => false,
                    'errors' => ['teacher_ids' => 'Không thể cập nhật phân công giáo viên.'],
                    'data' => $clean,
                ];
            }
        }

        return ['success' => (bool) $result, 'id' => $id];
    }

    public function deleteSubject(int $id): array
    {
        $deleted = $this->repository->delete($id);

        return ['success' => (bool) $deleted];
    }

    public function getTeacherOptions(): array
    {
        /** @var list<User> $teachers */
        $teachers = $this->repository->fetchTeacherOptions();

        return array_map(static function (User $teacher): array {
            return [
                'id' => (int) ($teacher->id() ?? 0),
                'full_name' => $teacher->fullName() ?? '',
                'email' => $teacher->email() ?? '',
            ];
        }, $teachers);
    }

    public function normalizeGradeFilter(?string $grade): ?string
    {
        $grade = $grade !== null ? trim($grade) : null;
        if ($grade === null || $grade === '' || $grade === 'all') {
            return null;
        }

        $options = $this->getGradeOptions();

        return array_key_exists($grade, $options) ? $grade : null;
    }

    public function isValidGrade(?string $grade): bool
    {
        if ($grade === null) {
            return false;
        }

        $grade = trim($grade);
        if ($grade === '' || $grade === 'all') {
            return false;
        }

        return array_key_exists($grade, $this->getGradeOptions());
    }

    private function sanitizeInput(array $input): array
    {
        $teacherIds = [];
        if (isset($input['teacher_ids'])) {
            $rawTeacherIds = is_array($input['teacher_ids']) ? $input['teacher_ids'] : [$input['teacher_ids']];
            $teacherIds = array_values(array_unique(array_filter(array_map('intval', $rawTeacherIds), static fn (int $id) => $id > 0)));
        }

        return [
            'name' => trim((string) ($input['name'] ?? '')),
            'grade' => trim((string) ($input['grade'] ?? '')),
            'teacher_ids' => $teacherIds,
        ];
    }

    private function validate(array $payload): array
    {
        $errors = [];

        if ($payload['name'] === '') {
            $errors['name'] = 'Tên môn học không được để trống.';
        } elseif (mb_strlen($payload['name']) < 3) {
            $errors['name'] = 'Tên môn học phải có ít nhất 3 ký tự.';
        }

        $gradeOptions = $this->getGradeOptions();
        if ($payload['grade'] === '') {
            $errors['grade'] = 'Vui lòng chọn khối lớp.';
        } elseif (!array_key_exists($payload['grade'], $gradeOptions)) {
            $errors['grade'] = 'Khối lớp không hợp lệ.';
        }

        $validTeacherIds = $this->repository->filterValidTeacherIds($payload['teacher_ids']);
        if (count($validTeacherIds) !== count($payload['teacher_ids'])) {
            $errors['teacher_ids'] = 'Một hoặc nhiều giáo viên không hợp lệ.';
        }

        if (!isset($errors['name'])) {
            $excludeId = $payload['id'] ?? null;
            $existing = $this->repository->findByName($payload['name'], $excludeId);
            if ($existing !== null) {
                $errors['name'] = 'Môn học này đã tồn tại.';
            }
        }

        return [
            'valid' => $errors === [],
            'errors' => $errors,
            'payload' => array_merge($payload, [
                'teacher_ids' => $validTeacherIds,
            ]),
        ];
    }

    private function labelForGrade(string $grade): string
    {
        if ($grade === '') {
            return '';
        }

        $options = $this->getGradeOptions();

        return $options[$grade] ?? ('Khối ' . $grade);
    }
}
