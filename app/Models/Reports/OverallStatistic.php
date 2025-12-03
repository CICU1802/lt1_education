<?php

declare(strict_types=1);

namespace App\Models\Reports;

use App\Models\Model;

class OverallStatistic extends Model
{
    public function totalStudents(): int
    {
        return (int) ($this->get('total_students') ?? 0);
    }

    public function totalTeachers(): int
    {
        return (int) ($this->get('total_teachers') ?? 0);
    }

    public function totalClasses(): int
    {
        return (int) ($this->get('total_classes') ?? 0);
    }

    public function totalSubjects(): int
    {
        return (int) ($this->get('total_subjects') ?? 0);
    }

    public function totalDocuments(): int
    {
        return (int) ($this->get('total_documents') ?? 0);
    }

    public function overallAverageGrade(): float
    {
        return (float) ($this->get('overall_average_grade') ?? 0);
    }

    public function totalPresentAttendances(): int
    {
        return (int) ($this->get('total_present') ?? 0);
    }

    public function totalAttendanceRecords(): int
    {
        return (int) ($this->get('total_attendance_records') ?? 0);
    }

    public function overallAttendanceRate(): float
    {
        return (float) ($this->get('overall_attendance_rate') ?? 0);
    }
}
