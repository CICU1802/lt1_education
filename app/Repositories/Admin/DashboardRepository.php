<?php

declare(strict_types=1);

namespace App\Repositories\Admin;

use App\Core\Database;
use App\Models\Dashboard\ActivityLogEntry;
use App\Models\Dashboard\DashboardAnnouncement;
use App\Models\Dashboard\SystemOverviewStats;
use App\Repositories\Concerns\HydratesModels;
use App\Repositories\Interfaces\DashboardRepositoryInterface;
use PDO;
use PDOStatement;
use RuntimeException;

class DashboardRepository implements DashboardRepositoryInterface
{
    use HydratesModels;

    private PDO $pdo;

    public function __construct(Database|\Database $database)
    {
        $pdo = $database->pdo();

        if (!$pdo instanceof PDO) {
            throw new RuntimeException('Database connection is not available.');
        }

        $this->pdo = $pdo;
    }

    public function getSystemOverview(): SystemOverviewStats
    {
        $stmt = $this->pdo->query(
            'SELECT
                COUNT(*) AS total_users,
                SUM(CASE WHEN role_id = 1 THEN 1 ELSE 0 END) AS admin_count,
                SUM(CASE WHEN role_id = 2 THEN 1 ELSE 0 END) AS teacher_count,
                SUM(CASE WHEN role_id = 3 THEN 1 ELSE 0 END) AS student_count
            FROM users'
        );

        $userCounts = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        $payload = [
            'total_users' => (int) ($userCounts['total_users'] ?? 0),
            'admin_count' => (int) ($userCounts['admin_count'] ?? 0),
            'teacher_count' => (int) ($userCounts['teacher_count'] ?? 0),
            'student_count' => (int) ($userCounts['student_count'] ?? 0),
            'class_count' => $this->scalar('SELECT COUNT(*) FROM classes'),
            'subject_count' => $this->scalar('SELECT COUNT(*) FROM subjects'),
            'document_count' => $this->scalar('SELECT COUNT(*) FROM documents'),
            'announcement_count' => $this->scalar('SELECT COUNT(*) FROM announcements'),
        ];

        return SystemOverviewStats::fromArray($payload);
    }

    /**
     * @return list<ActivityLogEntry>
     */
    public function getRecentActivityLogs(int $limit = 10): array
    {
        $sql = 'SELECT al.log_id, al.action, al.details, al.timestamp, u.full_name, u.role_id, r.role_name
            FROM activity_logs al
            INNER JOIN users u ON u.user_id = al.user_id
            INNER JOIN roles r ON r.role_id = u.role_id
            ORDER BY al.timestamp DESC
            LIMIT :limit';

        $stmt = $this->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        /** @var list<ActivityLogEntry> $rows */
        $rows = $this->hydrateMany($stmt, ActivityLogEntry::class);

        return $rows;
    }

    /**
     * @return list<DashboardAnnouncement>
     */
    public function getLatestAnnouncements(int $limit = 3): array
    {
        $sql = 'SELECT a.announcement_id, a.title, a.content, a.target_role, a.created_at, u.full_name
            FROM announcements a
            INNER JOIN users u ON u.user_id = a.author_id
            ORDER BY a.created_at DESC
            LIMIT :limit';

        $stmt = $this->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        /** @var list<DashboardAnnouncement> $rows */
        $rows = $this->hydrateMany($stmt, DashboardAnnouncement::class);

        return $rows;
    }

    private function scalar(string $query): int
    {
        $stmt = $this->pdo->query($query);

        return (int) $stmt->fetchColumn();
    }

    private function prepare(string $sql): PDOStatement
    {
        return $this->pdo->prepare($sql);
    }
}
