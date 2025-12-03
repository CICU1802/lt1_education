<?php

declare(strict_types=1);

namespace App\Repositories\Interfaces;

use App\Models\Dashboard\ActivityLogEntry;
use App\Models\Dashboard\DashboardAnnouncement;
use App\Models\Dashboard\SystemOverviewStats;

interface DashboardRepositoryInterface
{
    public function getSystemOverview(): SystemOverviewStats;

    /**
     * @return list<ActivityLogEntry>
     */
    public function getRecentActivityLogs(int $limit = 10): array;

    /**
     * @return list<DashboardAnnouncement>
     */
    public function getLatestAnnouncements(int $limit = 3): array;
}
