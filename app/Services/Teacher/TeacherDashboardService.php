<?php

declare(strict_types=1);

namespace App\Services\Teacher;

use App\Repositories\Interfaces\TeacherDashboardRepositoryInterface;
use DateInterval;
use DateTimeImmutable;
use Exception;

class TeacherDashboardService
{
    private TeacherDashboardRepositoryInterface $repository;

    /** @var array<string, array{index: int, label: string}> */
    private array $dayMap = [
        'Monday' => ['index' => 1, 'label' => 'Thứ 2'],
        'Tuesday' => ['index' => 2, 'label' => 'Thứ 3'],
        'Wednesday' => ['index' => 3, 'label' => 'Thứ 4'],
        'Thursday' => ['index' => 4, 'label' => 'Thứ 5'],
        'Friday' => ['index' => 5, 'label' => 'Thứ 6'],
        'Saturday' => ['index' => 6, 'label' => 'Thứ 7'],
        'Sunday' => ['index' => 7, 'label' => 'Chủ nhật'],
    ];

    private int $attendanceWindowDays;
    private const DEFAULT_ATTENDANCE_WINDOW_DAYS = 14;

    public function __construct(TeacherDashboardRepositoryInterface $repository)
    {
        $this->repository = $repository;
        $this->attendanceWindowDays = self::DEFAULT_ATTENDANCE_WINDOW_DAYS;

        if (class_exists('TeacherAttendanceService', false)) {
            /** @phpstan-ignore-next-line legacy service constant */
            $this->attendanceWindowDays = (int) \TeacherAttendanceService::DEFAULT_RANGE_DAYS;
            return;
        }

        if (class_exists(TeacherAttendanceService::class)) {
            $this->attendanceWindowDays = (int) TeacherAttendanceService::DEFAULT_RANGE_DAYS;
        }
    }

    public function getDashboardData(int $teacherId): array
    {
        $classCount = $this->repository->countAssignedClasses($teacherId);
        $subjectCount = $this->repository->countAssignedSubjects($teacherId);
        $studentCount = $this->repository->countStudentsForTeacher($teacherId);

        $schedules = $this->repository->getSchedulesForTeacher($teacherId);
        $scheduleEntries = $this->enrichSchedules($schedules);
        $todayName = $this->currentDayName();
        $todaySessions = $this->countSessionsForDay($schedules, $todayName);

        $highlights = [
            [
                'title' => 'Lớp phụ trách',
                'value' => (string) $classCount,
                'description' => 'Tổng số lớp đang giảng dạy',
            ],
            [
                'title' => 'Môn giảng dạy',
                'value' => (string) $subjectCount,
                'description' => 'Số môn học được phân công',
            ],
            [
                'title' => 'Học sinh theo dõi',
                'value' => (string) $studentCount,
                'description' => 'Số học sinh trong các lớp phụ trách',
            ],
            [
                'title' => 'Buổi dạy hôm nay',
                'value' => (string) $todaySessions,
                'description' => 'Số buổi theo lịch trong ngày',
            ],
        ];

        $attendanceRange = $this->resolveAttendanceRange();
        $upcomingSessions = $this->buildUpcomingSessions($scheduleEntries);
        $classSummaries = $this->buildClassSummaries($teacherId, $scheduleEntries, $attendanceRange);
        $announcements = $this->repository->getTeacherAnnouncements(3);

        return [
            'highlights' => $highlights,
            'upcomingSessions' => $upcomingSessions,
            'classSummaries' => $classSummaries,
            'announcements' => $this->formatAnnouncements($announcements),
            'attendanceRange' => $attendanceRange,
        ];
    }

    public function getClassList(int $teacherId): array
    {
        $schedules = $this->enrichSchedules($this->repository->getSchedulesForTeacher($teacherId));
        $attendanceRange = $this->resolveAttendanceRange();

        return $this->buildClassSummaries($teacherId, $schedules, $attendanceRange);
    }

