<?php

declare(strict_types=1);

namespace App\Services\Teacher;

use App\Repositories\ClassRepository;
use App\Repositories\Interfaces\TeacherAttendanceRepositoryInterface;
use App\Repositories\Interfaces\TeacherCommentRepositoryInterface;
use App\Repositories\Interfaces\TeacherGradeRepositoryInterface;
use RuntimeException;

class TeacherStudentDetailService
{
    private TeacherGradeRepositoryInterface $gradeRepository;
    private TeacherAttendanceRepositoryInterface $attendanceRepository;
    private ClassRepository $classRepository;
    private TeacherCommentRepositoryInterface $commentRepository;

    public function __construct(
        TeacherGradeRepositoryInterface $gradeRepository,
        TeacherAttendanceRepositoryInterface $attendanceRepository,
        ClassRepository $classRepository,
        TeacherCommentRepositoryInterface $commentRepository
    ) {
        $this->gradeRepository = $gradeRepository;
        $this->attendanceRepository = $attendanceRepository;
        $this->classRepository = $classRepository;
        $this->commentRepository = $commentRepository;
    }

    public function getStudentGrades(int $teacherId, int $classId, int $studentId): array
    {
        $this->assertAccess($teacherId, $classId, $studentId);

        $columns = $this->gradeRepository->listGradeColumns($teacherId, $classId);
        $grades = [];
        $totalScore = 0.0;
        $totalWeight = 0.0;

        foreach ($columns as $column) {
            $grade = $this->gradeRepository->getGradeForStudent((int) $column['column_id'], $studentId);
            $score = $grade && isset($grade['score']) ? (float) $grade['score'] : null;
            $weight = (float) $column['weight'];

            if ($score !== null) {
                $totalScore += $score * $weight;
                $totalWeight += $weight;
            }

            $grades[] = [
                'column_id' => (int) $column['column_id'],
                'column_name' => $column['column_name'],
                'subject_name' => $column['subject_name'] ?? '',
                'weight' => $weight,
                'score' => $score,
            ];
        }

        $average = $totalWeight > 0 ? round($totalScore / $totalWeight, 2) : null;
        $gradedColumns = count(array_filter($grades, static fn (array $item) => $item['score'] !== null));

        return [
            'grades' => $grades,
            'average' => $average,
            'total_columns' => count($columns),
            'graded_columns' => $gradedColumns,
        ];
    }

    public function getStudentAttendance(int $teacherId, int $classId, int $studentId): array
    {
        $this->assertAccess($teacherId, $classId, $studentId);

        $records = $this->attendanceRepository->getStudentAttendanceHistory($studentId, $classId);

        $totals = [
            'present' => 0,
            'absent' => 0,
            'late' => 0,
            'excused' => 0,
        ];

        foreach ($records as $record) {
            $status = $record['status'] ?? 'absent';
            if (isset($totals[$status])) {
                $totals[$status]++;
            }
        }

        $totalSessions = count($records);
        $attendanceRate = $totalSessions > 0 && $totals['present'] > 0
            ? round(($totals['present'] / $totalSessions) * 100, 1)
            : 0.0;

        return [
            'records' => $records,
            'statistics' => [
                'total_sessions' => $totalSessions,
                'present' => $totals['present'],
                'absent' => $totals['absent'],
                'late' => $totals['late'],
                'excused' => $totals['excused'],
                'attendance_rate' => $attendanceRate,
            ],
        ];
    }

    public function getStudentOverview(int $teacherId, int $classId, int $studentId): array
    {
        $this->assertAccess($teacherId, $classId, $studentId);

        $grades = $this->getStudentGrades($teacherId, $classId, $studentId);
        $attendance = $this->getStudentAttendance($teacherId, $classId, $studentId);
        $recentComments = $this->commentRepository->getRecentCommentsForStudent($studentId, 30);

        return [
            'average_grade' => $grades['average'],
            'attendance_rate' => $attendance['statistics']['attendance_rate'] ?? 0.0,
            'recent_comments' => count($recentComments),
        ];
    }

    private function assertAccess(int $teacherId, int $classId, int $studentId): void
    {
        if (!$this->classRepository->isTeacherAssignedToClass($teacherId, $classId)) {
            throw new RuntimeException('Bạn không có quyền truy cập lớp học này.');
        }

        if (!$this->classRepository->isStudentInClass($classId, $studentId)) {
            throw new RuntimeException('Học sinh không thuộc về lớp này.');
        }
    }
}
