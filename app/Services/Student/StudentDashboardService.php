<?php

declare(strict_types=1);

namespace App\Services\Student;

use App\Repositories\Interfaces\StudentDashboardRepositoryInterface;
use App\Services\Teacher\TeacherAttendanceService;
use DateInterval;
use DatePeriod;
use DateTimeImmutable;
use RuntimeException;

class StudentDashboardService
{
    protected StudentDashboardRepositoryInterface $repository;

    /**
     * @var array<string, array{index: int, label: string}>
     */
    protected array $dayMap = [
        'Monday' => ['index' => 1, 'label' => 'Thứ 2'],
        'Tuesday' => ['index' => 2, 'label' => 'Thứ 3'],
        'Wednesday' => ['index' => 3, 'label' => 'Thứ 4'],
        'Thursday' => ['index' => 4, 'label' => 'Thứ 5'],
        'Friday' => ['index' => 5, 'label' => 'Thứ 6'],
        'Saturday' => ['index' => 6, 'label' => 'Thứ 7'],
        'Sunday' => ['index' => 7, 'label' => 'Chủ nhật'],
    ];

    protected int $attendanceWindowDays;
    protected const DEFAULT_ATTENDANCE_WINDOW_DAYS = 14;

    public function __construct(StudentDashboardRepositoryInterface $repository)
    {
        $this->repository = $repository;
        if (class_exists(TeacherAttendanceService::class, false)) {
            $this->attendanceWindowDays = TeacherAttendanceService::DEFAULT_RANGE_DAYS;
        } else {
            $this->attendanceWindowDays = self::DEFAULT_ATTENDANCE_WINDOW_DAYS;
        }
    }

    public function getDashboardData(int $studentId): array
    {
        $info = $this->repository->getStudentInfo($studentId);
        $classId = (int) ($info['class_id'] ?? 0);

        $attendanceRange = $this->resolveAttendanceRange();
        $gradeRows = $this->repository->getGradeColumnsAndGrades($studentId);
        $gradeSummary = $this->summarizeGrades($gradeRows);
        $recentGrades = $this->extractRecentGrades($gradeRows, 5);

        $attendanceSummary = $this->repository->getAttendanceSummary($studentId, $attendanceRange['start'], $attendanceRange['end']);
        $attendanceSnapshot = $this->normalizeAttendanceSnapshot($attendanceSummary, $attendanceRange);
        $attendanceTimeline = $this->normalizeAttendanceTimeline(
            $this->repository->getAttendanceTimeline($studentId, $attendanceRange['start'], $attendanceRange['end'])
        );

        $scheduleRows = $classId > 0 ? $this->repository->getClassSchedule($classId) : [];
        $scheduleEntries = $this->enrichSchedules($scheduleRows);
        $todaySchedule = $this->filterScheduleForDay($scheduleEntries, $this->currentDayName());
        $upcomingSessions = $this->buildUpcomingSessions($scheduleEntries, 5);

        $documents = $classId > 0 ? $this->formatDocuments($this->repository->getRecentDocuments($classId, 5)) : [];
        $announcements = $this->formatAnnouncements($this->repository->getAnnouncements(3));

        $highlights = $this->buildHighlights($gradeSummary, $attendanceSnapshot, $documents, $todaySchedule);

        return [
            'highlights' => $highlights,
            'profile' => $this->formatProfileBasics($info, $gradeSummary, $attendanceSnapshot),
            'todaySchedule' => $todaySchedule,
            'upcomingSessions' => $upcomingSessions,
            'recentGrades' => $recentGrades,
            'documents' => $documents,
            'announcements' => $announcements,
            'attendance' => [
                'snapshot' => $attendanceSnapshot,
                'timeline' => $attendanceTimeline,
            ],
        ];
    }

