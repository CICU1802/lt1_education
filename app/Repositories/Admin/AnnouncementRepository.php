<?php

declare(strict_types=1);

namespace App\Repositories\Admin;

use App\Core\Database;
use App\Repositories\Interfaces\AnnouncementRepositoryInterface;
use PDO;
use RuntimeException;

class AnnouncementRepository implements AnnouncementRepositoryInterface
{
    private PDO $pdo;

    public function __construct(Database|\Database $database)
    {
        $pdo = $database->pdo();

        if (!$pdo instanceof PDO) {
            throw new RuntimeException('Database connection is not available.');
        }

        $this->pdo = $pdo;
    }

    public function countAll(): int
    {
        $stmt = $this->pdo->query('SELECT COUNT(*) FROM announcements');

        return (int) $stmt->fetchColumn();
    }

    public function paginate(int $limit, int $offset): array
    {
        $sql = 'SELECT a.announcement_id, a.title, a.content, a.target_role, a.author_id, a.created_at, u.full_name
            FROM announcements a
            INNER JOIN users u ON u.user_id = a.author_id
            ORDER BY a.created_at DESC
            LIMIT :limit OFFSET :offset';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        /** @var list<array<string, mixed>> $rows */
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return $rows;
    }

    public function find(int $id): ?array
    {
        $sql = 'SELECT a.announcement_id, a.title, a.content, a.target_role, a.author_id, a.created_at, u.full_name
            FROM announcements a
            INNER JOIN users u ON u.user_id = a.author_id
            WHERE a.announcement_id = :id';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    public function create(array $data): int
    {
        $sql = 'INSERT INTO announcements (title, content, author_id, target_role)
            VALUES (:title, :content, :author_id, :target_role)';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':title', $data['title']);
        $stmt->bindValue(':content', $data['content']);
        $stmt->bindValue(':author_id', $data['author_id'], PDO::PARAM_INT);
        $stmt->bindValue(':target_role', $data['target_role']);
        $stmt->execute();

        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $sql = 'UPDATE announcements
            SET title = :title,
                content = :content,
                target_role = :target_role
            WHERE announcement_id = :id';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':title', $data['title']);
        $stmt->bindValue(':content', $data['content']);
        $stmt->bindValue(':target_role', $data['target_role']);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);

        return $stmt->execute();
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM announcements WHERE announcement_id = :id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);

        return $stmt->execute();
    }
}
