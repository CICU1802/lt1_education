<?php

declare(strict_types=1);

namespace App\Models;

/**
 * @property-read int|null $subject_id
 * @property-read string|null $subject_name
 * @property-read string|null $grade_level
 * @property-read int|null $teacher_id
 * @property-read string|null $assigned_teacher_name
 * @property-read string|null $subject_teacher_pool
 */
class ClassSubject extends Model
{
    public function id(): ?int
    {
        $id = $this->get('subject_id');

        return $id !== null ? (int) $id : null;
    }

    public function name(): ?string
    {
        return $this->get('subject_name');
    }

    public function gradeLevel(): ?string
    {
        $grade = $this->get('grade_level');

        return $grade !== null ? (string) $grade : null;
    }

    public function assignedTeacherId(): ?int
    {
        $teacherId = $this->get('teacher_id');

        return $teacherId !== null ? (int) $teacherId : null;
    }

    public function assignedTeacherName(): ?string
    {
        return $this->get('assigned_teacher_name');
    }

    /**
     * @return list<string>
     */
    public function teacherPool(): array
    {
        $raw = (string) ($this->get('subject_teacher_pool') ?? '');
        if ($raw === '') {
            return [];
        }

        $parts = array_map('trim', explode(', ', $raw));

        return array_values(array_filter($parts, static fn (string $name): bool => $name !== ''));
    }
}