    public function getProfileData(int $studentId): array
    {
        $info = $this->repository->getStudentInfo($studentId);
        $classId = (int) ($info['class_id'] ?? 0);

        $attendanceRange = $this->resolveAttendanceRange();
        $gradeRows = $this->repository->getGradeColumnsAndGrades($studentId);
        $gradeSummary = $this->summarizeGrades($gradeRows);

        $attendanceSummary = $this->repository->getAttendanceSummary($studentId, $attendanceRange['start'], $attendanceRange['end']);
        $attendanceSnapshot = $this->normalizeAttendanceSnapshot($attendanceSummary, $attendanceRange);

        $scheduleRows = $classId > 0 ? $this->repository->getClassSchedule($classId) : [];
        $scheduleEntries = $this->enrichSchedules($scheduleRows);
        $documents = $classId > 0 ? $this->formatDocuments($this->repository->getRecentDocuments($classId, 10)) : [];

        $classmates = $classId > 0
            ? $this->repository->getClassmates($classId, $studentId, 6)
            : [];

        return [
            'student' => $this->formatStudentInfo($info),
            'class' => $this->formatClassInfo($info),
            'stats' => [
                'grades' => $gradeSummary,
                'attendance' => $attendanceSnapshot,
            ],
            'schedule' => $scheduleEntries,
            'classmates' => array_map([$this, 'formatClassmate'], $classmates),
            'documents' => $documents,
        ];
    }

    public function getLearningHubData(
        int $studentId,
        ?int $subjectId = null,
        int $perPage = 12,
        ?string $search = null,
        int $page = 1
    ): array {
        $info = $this->repository->getStudentInfo($studentId);
        $classId = (int) ($info['class_id'] ?? 0);

        $scheduleRows = $classId > 0 ? $this->repository->getClassSchedule($classId) : [];
        $scheduleEntries = $this->enrichSchedules($scheduleRows);
        $scheduleByDay = $this->groupScheduleByDay($scheduleEntries);
        $currentDayLabel = $this->dayMap[$this->currentDayName()]['label'] ?? null;

        $subjects = $classId > 0 ? $this->repository->getClassSubjects($classId) : [];
        $subjectOptions = $this->formatSubjectOptions($subjects, $subjectId);

        $page = max(1, $page);
        $perPage = max(1, min(50, $perPage));
        $offset = ($page - 1) * $perPage;

        $documentsRaw = $classId > 0
            ? $this->repository->getDocumentsForClass($classId, $subjectId, $perPage, $offset, $search)
            : [];
        $documents = $this->formatDocuments($documentsRaw);

        $totalDocuments = $classId > 0
            ? $this->repository->countDocumentsForClass($classId, $subjectId, $search)
            : 0;

        $documentSummaryRows = $classId > 0
            ? $this->repository->getDocumentSubjectSummary($classId, $subjectId, $search)
            : [];

        $documentStats = [
            'total' => $totalDocuments,
            'subjects' => $this->formatDocumentSummary($documentSummaryRows),
        ];

        $pagination = $this->buildPagination($page, $perPage, $totalDocuments);
        $learningTools = $this->getLearningTools();

        return [
            'class' => $this->formatClassInfo($info),
            'schedule' => $scheduleByDay,
            'subjects' => $subjectOptions,
            'selectedSubjectId' => $subjectId,
            'search' => $search,
            'documents' => $documents,
            'documentStats' => $documentStats,
            'currentDayLabel' => $currentDayLabel,
            'learningTools' => $learningTools,
            'pagination' => $pagination,
        ];
    }

