<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Models\Dashboard\ActivityLogEntry;
use App\Models\Dashboard\DashboardAnnouncement;
use App\Models\Dashboard\SystemOverviewStats;
use App\Repositories\Interfaces\DashboardRepositoryInterface;

class DashboardService
{
    public function __construct(private DashboardRepositoryInterface $repository)
    {
    }

    public function getOverviewCards(): array
    {
        $stats = $this->repository->getSystemOverview();

        $userBreakdown = sprintf(
            '%d Admin · %d Giáo viên · %d Học sinh',
            $stats->adminCount(),
            $stats->teacherCount(),
            $stats->studentCount()
        );

        return [
            [
                'title' => 'Tổng người dùng',
                'value' => number_format($stats->totalUsers()),
                'description' => $userBreakdown,
            ],
            [
                'title' => 'Lớp học đang quản lý',
                'value' => number_format($stats->classCount()),
                'description' => 'Bao gồm tất cả khối và phân ban',
            ],
            [
                'title' => 'Môn học & tài liệu',
                'value' => number_format($stats->subjectCount()) . ' · ' . number_format($stats->documentCount()),
                'description' => 'Môn học được chuẩn hóa & tài liệu được chia sẻ',
            ],
            [
                'title' => 'Thông báo đang hiển thị',
                'value' => number_format($stats->announcementCount()),
                'description' => 'Thông báo gửi đến các vai trò trong tuần này',
            ],
        ];
    }

    public function getRecentActivityLogs(int $limit = 8): array
    {
        $logs = $this->repository->getRecentActivityLogs($limit);

    return array_map([$this, 'formatActivityLog'], $logs);
    }

    public function getRecentAnnouncements(int $limit = 3): array
    {
        $announcements = $this->repository->getLatestAnnouncements($limit);

    return array_map([$this, 'formatAnnouncement'], $announcements);
    }

    private function formatActivityLog(ActivityLogEntry $entry): array
    {
        return [
            'log_id' => $entry->id(),
            'action' => $entry->action(),
            'details' => $entry->details(),
            'timestamp' => $entry->timestampRaw(),
            'full_name' => $entry->actorName(),
            'role_id' => $entry->roleId(),
            'role_name' => $entry->roleName(),
        ];
    }

    private function formatAnnouncement(DashboardAnnouncement $announcement): array
    {
        return [
            'announcement_id' => $announcement->id(),
            'title' => $announcement->title(),
            'content' => $announcement->content(),
            'target_role' => $announcement->targetRole(),
            'created_at' => $announcement->createdAtRaw(),
            'full_name' => $announcement->authorName(),
        ];
    }
}
