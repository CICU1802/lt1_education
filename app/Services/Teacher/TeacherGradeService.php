<?php

declare(strict_types=1);

namespace App\Services\Teacher;

use App\Repositories\Interfaces\TeacherGradeRepositoryInterface;
use Exception;

class TeacherGradeService
{
    private TeacherGradeRepositoryInterface $repository;

    public function __construct(TeacherGradeRepositoryInterface $repository)
    {
        $this->repository = $repository;
    }

    public function listGradeColumns(int $teacherId, int $classId): array
    {
        $columns = $this->repository->listGradeColumns($teacherId, $classId);

        return array_map(function (array $column): array {
            $studentCount = (int) ($column['student_count'] ?? 0);
            $gradedCount = (int) ($column['graded_count'] ?? 0);
            $pendingCount = max($studentCount - $gradedCount, 0);
            $averageScore = $column['average_score'] !== null ? round((float) $column['average_score'], 2) : null;
            $progress = $studentCount > 0 ? (int) round($gradedCount * 100 / $studentCount) : 0;

            return [
                'id' => (int) $column['column_id'],
                'name' => $column['column_name'],
                'weight' => (float) $column['weight'],
                'subject_id' => (int) $column['subject_id'],
                'subject_name' => $column['subject_name'] ?? '',
                'student_count' => $studentCount,
                'graded_count' => $gradedCount,
                'pending_count' => $pendingCount,
                'average_score' => $averageScore,
                'progress_percent' => $progress,
            ];
        }, $columns);
    }

    public function createGradeColumn(int $teacherId, array $input): array
    {
        $payload = $this->sanitizeColumnInput($input);
        $validation = $this->validateColumn($payload);

        if (!$validation['valid']) {
            return ['success' => false, 'errors' => $validation['errors'], 'data' => $payload];
        }

        $id = $this->repository->createGradeColumn($teacherId, $payload);
        if ($id <= 0) {
            return ['success' => false, 'errors' => ['Không thể tạo cột điểm. Kiểm tra quyền truy cập hoặc dữ liệu nhập.']];
        }

        return ['success' => true, 'id' => $id];
    }

    public function updateGradeColumn(int $teacherId, int $columnId, array $input): array
    {
        $payload = $this->sanitizeColumnInput($input);
        $validation = $this->validateColumn($payload, false);

        if (!$validation['valid']) {
            return ['success' => false, 'errors' => $validation['errors'], 'data' => $payload];
        }

        $updated = $this->repository->updateGradeColumn($teacherId, $columnId, $payload);
        if (!$updated) {
            return ['success' => false, 'errors' => ['Không thể cập nhật cột điểm. Kiểm tra quyền truy cập hoặc dữ liệu nhập.']];
        }

        return ['success' => true];
    }

    public function deleteGradeColumn(int $teacherId, int $columnId): array
    {
        if (!$this->repository->verifyTeacherOwnsColumn($teacherId, $columnId)) {
            return ['success' => false, 'errors' => ['Bạn không có quyền xóa cột điểm này.']];
        }

        $deleted = $this->repository->deleteGradeColumn($teacherId, $columnId);
        if (!$deleted) {
            return ['success' => false, 'errors' => ['Không thể xóa cột điểm.']];
        }

        return ['success' => true];
    }

    public function getColumnDetails(int $teacherId, int $columnId): ?array
    {
        $column = $this->repository->findGradeColumn($teacherId, $columnId);
        if (!$column) {
            return null;
        }

        $students = $this->repository->listStudentsForClass((int) $column['class_id']);
        $existingGrades = $this->indexGradesByStudent($this->repository->getGradesForColumn($columnId));

        $rows = [];
        foreach ($students as $student) {
            $studentId = (int) $student['student_id'];
            $grade = $existingGrades[$studentId] ?? null;
            $rows[] = [
                'student_id' => $studentId,
                'student_name' => $student['full_name'],
                'email' => $student['email'],
                'grade_id' => $grade['grade_id'] ?? null,
                'score' => $grade['score'] ?? null,
                'grade_date' => $grade['grade_date'] ?? date('Y-m-d'),
            ];
        }

        $stats = $this->calculateStatistics($rows);
        $distribution = $this->calculateDistribution($rows);
        $averageScore = $column['average_score'] !== null ? round((float) $column['average_score'], 2) : ($stats['average'] ?? null);

        return [
            'id' => (int) $column['column_id'],
            'class_id' => (int) $column['class_id'],
            'subject_id' => (int) $column['subject_id'],
            'name' => $column['column_name'],
            'weight' => (float) $column['weight'],
            'subject_name' => $column['subject_name'] ?? '',
            'class_name' => $column['class_name'] ?? '',
            'grade_level' => $column['grade_level'] ?? '',
            'student_count' => count($rows),
            'graded_count' => $stats['graded_count'],
            'pending_count' => $stats['pending_count'],
            'average_score' => $averageScore,
            'stats' => $stats,
            'distribution' => $distribution,
            'rows' => $rows,
        ];
    }

