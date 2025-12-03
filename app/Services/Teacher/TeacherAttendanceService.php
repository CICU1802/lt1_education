<?php

declare(strict_types=1);

namespace App\Services\Teacher;

use App\Repositories\Interfaces\TeacherAttendanceRepositoryInterface;
use DateInterval;
use DatePeriod;
use DateTimeImmutable;
use RuntimeException;

class TeacherAttendanceService
{
    private TeacherAttendanceRepositoryInterface $repository;

    public const STATUSES = ['Present', 'Absent', 'Late'];
    public const DEFAULT_RANGE_DAYS = 14;

    public function __construct(TeacherAttendanceRepositoryInterface $repository)
    {
        $this->repository = $repository;
    }

    public function getOverview(int $teacherId, int $classId): array
    {
        $context = $this->repository->getClassContext($teacherId, $classId);
        if ($context === null) {
            return [
                'context' => null,
                'subjects' => [],
            ];
        }

        $subjects = $this->repository->listSubjectsForClass($teacherId, $classId);

        return [
            'context' => $context,
            'subjects' => $subjects,
        ];
    }

    public function getDailySheet(int $teacherId, int $classId, int $subjectId, string $date): array
    {
        $this->assertAssignment($teacherId, $classId, $subjectId);

        $rows = $this->repository->listAttendanceRows($teacherId, $classId, $subjectId, $date);
        $summary = $this->repository->getSummaryForDate($classId, $subjectId, $date);

        if ($rows === []) {
            return [
                'date' => $date,
                'records' => [],
                'summary' => $summary,
            ];
        }

        $records = array_map(function (array $row): array {
            $status = $row['status'] ?? 'Present';
            if (!in_array($status, self::STATUSES, true)) {
                $status = 'Present';
            }

            return [
                'student_id' => (int) $row['student_id'],
                'full_name' => $row['full_name'],
                'email' => $row['email'],
                'status' => $status,
            ];
        }, $rows);

        return [
            'date' => $date,
            'records' => $records,
            'summary' => $summary,
        ];
    }

    public function saveDailySheet(int $teacherId, int $classId, int $subjectId, string $date, array $payload): array
    {
        $this->assertAssignment($teacherId, $classId, $subjectId);

        $normalized = $this->normalizePayload($payload);
        $this->repository->saveAttendanceBatch($classId, $subjectId, $date, $normalized);

        return $this->getDailySheet($teacherId, $classId, $subjectId, $date);
    }

    public function getReport(int $teacherId, int $classId, int $subjectId, array $filters): array
    {
        $this->assertAssignment($teacherId, $classId, $subjectId);

        [$startDate, $endDate] = $this->resolveDateRange($filters['start_date'] ?? null, $filters['end_date'] ?? null);

        $summaryRows = $this->repository->summarizeRange($classId, $subjectId, $startDate, $endDate);
        $summary = $this->normalizeSummary($summaryRows);

        $dailyRows = $this->repository->getDailyCounts($classId, $subjectId, $startDate, $endDate);
        $timeline = $this->normalizeTimeline($dailyRows, $startDate, $endDate);

        $studentRows = $this->repository->getStudentTotals($classId, $subjectId, $startDate, $endDate);
        $students = array_map(static function (array $row): array {
            return [
                'student_id' => (int) $row['student_id'],
                'full_name' => $row['full_name'],
                'email' => $row['email'],
                'present_count' => (int) ($row['present_count'] ?? 0),
                'absent_count' => (int) ($row['absent_count'] ?? 0),
                'late_count' => (int) ($row['late_count'] ?? 0),
                'session_count' => (int) ($row['session_count'] ?? 0),
            ];
        }, $studentRows);

        $totalSessions = array_reduce($timeline, static function (int $carry, array $day): int {
            return $carry + (int) $day['sessions'];
        }, 0);

        return [
            'range' => [
                'start' => $startDate,
                'end' => $endDate,
            ],
            'summary' => $summary,
            'timeline' => $timeline,
            'students' => $students,
            'total_sessions' => $totalSessions,
        ];
    }

