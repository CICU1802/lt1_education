<?php

declare(strict_types=1);

namespace App\Models\Reports;

use App\Models\Model;

class TeacherQualityStatistic extends Model
{
    public function teacherId(): ?int
    {
        $value = $this->get('teacher_id');

        return $value !== null ? (int) $value : null;
    }

    public function teacherName(): ?string
    {
        return $this->get('teacher_name');
    }

    public function totalClasses(): int
    {
        return (int) ($this->get('total_classes') ?? 0);
    }

    public function totalSubjects(): int
    {
        return (int) ($this->get('total_subjects') ?? 0);
    }

    public function totalStudents(): int
    {
        return (int) ($this->get('total_students') ?? 0);
    }

    public function averageStudentGrade(): float
    {
        return (float) ($this->get('average_student_grade') ?? 0);
    }

    public function classAttendanceRate(): float
    {
        return (float) ($this->get('class_attendance_rate') ?? 0);
    }
}