    public function saveGrades(int $teacherId, int $columnId, array $input): array
    {
        if (!$this->repository->verifyTeacherOwnsColumn($teacherId, $columnId)) {
            return ['success' => false, 'errors' => ['Bạn không có quyền lưu điểm cho cột này.']];
        }

        $grades = $this->sanitizeGradeRows($input['grades'] ?? []);
        $validation = $this->validateGrades($grades);
        if (!$validation['valid']) {
            return ['success' => false, 'errors' => $validation['errors']];
        }

        $this->repository->upsertGrades($columnId, $grades);

        return ['success' => true];
    }

    public function saveGradeAjax(int $teacherId, int $columnId, int $studentId, ?float $score, ?int $gradeId): array
    {
        if (!$this->repository->verifyTeacherOwnsColumn($teacherId, $columnId)) {
            return [
                'success' => false,
                'message' => 'Bạn không có quyền lưu điểm cho cột này.',
            ];
        }

        if ($score !== null && ($score < 0 || $score > 10)) {
            return [
                'success' => false,
                'message' => 'Điểm phải từ 0 đến 10.',
            ];
        }

        try {
            if ($score === null) {
                if ($gradeId && $gradeId > 0) {
                    $this->repository->deleteSingleGrade($gradeId);

                    return [
                        'success' => true,
                        'grade_id' => null,
                        'grade_date' => null,
                        'action' => 'deleted',
                    ];
                }

                return [
                    'success' => true,
                    'grade_id' => null,
                    'grade_date' => null,
                    'action' => 'no_action',
                ];
            }

            $gradeDate = date('Y-m-d');

            if ($gradeId && $gradeId > 0) {
                $this->repository->updateSingleGrade($gradeId, $score, $gradeDate);

                return [
                    'success' => true,
                    'grade_id' => $gradeId,
                    'grade_date' => $gradeDate,
                    'action' => 'updated',
                ];
            }

            $newGradeId = $this->repository->createSingleGrade($columnId, $studentId, $score, $gradeDate);

            return [
                'success' => true,
                'grade_id' => $newGradeId,
                'grade_date' => $gradeDate,
                'action' => 'created',
            ];
        } catch (Exception $exception) {
            return [
                'success' => false,
                'message' => 'Lỗi khi lưu điểm: ' . $exception->getMessage(),
            ];
        }
    }

    public function deleteGrade(int $teacherId, int $columnId, int $gradeId): array
    {
        if (!$this->repository->verifyTeacherOwnsColumn($teacherId, $columnId)) {
            return ['success' => false, 'errors' => ['Bạn không có quyền xóa điểm khỏi cột này.']];
        }

        $deleted = $this->repository->deleteGrade($teacherId, $columnId, $gradeId);
        if (!$deleted) {
            return ['success' => false, 'errors' => ['Không thể xóa điểm.']];
        }

        return ['success' => true];
    }

    public function getSubjectOptions(int $teacherId, int $classId): array
    {
        $subjects = $this->repository->relevantSubjectsForClass($teacherId, $classId);

        return array_map(static function (array $subject): array {
            return [
                'id' => (int) $subject['subject_id'],
                'name' => $subject['subject_name'],
            ];
        }, $subjects);
    }

    public function getClassContext(int $teacherId, int $classId): ?array
    {
        $context = $this->repository->getClassContext($teacherId, $classId);
        if (!$context) {
            return null;
        }

        return [
            'id' => (int) $context['class_id'],
            'name' => $context['class_name'],
            'grade_level' => $context['grade_level'],
            'student_count' => (int) ($context['student_count'] ?? 0),
        ];
    }

    private function sanitizeColumnInput(array $input): array
    {
        return [
            'class_id' => (int) ($input['class_id'] ?? 0),
            'subject_id' => (int) ($input['subject_id'] ?? 0),
            'column_name' => trim((string) ($input['column_name'] ?? '')),
            'weight' => isset($input['weight']) ? (float) $input['weight'] : 1.0,
        ];
    }

