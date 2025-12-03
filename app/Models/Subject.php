<?php

declare(strict_types=1);

namespace App\Models;

/**
 * @property-read int|null $subject_id
 * @property-read string|null $subject_name
 */
class Subject extends Model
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

	public function teacherCount(): int
	{
		return (int) ($this->get('teacher_count') ?? 0);
	}

	/**
	 * @return list<string>
	 */
	public function teacherNames(): array
	{
		$raw = (string) ($this->get('teacher_names') ?? '');

		if ($raw === '') {
			return [];
		}

		$names = array_map('trim', explode(', ', $raw));

		return array_values(array_filter($names, static fn (string $name): bool => $name !== ''));
	}

	/**
	 * @return list<int>
	 */
	public function teacherIds(): array
	{
		$raw = (string) ($this->get('teacher_ids') ?? '');

		if ($raw === '') {
			return [];
		}

		$ids = array_map('intval', explode(',', $raw));
		$ids = array_filter($ids, static fn (int $id): bool => $id > 0);

		return array_values(array_unique($ids));
	}
}
