<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/Repositories/Interfaces/TeacherAttendanceRepositoryInterface.php';
require_once __DIR__ . '/../app/Services/Teacher/TeacherAttendanceService.php';
require_once __DIR__ . '/../app/Repositories/Teacher/TeacherAttendanceRepository.php';

use App\Services\Teacher\TeacherAttendanceService;
use App\Repositories\Teacher\TeacherAttendanceRepository as BaseTeacherAttendanceRepository;

class FakeTeacherAttendanceRepository extends BaseTeacherAttendanceRepository
{
    public bool $assignmentAllowed = true;
    public array $attendanceRows = [];
    public array $summaryForDate = [];
    public array $savedBatch = [];
    public array $rangeSummary = [];
    public array $dailyCounts = [];
    public array $studentTotals = [];
    public array $detailedRows = [];

    public function __construct()
    {
    }

    public function getClassContext(int $teacherId, int $classId): ?array
    {
        return [
            'class_id' => $classId,
            'class_name' => 'Lớp 10A1',
            'grade_level' => '10',
            'student_count' => 2,
        ];
    }

    public function listSubjectsForClass(int $teacherId, int $classId): array
    {
        return [
            ['subject_id' => 5, 'subject_name' => 'Toán'],
        ];
    }

    public function verifyAssignment(int $teacherId, int $classId, int $subjectId): bool
    {
        return $this->assignmentAllowed;
    }

    public function listAttendanceRows(int $teacherId, int $classId, int $subjectId, string $date): array
    {
        return $this->attendanceRows;
    }

    public function saveAttendanceBatch(int $classId, int $subjectId, string $date, array $records): void
    {
        $this->savedBatch = $records;
        $this->attendanceRows = array_map(static function (array $record): array {
            return [
                'student_id' => $record['student_id'],
                'full_name' => 'Học sinh ' . $record['student_id'],
                'email' => 'student' . $record['student_id'] . '@example.com',
                'status' => $record['status'],
            ];
        }, $records);
    }

    public function getSummaryForDate(int $classId, int $subjectId, string $date): array
    {
        if ($this->summaryForDate !== []) {
            return $this->summaryForDate;
        }

        return [
            'Present' => 0,
            'Absent' => 0,
            'Late' => 0,
        ];
    }

    public function summarizeRange(int $classId, int $subjectId, string $startDate, string $endDate): array
    {
        return $this->rangeSummary;
    }

    public function getDailyCounts(int $classId, int $subjectId, string $startDate, string $endDate): array
    {
        return $this->dailyCounts;
    }

    public function getStudentTotals(int $classId, int $subjectId, string $startDate, string $endDate): array
    {
        return $this->studentTotals;
    }

    public function getDetailedRows(int $classId, int $subjectId, string $startDate, string $endDate): array
    {
        return $this->detailedRows;
    }
}

class TeacherAttendanceServiceTest
{
    /**
     * @return array<int, array{name: string, passed: bool, message?: string}>
     */
    public function run(): array
    {
        return [
            $this->returnsOverviewWithContext(),
            $this->normalizesStatusWhenSavingDailySheet(),
            $this->buildsCsvPayloadFromRepositoryRows(),
        ];
    }

    /**
     * @return array{name: string, passed: bool, message?: string}
     */
    private function returnsOverviewWithContext(): array
    {
        $repository = new FakeTeacherAttendanceRepository();
        $service = new TeacherAttendanceService($repository);

        $overview = $service->getOverview(10, 25);

        $passed = $overview['context'] !== null
            && $overview['context']['class_name'] === 'Lớp 10A1'
            && $overview['subjects'][0]['subject_name'] === 'Toán';

        return [
            'name' => 'TeacherAttendanceService::getOverview returns context and subjects',
            'passed' => $passed,
            'message' => $passed ? null : 'Expected overview to include class context and subject list.',
        ];
    }

    /**
     * @return array{name: string, passed: bool, message?: string}
     */
    private function normalizesStatusWhenSavingDailySheet(): array
    {
        $repository = new FakeTeacherAttendanceRepository();
        $service = new TeacherAttendanceService($repository);

        $repository->summaryForDate = [
            'Present' => 1,
            'Absent' => 1,
            'Late' => 0,
        ];

        $payload = [
            'records' => [
                ['student_id' => 1, 'status' => 'Present'],
                ['student_id' => 2, 'status' => 'Invalid'],
            ],
        ];

        $sheet = $service->saveDailySheet(10, 5, 7, '2025-10-09', $payload);

        $savedStatuses = array_column($repository->savedBatch, 'status');
        $returnedStatuses = array_column($sheet['records'], 'status');

        $passed = $savedStatuses === ['Present', 'Present']
            && $returnedStatuses === ['Present', 'Present'];

        return [
            'name' => 'TeacherAttendanceService::saveDailySheet normalizes invalid statuses to Present',
            'passed' => $passed,
            'message' => $passed ? null : 'Expected invalid status to be normalized before persistence and in response.',
        ];
    }

    /**
     * @return array{name: string, passed: bool, message?: string}
     */
    private function buildsCsvPayloadFromRepositoryRows(): array
    {
        $repository = new FakeTeacherAttendanceRepository();
        $repository->detailedRows = [
            ['attendance_date' => '2025-10-01', 'full_name' => 'HS 1', 'email' => 'hs1@example.com', 'status' => 'Present'],
            ['attendance_date' => '2025-10-02', 'full_name' => 'HS 2', 'email' => 'hs2@example.com', 'status' => 'Absent'],
        ];

        $service = new TeacherAttendanceService($repository);
        $csv = $service->generateCsvPayload(10, 5, 7, [
            'start_date' => '2025-10-01',
            'end_date' => '2025-10-02',
        ]);

        $passed = $csv['filename'] === 'bao-cao-chuyen-can-2025-10-01-den-2025-10-02.csv'
            && count($csv['rows']) === 2
            && $csv['rows'][1]['status'] === 'Absent';

        return [
            'name' => 'TeacherAttendanceService::generateCsvPayload builds rows from repository data',
            'passed' => $passed,
            'message' => $passed ? null : 'Expected CSV payload to reflect repository detailed rows.',
        ];
    }
}
