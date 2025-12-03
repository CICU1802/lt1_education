<?php

declare(strict_types=1);

namespace App\Models;

/**
 * @property-read int|null $user_id
 * @property-read string|null $full_name
 * @property-read string|null $email
 * @property-read string|null $role_name
 */
class User extends Model
{
	public function id(): ?int
	{
		$id = $this->get('user_id');

		return $id !== null ? (int) $id : null;
	}

	public function username(): ?string
	{
		return $this->get('username');
	}

	public function fullName(): ?string
	{
		return $this->get('full_name');
	}

	public function email(): ?string
	{
		return $this->get('email');
	}

	public function phoneNumber(): ?string
	{
		return $this->get('phone_number');
	}

	public function roleId(): ?int
	{
		$roleId = $this->get('role_id');

		return $roleId !== null ? (int) $roleId : null;
	}

	public function roleName(): ?string
	{
		return $this->get('role_name');
	}

	public function roleSlug(): string
	{
		$roleName = (string) ($this->roleName() ?? '');
		$slug = strtolower(trim($roleName));

		return match ($slug) {
			'teacher' => 'teacher',
			'student' => 'student',
			default => str_replace(' ', '_', $slug ?: 'teacher'),
		};
	}

	public function dateOfBirth(): ?string
	{
		return $this->get('date_of_birth');
	}

	public function address(): ?string
	{
		return $this->get('address');
	}

	public function createdAt(): ?string
	{
		return $this->get('created_at');
	}
}