    protected function buildHighlights(array $gradeSummary, array $attendanceSnapshot, array $documents, array $todaySessions): array
    {
        $average = $gradeSummary['average_score'];
        $gradedCount = $gradeSummary['graded_count'];
        $totalColumns = $gradeSummary['total_columns'];

        $attendanceRate = $attendanceSnapshot['attendance_rate'];
        $attendanceLabel = $attendanceSnapshot['status_label'];
        $attendanceRangeLabel = $attendanceSnapshot['range']['label'] ?? '';

        $docsCount = count($documents);
        $todayCount = count($todaySessions);

        return [
            [
                'title' => 'Điểm trung bình',
                'value' => $average !== null ? number_format($average, 1) : '—',
                'description' => $gradedCount > 0
                    ? sprintf('Từ %d/%d cột điểm đã chấm', $gradedCount, $totalColumns)
                    : 'Chưa có điểm nào',
            ],
            [
                'title' => 'Chuyên cần',
                'value' => $attendanceRate !== null ? number_format($attendanceRate, 1) . '%' : '—',
                'description' => $attendanceLabel . ($attendanceRangeLabel ? ' · ' . $attendanceRangeLabel : ''),
            ],
            [
                'title' => 'Buổi học hôm nay',
                'value' => (string) $todayCount,
                'description' => $todayCount > 0 ? 'Đừng quên chuẩn bị bài' : 'Hôm nay không có lịch học',
            ],
            [
                'title' => 'Tài liệu mới',
                'value' => (string) $docsCount,
                'description' => $docsCount > 0 ? 'Hãy tải về và ôn luyện' : 'Chưa có tài liệu mới',
            ],
        ];
    }

    protected function formatProfileBasics(?array $info, array $gradeSummary, array $attendanceSnapshot): array
    {
        return [
            'name' => $info['full_name'] ?? '',
            'class' => $info['class_name'] ?? null,
            'grade_level' => $info['grade_level'] ?? null,
            'homeroom_teacher' => $info['homeroom_teacher_name'] ?? null,
            'average_score' => $gradeSummary['average_score'],
            'attendance_rate' => $attendanceSnapshot['attendance_rate'],
            'attendance_status' => $attendanceSnapshot['status_label'] ?? '',
        ];
    }

    protected function formatClassmate(array $row): array
    {
        return [
            'id' => (int) ($row['user_id'] ?? 0),
            'name' => $row['full_name'] ?? '',
            'email' => $row['email'] ?? '',
        ];
    }

    protected function formatStudentInfo(?array $row): array
    {
        if (!$row) {
            return [];
        }

        return [
            'id' => (int) ($row['user_id'] ?? 0),
            'name' => $row['full_name'] ?? '',
            'email' => $row['email'] ?? '',
            'phone' => $row['phone_number'] ?? null,
            'date_of_birth' => $this->formatDate($row['date_of_birth'] ?? null),
            'date_of_birth_iso' => $this->normalizeDateIso($row['date_of_birth'] ?? null),
            'address' => $row['address'] ?? null,
        ];
    }

    public function updateProfile(int $studentId, array $input): array
    {
        $fullName = trim($input['full_name'] ?? '');
        $email = trim($input['email'] ?? '');
        $phone = trim($input['phone_number'] ?? '');
        $address = trim($input['address'] ?? '');
        $dateOfBirthRaw = trim($input['date_of_birth'] ?? '');

        $errors = [];

        if ($fullName === '') {
            $errors['full_name'] = 'Vui lòng nhập họ và tên đầy đủ.';
        } elseif (mb_strlen($fullName) > 100) {
            $errors['full_name'] = 'Họ và tên tối đa 100 ký tự.';
        }

        if ($email === '') {
            $errors['email'] = 'Vui lòng nhập email của bạn.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Email không hợp lệ.';
        } elseif ($this->repository->emailExistsForAnotherUser($email, $studentId)) {
            $errors['email'] = 'Email đã được sử dụng bởi tài khoản khác.';
        }

        $normalizedPhone = $phone !== '' ? $this->normalizePhoneNumber($phone) : null;
        if ($phone !== '' && $normalizedPhone === null) {
            $errors['phone_number'] = 'Số điện thoại không hợp lệ. Vui lòng chỉ sử dụng số và tối thiểu 8 ký tự.';
        }

        $dateOfBirth = null;
        if ($dateOfBirthRaw !== '') {
            $dateOfBirth = $this->parseIsoDate($dateOfBirthRaw);
            if (!$dateOfBirth) {
                $errors['date_of_birth'] = 'Ngày sinh phải theo định dạng YYYY-MM-DD.';
            } elseif ($dateOfBirth > new DateTimeImmutable('today')) {
                $errors['date_of_birth'] = 'Ngày sinh không thể ở tương lai.';
            }
        }

        if ($address !== '' && mb_strlen($address) > 255) {
            $errors['address'] = 'Địa chỉ tối đa 255 ký tự.';
        }

        if ($errors !== []) {
            return [
                'success' => false,
                'errors' => $errors,
                'data' => [
                    'full_name' => $fullName,
                    'email' => $email,
                    'phone_number' => $phone,
                    'date_of_birth' => $dateOfBirthRaw,
                    'address' => $address,
                ],
            ];
        }

        $payload = [
            'full_name' => $fullName,
            'email' => $email,
            'phone_number' => $normalizedPhone,
            'address' => $address !== '' ? $address : null,
            'date_of_birth' => $dateOfBirth ? $dateOfBirth->format('Y-m-d') : null,
        ];

        $updated = $this->repository->updateStudentProfile($studentId, $payload);

        if (!$updated) {
            return [
                'success' => false,
                'errors' => ['general' => 'Không thể cập nhật hồ sơ. Vui lòng thử lại.'],
                'data' => [
                    'full_name' => $fullName,
                    'email' => $email,
                    'phone_number' => $phone,
                    'date_of_birth' => $dateOfBirthRaw,
                    'address' => $address,
                ],
            ];
        }

        return [
            'success' => true,
            'message' => 'Hồ sơ của bạn đã được cập nhật thành công.',
            'data' => [
                'full_name' => $fullName,
                'email' => $email,
                'phone_number' => $normalizedPhone,
                'date_of_birth' => $dateOfBirth ? $dateOfBirth->format('Y-m-d') : null,
                'address' => $address !== '' ? $address : null,
            ],
        ];
    }

