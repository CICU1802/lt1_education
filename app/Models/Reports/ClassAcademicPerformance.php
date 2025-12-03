<?php

declare(strict_types=1);

namespace App\Models\Reports;

use App\Models\Model;

class ClassAcademicPerformance extends Model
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

    public function subjectId(): ?int
    {
        $value = $this->get('subject_id');

        return $value !== null ? (int) $value : null;
    }

    public function subjectName(): ?string
    {
        return $this->get('subject_name');
    }

    public function totalStudents(): int
    {
        return (int) ($this->get('total_students') ?? 0);
    }

    public function averageGrade(): float
    {
        return (float) ($this->get('average_grade') ?? 0);
    }

    public function minGrade(): float
    {
        return (float) ($this->get('min_grade') ?? 0);
    }

    public function maxGrade(): float
    {
        return (float) ($this->get('max_grade') ?? 0);
    }

    public function excellentCount(): int
    {
        return (int) ($this->get('excellent_count') ?? 0);
    }

    public function goodCount(): int
    {
        return (int) ($this->get('good_count') ?? 0);
    }

    public function averageCount(): int
    {
        return (int) ($this->get('average_count') ?? 0);
    }

    public function belowAverageCount(): int
    {
        return (int) ($this->get('below_average_count') ?? 0);
    }
}
