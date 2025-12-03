<?php

declare(strict_types=1);

namespace App\Models;

/**
 * @property-read int|null $student_id
 * @property-read string|null $full_name
 * @property-read string|null $email
 * @property-read string|null $phone_number
 * @property-read string|null $date_of_birth
 * @property-read string|null $address
 * @property-read string|null $created_at
 */
class ClassStudent extends Model
{
    public function id(): ?int
    {
        $id = $this->get('student_id');

        return $id !== null ? (int) $id : null;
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

    public function dateOfBirth(): ?string
    {
        return $this->get('date_of_birth');
    }

    public function address(): ?string
    {
        return $this->get('address');
    }

    public function joinedAt(): ?string
    {
        return $this->get('created_at');
    }
}