    private function sanitizeGradeRows(array $rows): array
    {
        $result = [];
        foreach ($rows as $row) {
            $studentId = (int) ($row['student_id'] ?? 0);
            if ($studentId <= 0) {
                continue;
            }

            $scoreRaw = $row['score'] ?? null;
            $score = $scoreRaw === null || $scoreRaw === '' ? null : (float) $scoreRaw;
            $gradeDateRaw = trim((string) ($row['grade_date'] ?? ''));
            $gradeDate = $score === null ? null : ($gradeDateRaw !== '' ? $gradeDateRaw : date('Y-m-d'));

            $result[] = [
                'student_id' => $studentId,
                'score' => $score,
                'grade_date' => $gradeDate,
            ];
        }

        return $result;
    }

    private function validateColumn(array $payload, bool $requireClassSubject = true): array
    {
        $errors = [];

        if ($requireClassSubject) {
            if ($payload['class_id'] <= 0) {
                $errors['class_id'] = 'Hãy chọn lớp học.';
            }
            if ($payload['subject_id'] <= 0) {
                $errors['subject_id'] = 'Hãy chọn môn học.';
            }
        }

        if ($payload['column_name'] === '') {
            $errors['column_name'] = 'Tên cột điểm không được để trống.';
        }

        if ($payload['weight'] <= 0) {
            $errors['weight'] = 'Trọng số phải lớn hơn 0.';
        }

        return ['valid' => empty($errors), 'errors' => $errors];
    }

    private function validateGrades(array $grades): array
    {
        $errors = [];
        foreach ($grades as $index => $grade) {
            if ($grade['score'] !== null && ($grade['score'] < 0 || $grade['score'] > 10)) {
                $errors['grades.' . $index] = 'Điểm phải nằm trong khoảng 0 - 10.';
            }
            if ($grade['score'] !== null) {
                if ($grade['grade_date'] === null) {
                    $errors['grades.' . $index . '.date'] = 'Ngày chấm điểm không được để trống khi đã nhập điểm.';
                } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $grade['grade_date'])) {
                    $errors['grades.' . $index . '.date'] = 'Ngày chấm điểm không hợp lệ.';
                }
            }
        }

        return ['valid' => empty($errors), 'errors' => $errors];
    }

    private function indexGradesByStudent(array $rows): array
    {
        $indexed = [];
        foreach ($rows as $row) {
            $studentId = (int) $row['student_id'];
            $indexed[$studentId] = [
                'grade_id' => (int) $row['grade_id'],
                'score' => $row['score'] !== null ? (float) $row['score'] : null,
                'grade_date' => $row['grade_date'],
            ];
        }

        return $indexed;
    }

    private function calculateStatistics(array $rows): array
    {
        $scores = array_values(array_filter(array_map(static function (array $row) {
            return $row['score'] !== null ? (float) $row['score'] : null;
        }, $rows), static function ($value) {
            return $value !== null;
        }));

        $gradedCount = count($scores);
        $totalStudents = count($rows);
        $pendingCount = max($totalStudents - $gradedCount, 0);

        if ($gradedCount === 0) {
            return [
                'graded_count' => 0,
                'total_students' => $totalStudents,
                'pending_count' => $pendingCount,
                'average' => null,
                'highest' => null,
                'lowest' => null,
            ];
        }

        $average = round(array_sum($scores) / $gradedCount, 2);
        $highest = max($scores);
        $lowest = min($scores);

        return [
            'graded_count' => $gradedCount,
            'total_students' => $totalStudents,
            'pending_count' => $pendingCount,
            'average' => $average,
            'highest' => $highest,
            'lowest' => $lowest,
        ];
    }

    private function calculateDistribution(array $rows): array
    {
        $bands = [
            ['label' => '0 - <5', 'min' => 0.0, 'max' => 5.0],
            ['label' => '5 - <7', 'min' => 5.0, 'max' => 7.0],
            ['label' => '7 - <8.5', 'min' => 7.0, 'max' => 8.5],
            ['label' => '≥ 8.5', 'min' => 8.5, 'max' => 10.0],
        ];

        $scores = array_values(array_filter(array_map(static function (array $row) {
            return $row['score'] !== null ? (float) $row['score'] : null;
        }, $rows), static function ($value) {
            return $value !== null;
        }));

        $total = count($scores);
        if ($total === 0) {
            return array_map(static function (array $band): array {
                return array_merge($band, [
                    'count' => 0,
                    'percentage' => 0,
                ]);
            }, $bands);
        }

        $distribution = [];
        foreach ($bands as $band) {
            $count = 0;
            foreach ($scores as $score) {
                if ($band['label'] === '≥ 8.5') {
                    if ($score >= $band['min']) {
                        $count++;
                    }
                    continue;
                }

                if ($score >= $band['min'] && $score < $band['max']) {
                    $count++;
                }
            }

            $distribution[] = array_merge($band, [
                'count' => $count,
                'percentage' => $total > 0 ? (int) round($count * 100 / $total) : 0,
            ]);
        }

        return $distribution;
    }
}
