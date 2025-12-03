<?php

declare(strict_types=1);

namespace App\Models\Reports;

use App\Models\Model;

class StudentPerformance extends Model
{
    public function userId(): ?int
    {
        $value = $this->get('user_id');

        return $value !== null ? (int) $value : null;
    }

    public function fullName(): ?string
    {
        return $this->get('full_name');
    }

    public function email(): ?string
    {
        return $this->get('email');
    }

    public function totalGrades(): int
    {
        return (int) ($this->get('total_grades') ?? 0);
    }

    public function averageGrade(): float
    {
        return (float) ($this->get('average_grade') ?? 0);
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

    public function totalSessions(): int
    {
        return (int) ($this->get('total_sessions') ?? 0);
    }

    public function attendanceRate(): float
    {
        return (float) ($this->get('attendance_rate') ?? 0);
    }
}
