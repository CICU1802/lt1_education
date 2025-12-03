<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/Repositories/Interfaces/TeacherDashboardRepositoryInterface.php';
require_once __DIR__ . '/../app/Services/Teacher/TeacherDashboardService.php';
require_once __DIR__ . '/../app/Repositories/Teacher/TeacherDashboardRepository.php';
use App\Services\Teacher\TeacherDashboardService;
use App\Repositories\Teacher\TeacherDashboardRepository as BaseTeacherDashboardRepository;

class FakeTeacherDashboardRepository extends BaseTeacherDashboardRepository
{
    public int $classCount = 0;
    public int $subjectCount = 0;
    public int $studentCount = 0;
    public array $schedules = [];
    public array $announcements = [];
    public array $assignedClasses = [];
    public array $classAttendance = [];
    public array $classOverview = [];
    public array $classSubjects = [];
    public array $classSchedule = [];
    public array $classStudents = [];
    public array $classDocuments = [];
    public array $flaggedStudents = [];

    public function __construct()
    {
    }

    public function countAssignedClasses(int $teacherId): int
    {
        return $this->classCount;
    }

    public function countAssignedSubjects(int $teacherId): int
    {
        return $this->subjectCount;
    }

    public function countStudentsForTeacher(int $teacherId): int
    {
        return $this->studentCount;
    }

    public function getSchedulesForTeacher(int $teacherId): array
    {
        return $this->schedules;
    }

    public function getTeacherAnnouncements(int $limit = 3): array
    {
        return array_slice($this->announcements, 0, $limit);
    }

    public function getAssignedClasses(int $teacherId): array
    {
        return $this->assignedClasses;
    }

    public function getAttendanceSummaryForClasses(int $teacherId, array $classIds, string $startDate, string $endDate): array
    {
        $results = [];
        foreach ($classIds as $classId) {
            $results[$classId] = $this->classAttendance[$classId] ?? [
                'total_sessions' => 0,
                'present_count' => 0,
                'absent_count' => 0,
                'late_count' => 0,
            ];
        }

        return $results;
    }

    public function getClassOverview(int $teacherId, int $classId): ?array
    {
        return $this->classOverview[$classId] ?? null;
    }

    public function getClassSubjects(int $teacherId, int $classId): array
    {
        return $this->classSubjects[$classId] ?? [];
    }

    public function getClassSchedule(int $teacherId, int $classId): array
    {
        return $this->classSchedule[$classId] ?? [];
    }

    public function getClassStudents(int $classId): array
    {
        return $this->classStudents[$classId] ?? [];
    }

    public function getClassDocuments(int $teacherId, int $classId, int $limit = 5): array
    {
        return array_slice($this->classDocuments[$classId] ?? [], 0, $limit);
    }

    public function getAttendanceSummaryForClass(int $teacherId, int $classId, string $startDate, string $endDate): array
    {
        return $this->classAttendance[$classId] ?? [
            'total_sessions' => 0,
            'present_count' => 0,
            'absent_count' => 0,
            'late_count' => 0,
        ];
    }

    public function getFlaggedStudentsForClass(int $teacherId, int $classId, string $startDate, string $endDate, int $limit = 5): array
    {
        return array_slice($this->flaggedStudents[$classId] ?? [], 0, $limit);
    }
}

class TeacherDashboardServiceTest
{
    /**
     * @return array<int, array{name: string, passed: bool, message?: string}>
     */
    public function run(): array
    {
        return [
            $this->buildsDashboardSnapshot(),
            $this->returnsClassOverviewWithAttendanceInsights(),
        ];
    }