    public function getClassOverview(int $teacherId, int $classId): ?array
    {
        $overview = $this->repository->getClassOverview($teacherId, $classId);
        if ($overview === null) {
            return null;
        }

        $subjects = $this->repository->getClassSubjects($teacherId, $classId);
        $schedule = $this->repository->getClassSchedule($teacherId, $classId);
        $students = $this->repository->getClassStudents($classId);
        $documents = $this->repository->getClassDocuments($teacherId, $classId, 5);
        $attendanceRange = $this->resolveAttendanceRange();
        $attendanceSummary = $this->repository->getAttendanceSummaryForClass($teacherId, $classId, $attendanceRange['start'], $attendanceRange['end']);
        $flaggedRows = $this->repository->getFlaggedStudentsForClass($teacherId, $classId, $attendanceRange['start'], $attendanceRange['end']);
        $normalizedAttendance = $this->normalizeAttendanceSnapshot($attendanceSummary, $attendanceRange);
        $normalizedAttendance['flagged_students'] = array_map(function (array $row): array {
            $sessionCount = (int) ($row['session_count'] ?? 0);
            $presentCount = (int) ($row['present_count'] ?? 0);
            $attendanceRate = $sessionCount > 0
                ? round(($presentCount / $sessionCount) * 100, 1)
                : null;
            $status = $this->classifyAttendanceStatus($sessionCount, (int) ($row['absent_count'] ?? 0), (int) ($row['late_count'] ?? 0), $attendanceRate);

            return [
                'id' => (int) ($row['student_id'] ?? 0),
                'name' => $row['full_name'] ?? '',
                'email' => $row['email'] ?? '',
                'present_count' => $presentCount,
                'absent_count' => (int) ($row['absent_count'] ?? 0),
                'late_count' => (int) ($row['late_count'] ?? 0),
                'session_count' => $sessionCount,
                'attendance_rate' => $attendanceRate,
                'status' => $status,
                'status_label' => $this->mapAttendanceStatusLabel($status),
            ];
        }, $flaggedRows);

        $enrichedSchedule = array_map(function (array $row): array {
            $start = $this->formatTime((string) ($row['start_time'] ?? ''));
            $end = $this->formatTime((string) ($row['end_time'] ?? ''));
            $dayKey = (string) ($row['day_of_week'] ?? '');
            $dayLabel = $this->dayMap[$dayKey]['label'] ?? $dayKey;

            return [
                'day' => $dayKey,
                'day_label' => $dayLabel,
                'time_range' => $start !== '' && $end !== '' ? $start . ' - ' . $end : trim($start . ' ' . $end),
                'subject_name' => $row['subject_name'] ?? '',
            ];
        }, $schedule);

        return [
            'class' => [
                'id' => (int) $overview['class_id'],
                'name' => $overview['class_name'],
                'grade' => $overview['grade_level'],
                'student_count' => (int) ($overview['student_count'] ?? 0),
                'homeroom_teacher' => $overview['homeroom_teacher_name'] ?? null,
            ],
            'subjects' => array_map(static function (array $subject): array {
                return [
                    'id' => (int) $subject['subject_id'],
                    'name' => $subject['subject_name'],
                ];
            }, $subjects),
            'schedule' => $enrichedSchedule,
            'students' => array_map(static function (array $student): array {
                return [
                    'id' => (int) $student['user_id'],
                    'name' => $student['full_name'],
                    'email' => $student['email'],
                ];
            }, $students),
            'documents' => array_map(static function (array $document): array {
                return [
                    'id' => (int) $document['document_id'],
                    'title' => $document['title'],
                    'subject_name' => $document['subject_name'] ?? '',
                    'file_path' => $document['file_path'],
                    'file_type' => $document['file_type'],
                    'uploaded_at' => $document['uploaded_at'],
                ];
            }, $documents),
            'attendance' => $normalizedAttendance,
        ];
    }

    /**
     * @param array<int, array<string, mixed>> $scheduleEntries
     */
    private function buildClassSummaries(int $teacherId, array $scheduleEntries, ?array $attendanceRange = null): array
    {
        $classes = $this->repository->getAssignedClasses($teacherId);
        $scheduleByClass = $this->groupSchedulesByClass($scheduleEntries);
        $range = $attendanceRange ?? $this->resolveAttendanceRange();
        $classIds = array_map(static fn (array $class): int => (int) ($class['class_id'] ?? 0), $classes);
        $attendanceSnapshots = $this->repository->getAttendanceSummaryForClasses(
            $teacherId,
            array_values(array_filter($classIds, static fn (int $id): bool => $id > 0)),
            $range['start'],
            $range['end']
        );

        $result = [];
        foreach ($classes as $class) {
            $classId = (int) $class['class_id'];
            $nextSession = $this->findNextSessionForClass($scheduleByClass[$classId] ?? []);

            $result[] = [
                'id' => $classId,
                'name' => $class['class_name'],
                'grade' => $class['grade_level'],
                'student_count' => (int) ($class['student_count'] ?? 0),
                'subject_count' => (int) ($class['subject_count'] ?? 0),
                'subjects' => $class['subject_names'] ?? '',
                'next_session' => $nextSession,
                'attendance' => $this->normalizeAttendanceSnapshot($attendanceSnapshots[$classId] ?? null, $range),
            ];
        }

        return $result;
    }

