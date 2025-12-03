<?php

declare(strict_types=1);

namespace App\Core;

use PDO;

class Database
{
    protected ?PDO $pdo = null;

    public function __construct(array $config = [])
    {
        if ($config !== []) {
            $this->connect($config);
        }
    }

    public function connect(array $config): void
    {
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $config['host'] ?? '127.0.0.1',
            $config['port'] ?? 3306,
            $config['database'] ?? '',
            $config['charset'] ?? 'utf8mb4'
        );

        $this->pdo = new PDO(
            $dsn,
            $config['username'] ?? null,
            $config['password'] ?? null,
            $config['options'] ?? []
        );

        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $this->pdo->exec("SET NAMES 'utf8mb4' COLLATE 'utf8mb4_unicode_ci'");
        $this->pdo->exec("SET CHARACTER SET utf8mb4");
    }

    public function pdo(): ?PDO
    {
        return $this->pdo;
    }
}