    public function generateCsvPayload(int $teacherId, int $classId, int $subjectId, array $filters): array
    {
        $this->assertAssignment($teacherId, $classId, $subjectId);

        [$startDate, $endDate] = $this->resolveDateRange($filters['start_date'] ?? null, $filters['end_date'] ?? null);

        $rows = $this->repository->getDetailedRows($classId, $subjectId, $startDate, $endDate);
        $normalizedRows = array_map(static function (array $row): array {
            return [
                'attendance_date' => $row['attendance_date'],
                'full_name' => $row['full_name'],
                'email' => $row['email'],
                'status' => $row['status'],
            ];
        }, $rows);

        return [
            'filename' => sprintf('bao-cao-chuyen-can-%s-den-%s.csv', $startDate, $endDate),
            'headers' => ['Ngày', 'Học sinh', 'Email', 'Trạng thái'],
            'rows' => $normalizedRows,
            'range' => [
                'start' => $startDate,
                'end' => $endDate,
            ],
        ];
    }

    private function assertAssignment(int $teacherId, int $classId, int $subjectId): void
    {
        $subjectAllowed = $this->repository->verifyAssignment($teacherId, $classId, $subjectId);
        if (!$subjectAllowed) {
            throw new RuntimeException('Unauthorized subject assignment.');
        }
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<int, array{student_id: int, status: string}>
     */
    private function normalizePayload(array $payload): array
    {
        $records = $payload['records'] ?? [];
        if (!is_array($records)) {
            return [];
        }

        $normalized = [];
        foreach ($records as $record) {
            if (!is_array($record) || !isset($record['student_id'])) {
                continue;
            }

            $status = $record['status'] ?? 'Present';
            if (!in_array($status, self::STATUSES, true)) {
                $status = 'Present';
            }

            $normalized[] = [
                'student_id' => (int) $record['student_id'],
                'status' => $status,
            ];
        }

        return $normalized;
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function resolveDateRange(?string $start, ?string $end): array
    {
        $today = new DateTimeImmutable('today');
        $defaultEnd = $today;
        $defaultStart = $today->sub(new DateInterval(sprintf('P%dD', self::DEFAULT_RANGE_DAYS - 1)));

        $startDate = $this->parseDate($start) ?? $defaultStart;
        $endDate = $this->parseDate($end) ?? $defaultEnd;

        if ($startDate > $endDate) {
            [$startDate, $endDate] = [$endDate, $startDate];
        }

        return [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')];
    }

    private function parseDate(?string $value): ?DateTimeImmutable
    {
        if ($value === null || $value === '') {
            return null;
        }

        $date = DateTimeImmutable::createFromFormat('Y-m-d', $value);

        return $date ?: null;
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     */
    private function normalizeSummary(array $rows): array
    {
        $summary = [
            'Present' => 0,
            'Absent' => 0,
            'Late' => 0,
        ];

        foreach ($rows as $row) {
            $status = $row['status'] ?? null;
            if ($status !== null && isset($summary[$status])) {
                $summary[$status] = (int) $row['total'];
            }
        }

        $summary['Total'] = array_sum($summary);

        return $summary;
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     */
    private function normalizeTimeline(array $rows, string $startDate, string $endDate): array
    {
        $start = new DateTimeImmutable($startDate);
        $end = new DateTimeImmutable($endDate);

        $indexed = [];
        foreach ($rows as $row) {
            $date = $row['attendance_date'];
            $indexed[$date] = [
                'date' => $date,
                'present' => (int) ($row['present_count'] ?? 0),
                'absent' => (int) ($row['absent_count'] ?? 0),
                'late' => (int) ($row['late_count'] ?? 0),
            ];
            $indexed[$date]['sessions'] = $indexed[$date]['present'] + $indexed[$date]['absent'] + $indexed[$date]['late'];
        }

        $period = new DatePeriod($start, new DateInterval('P1D'), $end->add(new DateInterval('P1D')));

        $timeline = [];
        foreach ($period as $date) {
            $key = $date->format('Y-m-d');
            if (isset($indexed[$key])) {
                $timeline[] = $indexed[$key];
                continue;
            }

            $timeline[] = [
                'date' => $key,
                'present' => 0,
                'absent' => 0,
                'late' => 0,
                'sessions' => 0,
            ];
        }

        return $timeline;
    }
}