    /**
     * @return array{name: string, passed: bool, message?: string}
     */
    private function buildsDashboardSnapshot(): array
    {
        $repository = new FakeTeacherDashboardRepository();
        $repository->classCount = 3;
        $repository->subjectCount = 5;
        $repository->studentCount = 120;
        $repository->schedules = [
            [
                'class_id' => 1,
                'class_name' => '10A1',
                'subject_name' => 'Toán',
                'day_of_week' => 'Monday',
                'start_time' => '07:30:00',
                'end_time' => '09:00:00',
            ],
        ];
        $repository->announcements = [
            [
                'announcement_id' => 1,
                'title' => 'Họp giáo viên',
                'content' => 'Chiều thứ 6',
                'created_at' => '2025-10-09 10:00:00',
                'target_role' => 'TEACHER',
            ],
        ];
        $repository->assignedClasses = [
            [
                'class_id' => 1,
                'class_name' => '10A1',
                'grade_level' => '10',
                'student_count' => 40,
                'subject_count' => 3,
                'subject_names' => 'Toán, Lý, Hóa',
            ],
        ];
        $repository->classAttendance = [
            1 => [
                'total_sessions' => 10,
                'present_count' => 35,
                'absent_count' => 3,
                'late_count' => 2,
            ],
        ];

        $service = new TeacherDashboardService($repository);
        $snapshot = $service->getDashboardData(99);

        $passed = $snapshot['highlights'][0]['value'] === '3'
            && $snapshot['highlights'][2]['value'] === '120'
            && count($snapshot['classSummaries']) === 1
            && $snapshot['classSummaries'][0]['attendance']['sessions'] === 10
            && $snapshot['announcements'][0]['title'] === 'Họp giáo viên';

        return [
            'name' => 'TeacherDashboardService::getDashboardData builds highlight and class summary data',
            'passed' => $passed,
            'message' => $passed ? null : 'Expected dashboard snapshot to reflect repository-provided counts and attendance.',
        ];
    }

    /**
     * @return array{name: string, passed: bool, message?: string}
     */
    private function returnsClassOverviewWithAttendanceInsights(): array
    {
        $repository = new FakeTeacherDashboardRepository();
        $repository->classOverview = [
            7 => [
                'class_id' => 7,
                'class_name' => '11B2',
                'grade_level' => '11',
                'student_count' => 32,
                'homeroom_teacher_name' => 'Cô Hoa',
            ],
        ];
        $repository->classSubjects = [
            7 => [
                ['subject_id' => 3, 'subject_name' => 'Văn'],
            ],
        ];
        $repository->classSchedule = [
            7 => [
                ['day_of_week' => 'Tuesday', 'start_time' => '09:15:00', 'end_time' => '10:45:00', 'subject_name' => 'Văn'],
            ],
        ];
        $repository->classStudents = [
            7 => [
                ['user_id' => 201, 'full_name' => 'HS A', 'email' => 'a@example.com'],
            ],
        ];
        $repository->classDocuments = [
            7 => [
                ['document_id' => 1, 'title' => 'Tài liệu 1', 'file_path' => '/docs/1.pdf', 'file_type' => 'pdf', 'uploaded_at' => '2025-10-01', 'subject_name' => 'Văn'],
            ],
        ];
        $repository->classAttendance = [
            7 => [
                'total_sessions' => 8,
                'present_count' => 7,
                'absent_count' => 1,
                'late_count' => 0,
            ],
        ];
        $repository->flaggedStudents = [
            7 => [
                [
                    'student_id' => 201,
                    'full_name' => 'HS A',
                    'email' => 'a@example.com',
                    'present_count' => 7,
                    'absent_count' => 1,
                    'late_count' => 0,
                    'session_count' => 8,
                ],
            ],
        ];

        $service = new TeacherDashboardService($repository);
        $overview = $service->getClassOverview(55, 7);

        $passed = $overview !== null
            && $overview['class']['name'] === '11B2'
            && $overview['attendance']['sessions'] === 8
            && $overview['attendance']['flagged_students'][0]['status'] === 'warning';

        return [
            'name' => 'TeacherDashboardService::getClassOverview returns documents, students and attendance flags',
            'passed' => $passed,
            'message' => $passed ? null : 'Expected class overview to include attendance statistics and flagged status.',
        ];
    }
}
