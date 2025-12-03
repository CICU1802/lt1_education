<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Models\Classroom;
use App\Models\Subject;
use App\Models\User;
use App\Models\Reports\ClassAcademicPerformance;
use App\Models\Reports\ClassAttendanceStatistic;
use App\Models\Reports\GradeDistributionBucket;
use App\Models\Reports\OverallStatistic;
use App\Models\Reports\StudentPerformance;
use App\Models\Reports\TeacherQualityStatistic;
use App\Repositories\Interfaces\ReportRepositoryInterface;

class ReportService
{
    private ReportRepositoryInterface $repository;

    public function __construct(ReportRepositoryInterface $repository)
    {
        $this->repository = $repository;
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function getAcademicPerformanceReport(array $filters = []): array
    {
        $classId = array_key_exists('class_id', $filters) ? $this->toNullableInt($filters['class_id']) : null;
        $subjectId = array_key_exists('subject_id', $filters) ? $this->toNullableInt($filters['subject_id']) : null;

    $records = $this->repository->getAcademicPerformanceByClass($classId, $subjectId);
    $data = array_map([$this, 'formatAcademicPerformanceRow'], $records);
    $classCount = count($records);

        $summary = [
            'total_classes' => $classCount,
            'total_students' => $this->sumColumn($data, 'total_students'),
            'average_grade' => $classCount > 0 ? round($this->sumColumn($data, 'average_grade') / $classCount, 2) : 0,
            'excellent_count' => $this->sumColumn($data, 'excellent_count'),
            'good_count' => $this->sumColumn($data, 'good_count'),
            'average_count' => $this->sumColumn($data, 'average_count'),
            'below_average_count' => $this->sumColumn($data, 'below_average_count'),
        ];

        return [
            'data' => $data,
            'summary' => $summary,
        ];
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function getAttendanceReport(array $filters = []): array
    {
        $classId = array_key_exists('class_id', $filters) ? $this->toNullableInt($filters['class_id']) : null;
        $startDate = array_key_exists('start_date', $filters) ? $this->toNullableString($filters['start_date']) : null;
        $endDate = array_key_exists('end_date', $filters) ? $this->toNullableString($filters['end_date']) : null;

    $records = $this->repository->getAttendanceStatistics($classId, $startDate, $endDate);
    $data = array_map([$this, 'formatAttendanceStatisticRow'], $records);
    $classCount = count($records);

        $summary = [
            'total_classes' => $classCount,
            'total_students' => $this->sumColumn($data, 'total_students'),
            'total_sessions' => $this->sumColumn($data, 'total_sessions'),
            'present_count' => $this->sumColumn($data, 'present_count'),
            'absent_count' => $this->sumColumn($data, 'absent_count'),
            'late_count' => $this->sumColumn($data, 'late_count'),
            'excused_count' => $this->sumColumn($data, 'excused_count'),
            'average_attendance_rate' => $classCount > 0 ? round($this->sumColumn($data, 'attendance_rate') / $classCount, 2) : 0,
        ];

        return [
            'data' => $data,
            'summary' => $summary,
            'date_range' => [
                'start' => $startDate ?? 'Tất cả',
                'end' => $endDate ?? 'Tất cả',
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getTeachingQualityReport(?int $teacherId = null): array
    {
    $records = $this->repository->getTeachingQualityReport($teacherId);
    $data = array_map([$this, 'formatTeacherQualityRow'], $records);
    $teacherCount = count($records);

        $summary = [
            'total_teachers' => $teacherCount,
            'total_classes' => $this->sumColumn($data, 'total_classes'),
            'total_students' => $this->sumColumn($data, 'total_students'),
            'average_grade' => $teacherCount > 0 ? round($this->sumColumn($data, 'average_student_grade') / $teacherCount, 2) : 0,
            'average_attendance_rate' => $teacherCount > 0 ? round($this->sumColumn($data, 'class_attendance_rate') / $teacherCount, 2) : 0,
        ];

        return [
            'data' => $data,
            'summary' => $summary,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getStudentPerformanceByClass(int $classId): array
    {
        $records = $this->repository->getStudentPerformanceByClass($classId);

        return array_map([$this, 'formatStudentPerformanceRow'], $records);
    }

    /**
     * @return array<string, mixed>
     */
    public function getOverallStatistics(): array
    {
        $statistic = $this->repository->getOverallStatistics();

        return $this->formatOverallStatistic($statistic);
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<int, array<string, mixed>>
     */
    public function getGradeDistribution(array $filters = []): array
    {
        $classId = array_key_exists('class_id', $filters) ? $this->toNullableInt($filters['class_id']) : null;
        $subjectId = array_key_exists('subject_id', $filters) ? $this->toNullableInt($filters['subject_id']) : null;

        $records = $this->repository->getGradeDistribution($classId, $subjectId);

        return array_map([$this, 'formatGradeDistributionRow'], $records);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getAllClasses(): array
    {
        $records = $this->repository->getAllClasses();

        return array_map([$this, 'formatClassOption'], $records);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getAllSubjects(): array
    {
        $records = $this->repository->getAllSubjects();

        return array_map([$this, 'formatSubjectOption'], $records);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getAllTeachers(): array
    {
        $records = $this->repository->getAllTeachers();

        return array_map([$this, 'formatTeacherOption'], $records);
    }

    /**
     * @param array<int, array<string, mixed>> $data
     */
    public function exportToCSV(string $reportType, array $data, string $filename): void
    {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        $output = fopen('php://output', 'w');
        if ($output === false) {
            return;
        }

        fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));

        switch ($reportType) {
            case 'academic':
                fputcsv($output, ['Lớp', 'Môn học', 'Tổng HS', 'ĐTB', 'Điểm thấp nhất', 'Điểm cao nhất', 'Xuất sắc', 'Giỏi', 'Khá', 'Trung bình', 'Yếu']);
                foreach ($data as $row) {
                    fputcsv($output, [
                        $row['class_name'] ?? '',
                        $row['subject_name'] ?? '',
                        $row['total_students'] ?? 0,
                        $row['average_grade'] ?? 0,
                        $row['min_grade'] ?? 0,
                        $row['max_grade'] ?? 0,
                        $row['excellent_count'] ?? 0,
                        $row['good_count'] ?? 0,
                        $row['average_count'] ?? 0,
                        $row['below_average_count'] ?? 0,
                    ]);
                }
                break;
            case 'attendance':
                fputcsv($output, ['Lớp', 'Tổng HS', 'Tổng buổi', 'Có mặt', 'Vắng', 'Trễ', 'Có phép', 'Tỷ lệ']);
                foreach ($data as $row) {
                    fputcsv($output, [
                        $row['class_name'] ?? '',
                        $row['total_students'] ?? 0,
                        $row['total_sessions'] ?? 0,
                        $row['present_count'] ?? 0,
                        $row['absent_count'] ?? 0,
                        $row['late_count'] ?? 0,
                        $row['excused_count'] ?? 0,
                        ($row['attendance_rate'] ?? 0) . '%',
                    ]);
                }
                break;
            case 'teaching':
                fputcsv($output, ['Giáo viên', 'Số lớp', 'Số môn', 'Tổng HS', 'ĐTB HS', 'Tỷ lệ chuyên cần']);
                foreach ($data as $row) {
                    fputcsv($output, [
                        $row['teacher_name'] ?? '',
                        $row['total_classes'] ?? 0,
                        $row['total_subjects'] ?? 0,
                        $row['total_students'] ?? 0,
                        $row['average_student_grade'] ?? 0,
                        ($row['class_attendance_rate'] ?? 0) . '%',
                    ]);
                }
                break;
        }

        fclose($output);
        exit;
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     */
    private function sumColumn(array $rows, string $column): float
    {
        $total = 0.0;
        foreach ($rows as $row) {
            $value = $row[$column] ?? 0;
            if (is_numeric($value)) {
                $total += (float) $value;
            }
        }

        return $total;
    }

    /**
     * @return array<string, mixed>
     */
    private function formatAcademicPerformanceRow(ClassAcademicPerformance $record): array
    {
        return [
            'class_id' => $record->classId(),
            'class_name' => $record->className(),
            'subject_id' => $record->subjectId(),
            'subject_name' => $record->subjectName(),
            'total_students' => $record->totalStudents(),
            'average_grade' => $record->averageGrade(),
            'min_grade' => $record->minGrade(),
            'max_grade' => $record->maxGrade(),
            'excellent_count' => $record->excellentCount(),
            'good_count' => $record->goodCount(),
            'average_count' => $record->averageCount(),
            'below_average_count' => $record->belowAverageCount(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatAttendanceStatisticRow(ClassAttendanceStatistic $record): array
    {
        return [
            'class_id' => $record->classId(),
            'class_name' => $record->className(),
            'total_students' => $record->totalStudents(),
            'total_sessions' => $record->totalSessions(),
            'present_count' => $record->presentCount(),
            'absent_count' => $record->absentCount(),
            'late_count' => $record->lateCount(),
            'excused_count' => $record->excusedCount(),
            'attendance_rate' => $record->attendanceRate(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatTeacherQualityRow(TeacherQualityStatistic $record): array
    {
        return [
            'teacher_id' => $record->teacherId(),
            'teacher_name' => $record->teacherName(),
            'total_classes' => $record->totalClasses(),
            'total_subjects' => $record->totalSubjects(),
            'total_students' => $record->totalStudents(),
            'average_student_grade' => $record->averageStudentGrade(),
            'class_attendance_rate' => $record->classAttendanceRate(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatStudentPerformanceRow(StudentPerformance $record): array
    {
        return [
            'user_id' => $record->userId(),
            'full_name' => $record->fullName(),
            'email' => $record->email(),
            'total_grades' => $record->totalGrades(),
            'average_grade' => $record->averageGrade(),
            'present_count' => $record->presentCount(),
            'absent_count' => $record->absentCount(),
            'late_count' => $record->lateCount(),
            'total_sessions' => $record->totalSessions(),
            'attendance_rate' => $record->attendanceRate(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatGradeDistributionRow(GradeDistributionBucket $bucket): array
    {
        return [
            'grade_range' => $bucket->label(),
            'count' => $bucket->count(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatOverallStatistic(OverallStatistic $statistic): array
    {
        return [
            'total_students' => $statistic->totalStudents(),
            'total_teachers' => $statistic->totalTeachers(),
            'total_classes' => $statistic->totalClasses(),
            'total_subjects' => $statistic->totalSubjects(),
            'total_documents' => $statistic->totalDocuments(),
            'overall_average_grade' => $statistic->overallAverageGrade(),
            'total_present' => $statistic->totalPresentAttendances(),
            'total_attendance_records' => $statistic->totalAttendanceRecords(),
            'overall_attendance_rate' => $statistic->overallAttendanceRate(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatClassOption(Classroom $classroom): array
    {
        return [
            'class_id' => $classroom->id(),
            'class_name' => $classroom->name(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatSubjectOption(Subject $subject): array
    {
        return [
            'subject_id' => $subject->id(),
            'subject_name' => $subject->name(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatTeacherOption(User $user): array
    {
        return [
            'user_id' => $user->id(),
            'full_name' => $user->fullName(),
        ];
    }

    private function toNullableInt(mixed $value): ?int
    {
        if ($value === null || $value === '' || !is_numeric($value)) {
            return null;
        }

        $intValue = (int) $value;

        return $intValue === 0 && (string) $value !== '0' ? null : $intValue;
    }

    private function toNullableString(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (string) $value;
    }
}
