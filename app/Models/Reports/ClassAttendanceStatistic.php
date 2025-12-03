<?php

declare(strict_types=1);

namespace App\Models\Reports;

use App\Models\Model;

class ClassAttendanceStatistic extends Model
{
    public function classId(): ?int
    {
        $value = $this->get('class_id');

        return $value !== null ? (int) $value : null;
    }

    public function className(): ?string
    {
        return $this->get('class_name');
    }

    public function totalStudents(): int
    {
        return (int) ($this->get('total_students') ?? 0);
    }

    public function totalSessions(): int
    {
        return (int) ($this->get('total_sessions') ?? 0);
    }

    public function presentCount(): int
    {
        return (int) ($this->get('present_count') ?? 0);
    }

    public function absentCount(): int
    {
        return (int) ($this->get('absent_count') ?? 0);
    }

    public function lateCount(): int
    {
        return (int) ($this->get('late_count') ?? 0);
    }

    public function excusedCount(): int
    {
        return (int) ($this->get('excused_count') ?? 0);
    }

    public function attendanceRate(): float
    {
        return (float) ($this->get('attendance_rate') ?? 0);
    }
}