    protected function formatClassInfo(?array $row): array
    {
        if (!$row || empty($row['class_id'])) {
            return [];
        }

        return [
            'id' => (int) $row['class_id'],
            'name' => $row['class_name'],
            'grade_level' => $row['grade_level'],
            'homeroom_teacher' => $row['homeroom_teacher_name'] ?? null,
            'homeroom_teacher_email' => $row['homeroom_teacher_email'] ?? null,
            'homeroom_teacher_phone' => $row['homeroom_teacher_phone'] ?? null,
        ];
    }

    protected function formatSubjectOptions(array $rows, ?int $selected): array
    {
        return array_map(function (array $row) use ($selected) {
            $id = (int) ($row['subject_id'] ?? 0);
            return [
                'id' => $id,
                'name' => $row['subject_name'] ?? '',
                'selected' => $selected !== null && $selected === $id,
            ];
        }, $rows);
    }

    protected function formatDocuments(array $rows): array
    {
        return array_map(function (array $row) {
            $filePath = $row['file_path'] ?? '';
            $fileType = $row['file_type'] ?? '';
            $extension = $this->resolveDocumentExtension($filePath, $fileType);

            return [
                'id' => (int) ($row['document_id'] ?? 0),
                'title' => $row['title'] ?? '',
                'subject_name' => $row['subject_name'] ?? '',
                'file_path' => $filePath,
                'file_type' => $fileType,
                'file_extension' => $extension,
                'file_icon' => $this->resolveDocumentIcon($extension, $fileType),
                'uploaded_at' => $this->formatDateTime($row['uploaded_at'] ?? null),
                'author' => $row['author_name'] ?? null,
            ];
        }, $rows);
    }

    protected function resolveDocumentExtension(?string $filePath, ?string $fileType): ?string
    {
        if ($filePath) {
            $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
            if ($ext !== '') {
                return $ext;
            }
        }

        if ($fileType) {
            $parts = explode('/', $fileType);
            $candidate = strtolower(end($parts));
            if ($candidate !== '' && $candidate !== $fileType) {
                return $candidate;
            }
        }

        return null;
    }