    /**
     * @param array<int, array<string, mixed>> $entries
     */
    private function buildUpcomingSessions(array $entries, int $limit = 5): array
    {
        usort($entries, static function (array $a, array $b): int {
            return ($a['next_start_timestamp'] ?? 0) <=> ($b['next_start_timestamp'] ?? 0);
        });

        $now = new DateTimeImmutable('now');
        $items = [];
        foreach ($entries as $entry) {
            $nextStart = $entry['next_start'] ?? null;
            if (!($nextStart instanceof DateTimeImmutable)) {
                continue;
            }

            $items[] = [
                'class_name' => $entry['class_name'] ?? '',
                'subject_name' => $entry['subject_name'] ?? '',
                'day_label' => $entry['day_label'] ?? '',
                'time_range' => $entry['time_range'] ?? '',
                'relative_date' => $this->formatRelativeDate($nextStart, $now),
            ];

            if (count($items) >= $limit) {
                break;
            }
        }

        return $items;
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     * @return array<int, array<string, mixed>>
     */
    private function enrichSchedules(array $rows): array
    {
        $now = new DateTimeImmutable('now');
        $enriched = [];

        foreach ($rows as $row) {
            $day = (string) ($row['day_of_week'] ?? '');
            if (!isset($this->dayMap[$day])) {
                continue;
            }

            $dayIndex = $this->dayMap[$day]['index'];
            $startTime = (string) ($row['start_time'] ?? '00:00:00');
            $endTime = (string) ($row['end_time'] ?? '00:00:00');
            $startLabel = $this->formatTime($startTime);
            $endLabel = $this->formatTime($endTime);

            $nextStart = $this->nextOccurrence($now, $dayIndex, $startTime);
            $nextEnd = $this->nextOccurrence($now, $dayIndex, $endTime, $nextStart);
            $timeRange = $startLabel !== '' && $endLabel !== ''
                ? $startLabel . ' - ' . $endLabel
                : trim($startLabel . ' ' . $endLabel);

            $enriched[] = array_merge($row, [
                'day_label' => $this->dayMap[$day]['label'],
                'next_start' => $nextStart,
                'next_end' => $nextEnd,
                'next_start_timestamp' => $nextStart->getTimestamp(),
                'time_range' => $timeRange,
            ]);
        }

        return $enriched;
    }

    private function nextOccurrence(DateTimeImmutable $reference, int $dayIndex, string $time, ?DateTimeImmutable $baseDate = null): DateTimeImmutable
    {
        $hours = (int) substr($time, 0, 2);
        $minutes = (int) substr($time, 3, 2);
        $seconds = (int) substr($time, 6, 2);

        $base = $baseDate ?? $reference;
        $currentDayIndex = (int) $reference->format('N');
        $daysUntil = ($dayIndex - $currentDayIndex + 7) % 7;

        $candidate = $reference->setTime(0, 0, 0)->modify('+' . $daysUntil . ' days')->setTime($hours, $minutes, $seconds);

        if ($daysUntil === 0 && $candidate <= $reference) {
            $candidate = $candidate->modify('+7 days');
        }

        if ($baseDate !== null) {
            $candidate = $base->setTime($hours, $minutes, $seconds);
            if ($candidate <= $base) {
                $candidate = $candidate->modify('+7 days');
            }
        }

        return $candidate;
    }

    /**
     * @param array<int, array<string, mixed>> $schedules
     */
    private function countSessionsForDay(array $schedules, string $dayName): int
    {
        $count = 0;
        foreach ($schedules as $schedule) {
            if (($schedule['day_of_week'] ?? '') === $dayName) {
                $count++;
            }
        }

        return $count;
    }

    private function currentDayName(): string
    {
        return date('l');
    }

    private function formatTime(string $time): string
    {
        if ($time === '') {
            return '';
        }

        return substr($time, 0, 5);
    }

    private function formatRelativeDate(DateTimeImmutable $date, DateTimeImmutable $now): string
    {
        $today = $now->setTime(0, 0, 0);
        $target = $date->setTime(0, 0, 0);
        $diffDays = (int) $today->diff($target)->format('%r%a');

        if ($diffDays === 0) {
            return 'Hôm nay';
        }

        if ($diffDays === 1) {
            return 'Ngày mai';
        }

        if ($diffDays === -1) {
            return 'Hôm qua';
        }

        if ($diffDays > 0) {
            return 'Trong ' . $diffDays . ' ngày nữa';
        }

        return abs($diffDays) . ' ngày trước';
    }

    /**
     * @param array<int, array<string, mixed>> $entries
     * @return array<int, array<string, mixed>>
     */
    private function groupSchedulesByClass(array $entries): array
    {
        $grouped = [];
        foreach ($entries as $entry) {
            $classId = (int) ($entry['class_id'] ?? 0);
            if ($classId <= 0) {
                continue;
            }

            $grouped[$classId] ??= [];
            $grouped[$classId][] = $entry;
        }

        return $grouped;
    }

    /**
     * @param array<int, array<string, mixed>> $entries
     */
    private function findNextSessionForClass(array $entries): ?array
    {
        if ($entries === []) {
            return null;
        }

        usort($entries, static function (array $a, array $b): int {
            return ($a['next_start_timestamp'] ?? 0) <=> ($b['next_start_timestamp'] ?? 0);
        });

        $next = $entries[0];
        $nextStart = $next['next_start'] ?? null;
        if (!($nextStart instanceof DateTimeImmutable)) {
            return null;
        }

        return [
            'day_label' => $next['day_label'] ?? '',
            'time_range' => $next['time_range'] ?? '',
            'subject_name' => $next['subject_name'] ?? '',
            'relative_date' => $this->formatRelativeDate($nextStart, new DateTimeImmutable('now')),
        ];
    }

    private function formatAnnouncements(array $rows): array
    {
        return array_map(function (array $row): array {
            return [
                'id' => (int) $row['announcement_id'],
                'title' => $row['title'],
                'content' => $row['content'],
                'author' => $row['full_name'] ?? '',
                'target_role' => $row['target_role'],
                'created_at' => $row['created_at'],
                'created_at_label' => $this->formatAnnouncementDate((string) ($row['created_at'] ?? '')),
            ];
        }, $rows);
    }

    private function formatAnnouncementDate(string $value): string
    {
        if ($value === '') {
            return '';
        }

        try {
            $date = new DateTimeImmutable($value);

            return $date->format('H:i d/m');
        } catch (Exception) {
            return $value;
        }
    }

    private function resolveAttendanceRange(): array
    {
        $days = max(1, $this->attendanceWindowDays);
        $end = new DateTimeImmutable('today');
        $start = $end->sub(new DateInterval(sprintf('P%dD', $days - 1)));

        return [
            'start' => $start->format('Y-m-d'),
            'end' => $end->format('Y-m-d'),
            'days' => $days,
            'label' => $start->format('d/m') . ' - ' . $end->format('d/m'),
        ];
    }

    private function normalizeAttendanceSnapshot(?array $raw, array $range): array
    {
        $sessions = (int) ($raw['total_sessions'] ?? 0);
        $present = (int) ($raw['present_count'] ?? 0);
        $absent = (int) ($raw['absent_count'] ?? 0);
        $late = (int) ($raw['late_count'] ?? 0);
        $rate = $sessions > 0 ? round(($present / $sessions) * 100, 1) : null;
        $status = $this->classifyAttendanceStatus($sessions, $absent, $late, $rate);

        return [
            'has_data' => $sessions > 0,
            'range' => $range,
            'sessions' => $sessions,
            'present' => $present,
            'absent' => $absent,
            'late' => $late,
            'attendance_rate' => $rate,
            'status' => $status,
            'status_label' => $this->mapAttendanceStatusLabel($status),
        ];
    }

    private function classifyAttendanceStatus(int $sessions, int $absent, int $late, ?float $rate): string
    {
        if ($sessions === 0) {
            return 'unknown';
        }

        $rate = $rate ?? 0.0;

        if ($absent >= 5 || $rate < 85.0) {
            return 'critical';
        }

        if ($absent >= 2 || $late >= 3 || $rate < 95.0) {
            return 'warning';
        }

        return 'good';
    }

    private function mapAttendanceStatusLabel(string $status): string
    {
        return match ($status) {
            'good' => 'Ổn định',
            'warning' => 'Cần theo dõi',
            'critical' => 'Khẩn cấp',
            default => 'Chưa có dữ liệu',
        };
    }
}
