<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Models\Classroom;
use App\Models\Schedule;
use App\Models\Subject;
use App\Models\User;
use App\Repositories\Interfaces\ScheduleRepositoryInterface;
use DateTimeImmutable;

class ScheduleService
{
    private ScheduleRepositoryInterface $repository;

    /** @var array<string, string> */
    private array $dayOptions = [
        'Monday' => 'Thứ 2',
        'Tuesday' => 'Thứ 3',
        'Wednesday' => 'Thứ 4',
        'Thursday' => 'Thứ 5',
        'Friday' => 'Thứ 6',
        'Saturday' => 'Thứ 7',
        'Sunday' => 'Chủ nhật',
    ];

    public function __construct(ScheduleRepositoryInterface $repository)
    {
        $this->repository = $repository;
    }

    /**
     * @return array<string, string>
     */
    public function getDayOptions(): array
    {
        return $this->dayOptions;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getClassOptions(): array
    {
        $classes = $this->repository->fetchClassOptions();

        return array_map(static function (Classroom $classroom): array {
            $grade = $classroom->gradeLevel() ?? '';
            $name = $classroom->name() ?? '';

            return [
                'id' => $classroom->id() ?? 0,
                'name' => $name,
                'grade' => $grade,
                'label' => sprintf('%s · Khối %s', $name, $grade),
            ];
        }, $classes);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getSubjectOptions(?int $classId = null): array
    {
        $subjects = $this->repository->fetchSubjectOptions();
        $classGrade = null;

        if ($classId !== null) {
            $class = $this->repository->findClass($classId);
            $classGrade = $class?->gradeLevel();
        }

        $options = [];
        foreach ($subjects as $subject) {
            $subjectGrade = $subject->gradeLevel();
            if ($classGrade !== null && $subjectGrade !== $classGrade) {
                continue;
            }

            $name = $subject->name() ?? '';
            $gradeLabel = $subjectGrade ?? '';

            $options[] = [
                'id' => $subject->id() ?? 0,
                'name' => $name,
                'grade' => $subjectGrade,
                'label' => sprintf('%s · Khối %s', $name, $gradeLabel),
            ];
        }

        return $options;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getTeacherOptions(?int $classId = null, ?int $subjectId = null): array
    {
        $teachers = [];
        if ($classId !== null && $subjectId !== null) {
            $teachers = $this->repository->fetchTeacherOptionsFor($classId, $subjectId);
        }

        if ($teachers === []) {
            $teachers = $this->repository->fetchTeacherOptions();
        }

        return array_map(static function (User $teacher): array {
            return [
                'id' => $teacher->id() ?? 0,
                'name' => $teacher->fullName() ?? '',
            ];
        }, $teachers);
    }

    /**
     * @param array<string, mixed> $query
     * @return array{class: ?int, day: ?string, search: ?string}
     */
    public function prepareFilters(array $query): array
    {
        $classId = $this->sanitizeId($query['class'] ?? null);
        $day = $this->sanitizeDay($query['day'] ?? null);
        $search = trim((string) ($query['search'] ?? ''));

        return [
            'class' => $classId,
            'day' => $day,
            'search' => $search !== '' ? $search : null,
        ];
    }

    /**
     * @param array{class: ?int, day: ?string, search: ?string} $filters
     * @return array<int, array<string, mixed>>
     */
    public function listSchedules(array $filters): array
    {
        $schedules = $this->repository->listSchedules(
            $filters['class'] ?? null,
            $filters['day'] ?? null,
            $filters['search'] ?? null
        );

        return array_map(function (Schedule $schedule): array {
            $start = $this->formatTime((string) ($schedule->startTime() ?? ''));
            $end = $this->formatTime((string) ($schedule->endTime() ?? ''));

            $day = (string) ($schedule->dayOfWeek() ?? '');

            return [
                'id' => $schedule->id() ?? 0,
                'class_id' => $schedule->classId() ?? 0,
                'class_name' => $schedule->className() ?? '',
                'class_grade' => $schedule->classGrade() ?? '',
                'subject_id' => $schedule->subjectId() ?? 0,
                'subject_name' => $schedule->subjectName() ?? '',
                'teacher_id' => $schedule->teacherId() ?? 0,
                'teacher_name' => $schedule->teacherName() ?? '',
                'day' => $day,
                'day_label' => $this->dayOptions[$day] ?? $day,
                'time_range' => $start . ' - ' . $end,
                'start_time' => $start,
                'end_time' => $end,
            ];
        }, $schedules);
    }

    public function getSchedule(int $id): ?array
    {
        $schedule = $this->repository->find($id);
        if ($schedule === null) {
            return null;
        }

        return [
            'id' => $schedule->id() ?? 0,
            'class_id' => $schedule->classId() ?? 0,
            'subject_id' => $schedule->subjectId() ?? 0,
            'teacher_id' => $schedule->teacherId() ?? 0,
            'day' => (string) ($schedule->dayOfWeek() ?? ''),
            'start_time' => $this->formatTime((string) ($schedule->startTime() ?? '')),
            'end_time' => $this->formatTime((string) ($schedule->endTime() ?? '')),
            'class_name' => $schedule->className() ?? '',
            'subject_name' => $schedule->subjectName() ?? '',
            'teacher_name' => $schedule->teacherName() ?? '',
        ];
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function createSchedule(array $input): array
    {
        $payload = $this->sanitizeInput($input);
        $validation = $this->validate($payload);

        if (!$validation['valid']) {
            return ['success' => false, 'errors' => $validation['errors'], 'data' => $payload];
        }

        $id = $this->repository->create($this->extractScheduleData($payload));

        return ['success' => true, 'id' => $id];
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function updateSchedule(int $id, array $input): array
    {
        $payload = $this->sanitizeInput($input);
        $payload['id'] = $id;

        $validation = $this->validate($payload);
        if (!$validation['valid']) {
            return ['success' => false, 'errors' => $validation['errors'], 'data' => $payload];
        }

        $result = $this->repository->update($id, $this->extractScheduleData($payload));

        return ['success' => $result, 'id' => $id];
    }

    public function deleteSchedule(int $id): array
    {
        $deleted = $this->repository->delete($id);

        return ['success' => $deleted];
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    private function sanitizeInput(array $input): array
    {
        $startRaw = trim((string) ($input['start_time'] ?? ''));
        $endRaw = trim((string) ($input['end_time'] ?? ''));

        return [
            'class_id' => $this->sanitizeId($input['class_id'] ?? null),
            'subject_id' => $this->sanitizeId($input['subject_id'] ?? null),
            'teacher_id' => $this->sanitizeId($input['teacher_id'] ?? null),
            'day_of_week' => $this->sanitizeDay($input['day_of_week'] ?? null),
            'start_time' => $this->sanitizeTime($startRaw),
            'end_time' => $this->sanitizeTime($endRaw),
            'start_time_raw' => $startRaw,
            'end_time_raw' => $endRaw,
        ];
    }

    /**
     * @param array<string, mixed> $payload
     * @return array{valid: bool, errors: array<string, string>}
     */
    private function validate(array $payload): array
    {
        $errors = [];

        if ($payload['class_id'] === null) {
            $errors['class_id'] = 'Vui lòng chọn lớp học.';
        } elseif (!$this->repository->classExists($payload['class_id'])) {
            $errors['class_id'] = 'Lớp học không tồn tại.';
        }

        if ($payload['subject_id'] === null) {
            $errors['subject_id'] = 'Vui lòng chọn môn học.';
        } elseif (!$this->repository->subjectExists($payload['subject_id'])) {
            $errors['subject_id'] = 'Môn học không tồn tại.';
        }

        if ($payload['teacher_id'] === null) {
            $errors['teacher_id'] = 'Vui lòng chọn giáo viên.';
        } elseif (!$this->repository->teacherExists($payload['teacher_id'])) {
            $errors['teacher_id'] = 'Giáo viên không hợp lệ.';
        }

        if ($payload['day_of_week'] === null) {
            $errors['day_of_week'] = 'Vui lòng chọn thứ học.';
        }

        if ($payload['start_time'] === null) {
            $errors['start_time'] = $payload['start_time_raw'] !== ''
                ? 'Định dạng giờ bắt đầu không hợp lệ.'
                : 'Vui lòng chọn giờ bắt đầu.';
        }

        if ($payload['end_time'] === null) {
            $errors['end_time'] = $payload['end_time_raw'] !== ''
                ? 'Định dạng giờ kết thúc không hợp lệ.'
                : 'Vui lòng chọn giờ kết thúc.';
        }

        if ($payload['start_time'] !== null && $payload['end_time'] !== null) {
            $start = $this->createTime($payload['start_time']);
            $end = $this->createTime($payload['end_time']);

            if ($start === null || $end === null) {
                $errors['start_time'] = 'Định dạng thời gian không hợp lệ.';
            } elseif ($start >= $end) {
                $errors['end_time'] = 'Giờ kết thúc phải lớn hơn giờ bắt đầu.';
            }
        }

        if ($errors === [] && $payload['class_id'] !== null && $payload['subject_id'] !== null) {
            if (!$this->repository->subjectMatchesClassGrade($payload['subject_id'], $payload['class_id'])) {
                $errors['subject_id'] = 'Môn học không thuộc khối lớp của lớp đã chọn.';
            }
        }

        if ($errors === [] && $payload['class_id'] !== null && $payload['teacher_id'] !== null && $payload['subject_id'] !== null) {
            if (!$this->repository->assignmentExists($payload['teacher_id'], $payload['class_id'], $payload['subject_id'])) {
                $errors['teacher_id'] = 'Giáo viên chưa được phân công dạy môn này cho lớp đã chọn.';
            }
        }

        if ($errors === [] && $payload['class_id'] !== null && $payload['day_of_week'] !== null && $payload['start_time'] !== null && $payload['end_time'] !== null) {
            $excludeId = isset($payload['id']) && is_int($payload['id']) ? $payload['id'] : null;
            if ($this->repository->hasClassConflict($payload['class_id'], $payload['day_of_week'], $payload['start_time'], $payload['end_time'], $excludeId)) {
                $errors['start_time'] = 'Lịch học trùng với thời gian khác của lớp này.';
            }
            if ($payload['teacher_id'] !== null && $this->repository->hasTeacherConflict($payload['teacher_id'], $payload['day_of_week'], $payload['start_time'], $payload['end_time'], $excludeId)) {
                $errors['teacher_id'] = 'Giáo viên đã có lịch dạy khác trong khoảng thời gian này.';
            }
        }

        return [
            'valid' => $errors === [],
            'errors' => $errors,
        ];
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    private function extractScheduleData(array $payload): array
    {
        return [
            'class_id' => $payload['class_id'],
            'subject_id' => $payload['subject_id'],
            'teacher_id' => $payload['teacher_id'],
            'day_of_week' => $payload['day_of_week'],
            'start_time' => $payload['start_time'],
            'end_time' => $payload['end_time'],
        ];
    }

    private function sanitizeId(mixed $value): ?int
    {
        if ($value === null || $value === '' || !is_numeric($value)) {
            return null;
        }

        $intValue = (int) $value;

        return $intValue > 0 ? $intValue : null;
    }

    private function sanitizeDay(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $value = strtolower(trim((string) $value));
        foreach (array_keys($this->dayOptions) as $day) {
            if (strtolower($day) === $value) {
                return $day;
            }
        }

        return null;
    }

    private function sanitizeTime(string $value): ?string
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }

        $date = DateTimeImmutable::createFromFormat('H:i', $value);
        if ($date === false) {
            return null;
        }

        return $date->format('H:i:s');
    }

    private function createTime(?string $value): ?DateTimeImmutable
    {
        if ($value === null) {
            return null;
        }

        $time = DateTimeImmutable::createFromFormat('H:i:s', $value);

        return $time ?: null;
    }

    private function formatTime(string $value): string
    {
        $date = DateTimeImmutable::createFromFormat('H:i:s', $value);
        if ($date !== false) {
            return $date->format('H:i');
        }

        $fallback = DateTimeImmutable::createFromFormat('H:i', $value);
        if ($fallback !== false) {
            return $fallback->format('H:i');
        }

        return $value;
    }
}