    protected function resolveDocumentIcon(?string $extension, ?string $fileType): string
    {
        $extension = $extension ?? '';
        $fileType = strtolower($fileType ?? '');

        return match (true) {
            in_array($extension, ['pdf'], true) => 'ph-file-pdf',
            in_array($extension, ['doc', 'docx'], true) => 'ph-file-doc',
            in_array($extension, ['xls', 'xlsx', 'csv'], true) => 'ph-file-xls',
            in_array($extension, ['ppt', 'pptx'], true) => 'ph-file-ppt',
            in_array($extension, ['zip', 'rar'], true) => 'ph-file-zip',
            str_starts_with($fileType, 'video/') => 'ph-video',
            str_starts_with($fileType, 'audio/') => 'ph-music-notes',
            str_starts_with($fileType, 'image/') => 'ph-image',
            default => 'ph-file',
        };
    }

    protected function formatAnnouncements(array $rows): array
    {
        return array_map(function (array $row) {
            return [
                'id' => (int) ($row['announcement_id'] ?? 0),
                'title' => $row['title'] ?? '',
                'content' => $row['content'] ?? '',
                'author' => $row['author_name'] ?? null,
                'created_at' => $this->formatDateTime($row['created_at'] ?? null),
                'target_role' => $row['target_role'] ?? 'ALL',
            ];
        }, $rows);
    }

    protected function formatDocumentSummary(array $rows): array
    {
        return array_map(function (array $row) {
            return [
                'subject' => $row['subject_name'] ?? '',
                'count' => (int) ($row['document_count'] ?? 0),
            ];
        }, $rows);
    }

    protected function summarizeGrades(array $rows): array
    {
        if ($rows === []) {
            return [
                'average_score' => null,
                'graded_count' => 0,
                'total_columns' => 0,
                'subjects' => [],
            ];
        }

        $subjects = [];
        $totalScore = 0.0;
        $gradedCount = 0;
        $totalColumns = 0;

        foreach ($rows as $row) {
            $subjectName = $row['subject_name'] ?? 'Không xác định';
            $columnName = $row['column_name'] ?? 'Chưa đặt tên';
            $score = $row['score'] ?? null;
            $weight = (float) ($row['weight'] ?? 1);

            if (!isset($subjects[$subjectName])) {
                $subjects[$subjectName] = [
                    'columns' => [],
                    'graded' => 0,
                    'total' => 0,
                    'weighted_score' => 0.0,
                    'total_weight' => 0.0,
                ];
            }

            $subjects[$subjectName]['columns'][] = [
                'name' => $columnName,
                'score' => $score !== null ? (float) $score : null,
                'weight' => $weight,
                'graded' => $score !== null,
            ];

            $subjects[$subjectName]['total']++;
            $totalColumns++;

            if ($score !== null) {
                $scoreValue = (float) $score;
                $subjects[$subjectName]['graded']++;
                $subjects[$subjectName]['weighted_score'] += $scoreValue * $weight;
                $subjects[$subjectName]['total_weight'] += $weight;
                $totalScore += $scoreValue;
                $gradedCount++;
            }
        }

        $subjectSummaries = [];
        foreach ($subjects as $name => $data) {
            $average = $data['total_weight'] > 0 ? $data['weighted_score'] / $data['total_weight'] : null;
            $subjectSummaries[] = [
                'name' => $name,
                'average' => $average !== null ? round($average, 2) : null,
                'graded_count' => $data['graded'],
                'total_columns' => $data['total'],
                'columns' => $data['columns'],
            ];
        }

        usort($subjectSummaries, static function (array $a, array $b): int {
            return strcmp($a['name'], $b['name']);
        });

        return [
            'average_score' => $gradedCount > 0 ? round($totalScore / $gradedCount, 2) : null,
            'graded_count' => $gradedCount,
            'total_columns' => $totalColumns,
            'subjects' => $subjectSummaries,
        ];
    }

    protected function extractRecentGrades(array $rows, int $limit): array
    {
        $gradeRows = array_filter($rows, static function (array $row): bool {
            return isset($row['score']) && $row['score'] !== null && $row['grade_date'] !== null;
        });

        usort($gradeRows, static function (array $a, array $b): int {
            $dateA = $a['grade_date'] ?? '';
            $dateB = $b['grade_date'] ?? '';
            return strcmp($dateB, $dateA);
        });

        $recent = array_slice($gradeRows, 0, $limit);

        return array_map(function (array $row) {
            return [
                'subject_name' => $row['subject_name'] ?? 'Không xác định',
                'column_name' => $row['column_name'] ?? 'Chưa đặt tên',
                'score' => $row['score'] !== null ? (float) $row['score'] : null,
                'grade_date' => $row['grade_date'] ?? null,
            ];
        }, $recent);
    }

