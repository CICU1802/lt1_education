<?php

declare(strict_types=1);

namespace App\Models\Dashboard;

use App\Models\Model;

class SystemOverviewStats extends Model
{
    public function totalUsers(): int
    {
        return (int) ($this->get('total_users') ?? 0);
    }

    public function adminCount(): int
    {
        return (int) ($this->get('admin_count') ?? 0);
    }

    public function teacherCount(): int
    {
        return (int) ($this->get('teacher_count') ?? 0);
    }

    public function studentCount(): int
    {
        return (int) ($this->get('student_count') ?? 0);
    }

    public function classCount(): int
    {
        return (int) ($this->get('class_count') ?? 0);
    }

    public function subjectCount(): int
    {
        return (int) ($this->get('subject_count') ?? 0);
    }

    public function documentCount(): int
    {
        return (int) ($this->get('document_count') ?? 0);
    }

    public function announcementCount(): int
    {
        return (int) ($this->get('announcement_count') ?? 0);
    }
}
