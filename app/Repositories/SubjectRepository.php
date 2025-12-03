<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;
use RuntimeException;

class SubjectRepository
{
    private PDO $pdo;

    public function __construct(Database $database)
    {
        $pdo = $database->pdo();
        if ($pdo === null) {
            throw new RuntimeException('Database connection is not available.');
        }

        $this->pdo = $pdo;
    }

    public function getById(int $subjectId): ?array
    {
        $sql = 'SELECT * FROM subjects WHERE subject_id = :subject_id LIMIT 1';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':subject_id', $subjectId, PDO::PARAM_INT);
        $stmt->execute();

        $result = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;

        return $result ?: null;
    }

    public function getAll(): array
    {
        $sql = 'SELECT * FROM subjects ORDER BY subject_name ASC';

        $stmt = $this->pdo->query($sql);

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function getByClassId(int $classId): ?array
    {
        $sql = 'SELECT s.*
                FROM subjects s
                INNER JOIN classes c ON s.subject_id = c.subject_id
                WHERE c.class_id = :class_id
                LIMIT 1';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':class_id', $classId, PDO::PARAM_INT);
        $stmt->execute();

        $result = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;

        return $result ?: null;
    }
}