    protected function normalizeAttendanceSnapshot(array $summary, array $range): array
    {
        $totalSessions = (int) ($summary['total_sessions'] ?? 0);
        $present = (int) ($summary['present_count'] ?? 0);
        $absent = (int) ($summary['absent_count'] ?? 0);
        $late = (int) ($summary['late_count'] ?? 0);

        $attendanceRate = $totalSessions > 0 ? round(($present / $totalSessions) * 100, 2) : null;
        $statusLabel = $this->resolveAttendanceStatusLabel($attendanceRate);

        return [
            'total_sessions' => $totalSessions,
            'present_count' => $present,
            'absent_count' => $absent,
            'late_count' => $late,
            'attendance_rate' => $attendanceRate,
            'status_label' => $statusLabel,
            'range' => $range,
            'ratios' => $this->buildAttendanceRatios($totalSessions, $present, $absent, $late),
        ];
    }

    protected function normalizeAttendanceTimeline(array $rows): array
    {
        if ($rows === []) {
            return [];
        }

        return array_map(function (array $row) {
            $present = (int) ($row['present_count'] ?? 0);
            $absent = (int) ($row['absent_count'] ?? 0);
            $late = (int) ($row['late_count'] ?? 0);
            $sessions = (int) ($row['session_count'] ?? 0);

            $rate = $sessions > 0 ? round(($present / $sessions) * 100, 2) : null;

            return [
                'day' => $this->formatDate($row['day'] ?? null),
                'sessions' => $sessions,
                'present' => $present,
                'absent' => $absent,
                'late' => $late,
                'rate' => $rate,
            ];
        }, $rows);
    }

    protected function buildAttendanceRatios(int $total, int $present, int $absent, int $late): array
    {
        if ($total === 0) {
            return [
                'present' => 0,
                'absent' => 0,
                'late' => 0,
            ];
        }

        return [
            'present' => round(($present / $total) * 100, 2),
            'absent' => round(($absent / $total) * 100, 2),
            'late' => round(($late / $total) * 100, 2),
        ];
    }

    protected function resolveAttendanceStatusLabel(?float $rate): string
    {
        if ($rate === null) {
            return 'Chưa có dữ liệu';
        }

        if ($rate >= 95) {
            return 'Xuất sắc';
        }

        if ($rate >= 85) {
            return 'Tốt';
        }

        if ($rate >= 75) {
            return 'Ổn định';
        }

        if ($rate >= 60) {
            return 'Cần cải thiện';
        }

        return 'Báo động';
    }

    protected function enrichSchedules(array $rows): array
    {
        return array_map(function (array $row) {
            $dayName = $row['day_of_week'] ?? 'Monday';
            $dayMeta = $this->dayMap[$dayName] ?? ['index' => 1, 'label' => 'Thứ 2'];

            $start = $this->formatTime($row['start_time'] ?? null);
            $end = $this->formatTime($row['end_time'] ?? null);

            return [
                'id' => (int) ($row['schedule_id'] ?? 0),
                'day_name' => $dayName,
                'day_index' => $dayMeta['index'],
                'day_label' => $dayMeta['label'],
                'subject_id' => (int) ($row['subject_id'] ?? 0),
                'subject_name' => $row['subject_name'] ?? '',
                'teacher_id' => isset($row['teacher_id']) ? (int) $row['teacher_id'] : null,
                'teacher_name' => $row['teacher_name'] ?? null,
                'time_range' => $start && $end ? $start . ' - ' . $end : null,
                'start_time' => $start,
                'end_time' => $end,
            ];
        }, $rows);
    }

