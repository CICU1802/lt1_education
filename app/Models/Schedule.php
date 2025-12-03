<?php

declare(strict_types=1);

namespace App\Models;

use DateTimeImmutable;

/**
 * @property-read int|null $schedule_id
 * @property-read int|null $class_id
 * @property-read int|null $subject_id
 * @property-read int|null $teacher_id
 * @property-read string|null $day_of_week
 * @property-read string|null $start_time
 * @property-read string|null $end_time
 * @property-read DateTimeImmutable|null $created_at
 */
class Schedule extends Model
{
	public function id(): ?int
	{
		$id = $this->get('schedule_id');

		return $id !== null ? (int) $id : null;
	}

	public function classId(): ?int
	{
		$classId = $this->get('class_id');

		return $classId !== null ? (int) $classId : null;
	}

	public function className(): ?string
	{
		return $this->get('class_name');
	}

	public function classGrade(): ?string
	{
		return $this->get('class_grade');
	}

	public function subjectId(): ?int
	{
		$subjectId = $this->get('subject_id');

		return $subjectId !== null ? (int) $subjectId : null;
	}

	public function subjectName(): ?string
	{
		return $this->get('subject_name');
	}

	public function subjectGrade(): ?string
	{
		return $this->get('subject_grade');
	}

	public function teacherId(): ?int
	{
		$teacherId = $this->get('teacher_id');

		return $teacherId !== null ? (int) $teacherId : null;
	}

	public function teacherName(): ?string
	{
		return $this->get('teacher_name');
	}

	public function dayOfWeek(): ?string
	{
		return $this->get('day_of_week');
	}

	public function startTime(): ?string
	{
		return $this->get('start_time');
	}

	public function endTime(): ?string
	{
		return $this->get('end_time');
	}

	public function createdAt(): ?DateTimeImmutable
	{
		$createdAt = $this->get('created_at');

		if ($createdAt === null) {
			return null;
		}

		if ($createdAt instanceof DateTimeImmutable) {
			return $createdAt;
		}

		$instance = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', (string) $createdAt);

		return $instance ?: null;
	}
}
