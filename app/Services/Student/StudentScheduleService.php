<?php

declare(strict_types=1);

namespace App\Services\Student;

use App\Repositories\ScheduleRepository;

class StudentScheduleService
{
    private ScheduleRepository $scheduleRepository;

    /**
     * @var array<int, string>
     */
    private array $dayLabels = [
        1 => 'Thứ 2',
        2 => 'Thứ 3',
        3 => 'Thứ 4',
        4 => 'Thứ 5',
        5 => 'Thứ 6',
        6 => 'Thứ 7',
        7 => 'Chủ nhật',
    ];

    public function __construct(ScheduleRepository $scheduleRepository)
    {
        $this->scheduleRepository = $scheduleRepository;
    }

    public function getScheduleData(int $studentId): array
    {
        $classInfo = $this->scheduleRepository->getStudentClass($studentId);
        $currentDay = (int) date('N');
        $scheduleByDay = [];

        if ($classInfo !== null) {
            $scheduleRows = $this->scheduleRepository->getByClass((int) $classInfo['class_id']);
            $scheduleByDay = $this->organizeScheduleByDay($scheduleRows);
        }

        return [
            'classInfo' => $classInfo !== null ? $this->formatClassInfo($classInfo) : null,
            'scheduleByDay' => $scheduleByDay,
            'currentDay' => $currentDay,
            'dayLabels' => $this->dayLabels,
        ];
    }

    private function formatClassInfo(array $row): array
    {
        return [
            'class_id' => (int) ($row['class_id'] ?? 0),
            'class_name' => $row['class_name'] ?? '',
            'grade_level' => $row['grade_level'] ?? null,
            'homeroom_teacher' => $row['homeroom_teacher_name'] ?? null,
        ];
    }

    private function organizeScheduleByDay(array $scheduleRows): array
    {
        $organized = [];
        foreach (range(1, 7) as $day) {
            $organized[$day] = [];
        }

        foreach ($scheduleRows as $row) {
            $dayOfWeek = (int) ($row['day_of_week'] ?? 0);
            if ($dayOfWeek < 1 || $dayOfWeek > 7) {
                continue;
            }

            $organized[$dayOfWeek][] = [
                'schedule_id' => (int) ($row['schedule_id'] ?? 0),
                'class_id' => (int) ($row['class_id'] ?? 0),
                'subject_id' => isset($row['subject_id']) ? (int) $row['subject_id'] : null,
                'teacher_id' => isset($row['teacher_id']) ? (int) $row['teacher_id'] : null,
                'day_of_week' => $dayOfWeek,
                'period' => isset($row['period']) ? (int) $row['period'] : null,
                'start_time' => $row['start_time'] ?? null,
                'end_time' => $row['end_time'] ?? null,
                'room' => $row['room'] ?? null,
                'subject_name' => $row['subject_name'] ?? null,
                'teacher_name' => $row['teacher_name'] ?? null,
            ];
        }

        foreach ($organized as &$items) {
            usort($items, static function (array $a, array $b): int {
                return ($a['period'] ?? 0) <=> ($b['period'] ?? 0);
            });
        }
        unset($items);

        return $organized;
    }
}