    protected function filterScheduleForDay(array $schedule, string $dayName): array
    {
        $filtered = array_filter($schedule, static function (array $entry) use ($dayName): bool {
            return ($entry['day_name'] ?? '') === $dayName;
        });

        usort($filtered, static function (array $a, array $b): int {
            return strcmp($a['start_time'] ?? '', $b['start_time'] ?? '');
        });

        return array_values($filtered);
    }

    protected function groupScheduleByDay(array $schedule): array
    {
        $grouped = [];
        foreach ($schedule as $entry) {
            $dayLabel = $entry['day_label'] ?? 'Thứ 2';
            if (!isset($grouped[$dayLabel])) {
                $grouped[$dayLabel] = [];
            }

            $grouped[$dayLabel][] = $entry;
        }

        foreach ($grouped as &$entries) {
            usort($entries, static function (array $a, array $b): int {
                return strcmp($a['start_time'] ?? '', $b['start_time'] ?? '');
            });
        }

        return $grouped;
    }

    protected function buildPagination(int $page, int $perPage, int $total): array
    {
        $totalPages = (int) ceil($total / $perPage);
        $page = min(max($page, 1), max($totalPages, 1));
        $from = $total > 0 ? ($page - 1) * $perPage + 1 : 0;
        $to = min($page * $perPage, $total);

        return [
            'current_page' => $page,
            'per_page' => $perPage,
            'total' => $total,
            'total_pages' => $totalPages,
            'has_more' => $page < $totalPages,
            'from' => $from,
            'to' => $to,
        ];
    }

    protected function buildUpcomingSessions(array $schedule, int $limit): array
    {
        if ($schedule === []) {
            return [];
        }

        $todayIndex = $this->dayMap[$this->currentDayName()]['index'] ?? 1;
        $now = $this->currentTimeString();

        $sorted = $schedule;
        usort($sorted, static function (array $a, array $b): int {
            $dayComparison = ($a['day_index'] ?? 0) <=> ($b['day_index'] ?? 0);
            if ($dayComparison !== 0) {
                return $dayComparison;
            }

            return strcmp($a['start_time'] ?? '', $b['start_time'] ?? '');
        });

        $upcoming = [];
        foreach ($sorted as $entry) {
            $dayIndex = $entry['day_index'] ?? 0;
            $startTime = $entry['start_time'] ?? '';

            if ($dayIndex < $todayIndex || ($dayIndex === $todayIndex && $startTime <= $now)) {
                continue;
            }

            $entry['relative_date'] = $this->calculateRelativeDate($dayIndex, $todayIndex);
            $upcoming[] = $entry;
            if (count($upcoming) >= $limit) {
                break;
            }
        }

        if (count($upcoming) < $limit) {
            foreach ($sorted as $entry) {
                if (count($upcoming) >= $limit) {
                    break;
                }

                $dayIndex = $entry['day_index'] ?? 0;
                $startTime = $entry['start_time'] ?? '';

                if ($dayIndex > $todayIndex || ($dayIndex === $todayIndex && $startTime > $now)) {
                    continue;
                }

                $entry['relative_date'] = $this->calculateRelativeDate($dayIndex, $todayIndex, true);
                $upcoming[] = $entry;
            }
        }

        return $upcoming;
    }

    protected function calculateRelativeDate(int $dayIndex, int $todayIndex, bool $nextWeek = false): string
    {
        if ($nextWeek) {
            return 'Tuần sau';
        }

        if ($dayIndex === $todayIndex) {
            return 'Hôm nay';
        }

        if ($dayIndex === $todayIndex + 1) {
            return 'Ngày mai';
        }

        return 'Tuần này';
    }





    protected function getLearningTools(): array
    {
        return [
            [
                'name' => 'Flashcards trắc nghiệm',
                'description' => 'Ôn tập nhanh các khái niệm quan trọng.',
                'icon' => 'ph-cards',
                'url' => '#',
            ],
            [
                'name' => 'Bài tập tương tác',
                'description' => 'Làm bài tự luyện bám sát đề thi.',
                'icon' => 'ph-pencil-line',
                'url' => '#',
            ],
            [
                'name' => 'Thư viện video',
                'description' => 'Xem lại các buổi học đã ghi hình.',
                'icon' => 'ph-video',
                'url' => '#',
            ],
        ];
    }

