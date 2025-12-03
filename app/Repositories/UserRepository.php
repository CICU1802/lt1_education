<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Models\User;
use App\Repositories\Concerns\HydratesModels;
use PDO;
use RuntimeException;

class UserRepository
{
    use HydratesModels;

    private PDO $pdo;

    public function __construct(Database $database)
    {
        $pdo = $database->pdo();

        if ($pdo === null) {
            throw new RuntimeException('Database connection is not available.');
        }

        $this->pdo = $pdo;
    }

    public function findByIdentifier(string $identifier): ?User
    {
        $sql = 'SELECT u.*, r.role_name
                FROM users u
                INNER JOIN roles r ON r.role_id = u.role_id
                WHERE u.username = :username OR u.email = :email
                LIMIT 1';

        $statement = $this->pdo->prepare($sql);
        $statement->bindValue(':username', $identifier);
        $statement->bindValue(':email', $identifier);
        $statement->execute();

        /** @var User|null $user */
        $user = $this->hydrateOne($statement, User::class);

        return $user;
    }

    public function findById(int $id): ?User
    {
        $sql = 'SELECT u.*, r.role_name
                FROM users u
                INNER JOIN roles r ON r.role_id = u.role_id
                WHERE u.user_id = :id
                LIMIT 1';

        $statement = $this->pdo->prepare($sql);
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();

        /** @var User|null $user */
        $user = $this->hydrateOne($statement, User::class);

        return $user;
    }
}
