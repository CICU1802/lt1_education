<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Models\Classroom;
use App\Models\ClassStudent;
use App\Models\ClassSubject;
use App\Models\User;
use App\Repositories\Interfaces\ClassRepositoryInterface;

class ClassService
{
    private ?array $cachedGradeOptions = null;

    public function __construct(private ClassRepositoryInterface $repository)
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

    public function getTeacherOptions(): array
    {
        /** @var list<User> $rows */
        $rows = $this->repository->fetchTeacherOptions();

        return array_map(static function (User $teacher): array {
            return [
                'id' => (int) ($teacher->id() ?? 0),
                'name' => $teacher->fullName() ?? '',
            ];
        }, $rows);
    }

    public function listClasses(?string $gradeFilter = null, ?string $search = null, int $page = 1, int $perPage = 10): array
    {
        $normalizedGrade = $this->normalizeGradeFilter($gradeFilter);
        $searchTerm = $search ? trim($search) : null;

        $perPage = max(1, min(50, $perPage));
        $page = max(1, $page);
        $offset = ($page - 1) * $perPage;

        $total = $this->repository->countClasses($normalizedGrade, $searchTerm);
        $totalPages = (int) max(1, ceil($total / $perPage));

        if ($page > $totalPages) {
            $page = $totalPages;
            $offset = ($page - 1) * $perPage;
        }

        /** @var list<Classroom> $rows */
        $rows = $this->repository->listClasses($normalizedGrade, $searchTerm, $perPage, $offset);

        $data = array_map(function (Classroom $classroom): array {
            $grade = (string) ($classroom->gradeLevel() ?? '');

            return [
                'id' => (int) ($classroom->id() ?? 0),
                'name' => $classroom->name() ?? '',
                'grade' => $grade,
                'grade_label' => $this->labelForGrade($grade),
                'homeroom_teacher_id' => $classroom->homeroomTeacherId(),
                'homeroom_teacher_name' => $classroom->homeroomTeacherName(),
                'student_count' => $classroom->studentCount(),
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

    public function getClass(int $id): ?array
    {
        $class = $this->repository->find($id);
        if ($class === null) {
            return null;
        }

        $grade = (string) ($class->gradeLevel() ?? '');

        return [
            'id' => (int) ($class->id() ?? 0),
            'name' => $class->name() ?? '',
            'grade' => $grade,
            'grade_label' => $this->labelForGrade($grade),
            'homeroom_teacher_id' => $class->homeroomTeacherId(),
            'homeroom_teacher_name' => $class->homeroomTeacherName(),
        ];
    }

    public function getClassDetails(int $id): ?array
    {
        $class = $this->repository->getClassDetails($id);
        if ($class === null) {
            return null;
        }

        $grade = (string) ($class->gradeLevel() ?? '');
        $subjects = array_map(function (ClassSubject $subjectRow): array {
            return [
                'subject_id' => (int) ($subjectRow->id() ?? 0),
                'subject_name' => $subjectRow->name() ?? '',
                'grade' => $subjectRow->gradeLevel() ?? '',
                'assigned_teacher_id' => $subjectRow->assignedTeacherId(),
                'assigned_teacher_name' => $subjectRow->assignedTeacherName(),
                'available_teachers' => $subjectRow->teacherPool(),
            ];
        }, $class->subjects());

        return [
            'id' => (int) ($class->id() ?? 0),
            'name' => $class->name() ?? '',
            'grade' => $grade,
            'grade_label' => $this->labelForGrade($grade),
            'homeroom_teacher_id' => $class->homeroomTeacherId(),
            'homeroom_teacher_name' => $class->homeroomTeacherName(),
            'homeroom_teacher_email' => $class->homeroomTeacherEmail(),
            'homeroom_teacher_phone' => $class->homeroomTeacherPhone(),
            'student_count' => $class->studentCount(),
            'subjects' => $subjects,
        ];
    }

    public function getClassStudents(int $classId, ?string $search = null, int $page = 1, int $perPage = 12): array
    {
        $searchTerm = $search ? trim($search) : null;
        $perPage = max(1, min(100, $perPage));
        $page = max(1, $page);
        $offset = ($page - 1) * $perPage;

        $total = $this->repository->countClassStudents($classId, $searchTerm);
        $totalPages = (int) max(1, ceil($total / $perPage));

        if ($page > $totalPages) {
            $page = $totalPages;
            $offset = ($page - 1) * $perPage;
        }

        /** @var list<ClassStudent> $rows */
        $rows = $this->repository->listClassStudents($classId, $searchTerm, $perPage, $offset);

        $students = array_map(static function (ClassStudent $student): array {
            return [
                'id' => (int) ($student->id() ?? 0),
                'full_name' => $student->fullName() ?? '',
                'email' => $student->email() ?? '',
                'phone_number' => $student->phoneNumber(),
                'date_of_birth' => $student->dateOfBirth(),
                'address' => $student->address(),
                'joined_at' => $student->joinedAt(),
            ];
        }, $rows);

        return [
            'data' => $students,
            'pagination' => [
                'page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'total_pages' => $totalPages,
            ],
        ];
    }

    public function getAvailableStudents(int $classId, ?string $search = null, int $limit = 100): array
    {
        /** @var list<User> $rows */
        $rows = $this->repository->fetchAvailableStudents($classId, $search ? trim($search) : null, $limit);

        return array_map(static function (User $row): array {
            return [
                'id' => (int) ($row->id() ?? 0),
                'full_name' => $row->fullName() ?? '',
                'email' => $row->email() ?? '',
            ];
        }, $rows);
    }

    public function createClass(array $input): array
    {
        $payload = $this->sanitizeInput($input);
        $validation = $this->validate($payload);

        if (!$validation['valid']) {
            return ['success' => false, 'errors' => $validation['errors'], 'data' => $payload];
        }

        $id = $this->repository->create([
            'class_name' => $payload['name'],
            'grade_level' => $payload['grade'],
            'homeroom_teacher_id' => $payload['homeroom_teacher_id'] ?: null,
        ]);

        return ['success' => true, 'id' => $id];
    }

    public function updateClass(int $id, array $input): array
    {
        $payload = $this->sanitizeInput($input);
        $payload['id'] = $id;

        $validation = $this->validate($payload);
        if (!$validation['valid']) {
            return ['success' => false, 'errors' => $validation['errors'], 'data' => $payload];
        }

        $result = $this->repository->update($id, [
            'class_name' => $payload['name'],
            'grade_level' => $payload['grade'],
            'homeroom_teacher_id' => $payload['homeroom_teacher_id'] ?: null,
        ]);

        return ['success' => (bool) $result, 'id' => $id];
    }

    public function deleteClass(int $id): array
    {
        $deleted = $this->repository->delete($id);

        return ['success' => (bool) $deleted];
    }

    public function enrollStudent(int $classId, int $studentId): array
    {
        $errors = [];

        if ($classId <= 0) {
            $errors[] = 'Lớp học không hợp lệ.';
        }

        if ($studentId <= 0) {
            $errors[] = 'Học sinh không hợp lệ.';
        }

        if ($errors !== []) {
            return ['success' => false, 'errors' => $errors];
        }

        if (!$this->repository->studentExists($studentId)) {
            return ['success' => false, 'errors' => ['Học sinh đã chọn không tồn tại hoặc không phải là học sinh.']];
        }

        $success = $this->repository->enrollStudent($classId, $studentId);
        if (!$success) {
            return ['success' => false, 'errors' => ['Không thể thêm học sinh vào lớp. Hãy đảm bảo học sinh chưa thuộc lớp này.']];
        }

        return ['success' => true];
    }

    public function unenrollStudent(int $classId, int $studentId): array
    {
        if ($classId <= 0 || $studentId <= 0) {
            return ['success' => false, 'errors' => ['Không xác định được lớp hoặc học sinh cần xóa.']];
        }

        $success = $this->repository->unenrollStudent($classId, $studentId);

        return [
            'success' => (bool) $success,
            'errors' => $success ? [] : ['Không thể xóa học sinh khỏi lớp lúc này.'],
        ];
    }

    public function normalizeGradeFilter(?string $grade): ?string
    {
        if ($grade === null) {
            return null;
        }

        $grade = trim($grade);
        if ($grade === '' || $grade === 'all') {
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
        return [
            'name' => trim((string) ($input['name'] ?? '')),
            'grade' => trim((string) ($input['grade'] ?? '')),
            'homeroom_teacher_id' => $this->sanitizeTeacherId($input['homeroom_teacher_id'] ?? null),
        ];
    }

    private function sanitizeTeacherId(mixed $value): ?int
    {
        if ($value === '' || $value === null) {
            return null;
        }

        $intVal = (int) $value;

        return $intVal > 0 ? $intVal : null;
    }

    private function validate(array $payload): array
    {
        $errors = [];

        if ($payload['name'] === '') {
            $errors['name'] = 'Tên lớp học không được để trống.';
        } elseif (mb_strlen($payload['name']) < 2) {
            $errors['name'] = 'Tên lớp học phải có ít nhất 2 ký tự.';
        }

        $gradeOptions = $this->getGradeOptions();
        if ($payload['grade'] === '') {
            $errors['grade'] = 'Vui lòng chọn khối lớp.';
        } elseif (!array_key_exists($payload['grade'], $gradeOptions)) {
            $errors['grade'] = 'Khối lớp không hợp lệ.';
        }

        if ($payload['homeroom_teacher_id']) {
            if (!$this->repository->teacherExists($payload['homeroom_teacher_id'])) {
                $errors['homeroom_teacher_id'] = 'Giáo viên chủ nhiệm không hợp lệ.';
            }
        }

        return [
            'valid' => $errors === [],
            'errors' => $errors,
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