    protected function currentDayName(): string
    {
        return (new DateTimeImmutable('now'))->format('l');
    }

    protected function currentTimeString(): string
    {
        return (new DateTimeImmutable('now'))->format('H:i:s');
    }

    protected function formatDate(?string $date): ?string
    {
        if ($date === null || $date === '') {
            return null;
        }

        $parsed = DateTimeImmutable::createFromFormat('Y-m-d', $date);
        if ($parsed === false) {
            return null;
        }

        return $parsed->format('d/m/Y');
    }

    protected function formatDateTime(?string $timestamp): ?string
    {
        if ($timestamp === null || $timestamp === '') {
            return null;
        }

        $parsed = new DateTimeImmutable($timestamp);
        return $parsed->format('d/m/Y · H:i');
    }

    protected function formatTime(?string $time): ?string
    {
        if ($time === null || $time === '') {
            return null;
        }

        $parsed = DateTimeImmutable::createFromFormat('H:i:s', $time)
            ?: DateTimeImmutable::createFromFormat('H:i', $time);

        if ($parsed === false) {
            return null;
        }

        return $parsed->format('H:i');
    }

    protected function normalizeDateIso(?string $date): ?string
    {
        if ($date === null || $date === '') {
            return null;
        }

        $parsed = DateTimeImmutable::createFromFormat('Y-m-d', $date);
        if ($parsed === false) {
            return null;
        }

        return $parsed->format('Y-m-d');
    }

    protected function parseIsoDate(string $date): ?DateTimeImmutable
    {
        $parsed = DateTimeImmutable::createFromFormat('Y-m-d', $date);
        return $parsed ?: null;
    }

    protected function normalizePhoneNumber(string $phone): ?string
    {
        $digits = preg_replace('/[^0-9]/', '', $phone);
        if ($digits === null) {
            return null;
        }

        if (strlen($digits) < 8) {
            return null;
        }

        return $digits;
    }

    protected function resolveAttendanceRange(): array
    {
        $today = new DateTimeImmutable('today');
        $start = $today->sub(new DateInterval('P' . ($this->attendanceWindowDays - 1) . 'D'));

        return [
            'start' => $start->format('Y-m-d'),
            'end' => $today->format('Y-m-d'),
            'label' => sprintf('%s - %s', $start->format('d/m'), $today->format('d/m')),
        ];
    }

    protected function normalizeAttendanceTimelineRange(DateTimeImmutable $start, DateTimeImmutable $end): array
    {
        if ($start > $end) {
            throw new RuntimeException('Invalid attendance range.');
        }

        $period = new DatePeriod($start, new DateInterval('P1D'), $end->add(new DateInterval('P1D')));

        $timeline = [];
        foreach ($period as $date) {
            $timeline[$date->format('Y-m-d')] = [
                'day' => $date->format('d/m'),
                'present' => 0,
                'absent' => 0,
                'late' => 0,
                'sessions' => 0,
            ];
        }

        return $timeline;
    }

    protected function normalizeAttendanceTimelineWithRange(array $rows, DateTimeImmutable $start, DateTimeImmutable $end): array
    {
        $timeline = $this->normalizeAttendanceTimelineRange($start, $end);

        foreach ($rows as $row) {
            $dateKey = $row['day'] ?? null;
            if ($dateKey === null || !isset($timeline[$dateKey])) {
                continue;
            }

            $present = (int) ($row['present_count'] ?? 0);
            $absent = (int) ($row['absent_count'] ?? 0);
            $late = (int) ($row['late_count'] ?? 0);
            $sessions = (int) ($row['session_count'] ?? 0);

            $timeline[$dateKey]['present'] = $present;
            $timeline[$dateKey]['absent'] = $absent;
            $timeline[$dateKey]['late'] = $late;
            $timeline[$dateKey]['sessions'] = $sessions;
        }

        return array_values($timeline);
    }
}
