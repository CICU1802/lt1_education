<?php

declare(strict_types=1);

namespace App\Models;

/**
 * @property-read int|null $class_id
 * @property-read string|null $class_name
 * @property-read int|null $teacher_id
 */
class Classroom extends Model
{
	public function id(): ?int
	{
		$id = $this->get('class_id');

		return $id !== null ? (int) $id : null;
	}

	public function name(): ?string
	{
		return $this->get('class_name');
	}

	public function gradeLevel(): ?string
	{
		$grade = $this->get('grade_level');

		return $grade !== null ? (string) $grade : null;
	}

	public function homeroomTeacherId(): ?int
	{
		$teacherId = $this->get('homeroom_teacher_id');

		return $teacherId !== null ? (int) $teacherId : null;
	}

	public function homeroomTeacherName(): ?string
	{
		return $this->get('homeroom_teacher_name');
	}

	public function homeroomTeacherEmail(): ?string
	{
		return $this->get('homeroom_teacher_email');
	}

	public function homeroomTeacherPhone(): ?string
	{
		return $this->get('homeroom_teacher_phone');
	}

	public function studentCount(): int
	{
		return (int) ($this->get('student_count') ?? 0);
	}

	/**
	 * @return list<ClassSubject>
	 */
	public function subjects(): array
	{
		/** @var list<ClassSubject> $subjects */
		$subjects = $this->get('subjects', []);

		return $subjects;
	}

	/**
	 * @param list<ClassSubject> $subjects
	 */
	public function withSubjects(array $subjects): self
	{
		$clone = clone $this;
		$clone->set('subjects', $subjects);

		return $clone;
	}
}
