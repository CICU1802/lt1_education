<?php

declare(strict_types=1);

namespace App\Models\Dashboard;

use App\Models\Model;
use DateTimeImmutable;

class DashboardAnnouncement extends Model
{
    public function id(): ?int
    {
        $value = $this->get('announcement_id');

        return $value !== null ? (int) $value : null;
    }

    public function title(): ?string
    {
        return $this->get('title');
    }

    public function content(): ?string
    {
        return $this->get('content');
    }

    public function targetRole(): ?string
    {
        return $this->get('target_role');
    }

    public function createdAtRaw(): ?string
    {
        return $this->get('created_at');
    }

    public function createdAt(): ?DateTimeImmutable
    {
        $value = $this->createdAtRaw();
        if ($value === null) {
            return null;
        }

        $date = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $value);

        return $date ?: null;
    }

    public function authorName(): ?string
    {
        return $this->get('full_name');
    }
}
