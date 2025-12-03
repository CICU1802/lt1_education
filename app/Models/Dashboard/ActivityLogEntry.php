<?php

declare(strict_types=1);

namespace App\Models\Dashboard;

use App\Models\Model;
use DateTimeImmutable;

class ActivityLogEntry extends Model
{
    public function id(): ?int
    {
        $value = $this->get('log_id');

        return $value !== null ? (int) $value : null;
    }

    public function action(): ?string
    {
        return $this->get('action');
    }

    public function details(): ?string
    {
        return $this->get('details');
    }

    public function timestampRaw(): ?string
    {
        return $this->get('timestamp');
    }

    public function timestamp(): ?DateTimeImmutable
    {
        $value = $this->timestampRaw();
        if ($value === null) {
            return null;
        }

        $date = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $value);

        if ($date === false) {
            return null;
        }

        return $date;
    }

    public function actorName(): ?string
    {
        return $this->get('full_name');
    }

    public function roleId(): ?int
    {
        $value = $this->get('role_id');

        return $value !== null ? (int) $value : null;
    }

    public function roleName(): ?string
    {
        return $this->get('role_name');
    }
}
