<?php

declare(strict_types=1);

namespace App\Repositories\Interfaces;

use App\Models\User;

interface UserRepositoryInterface
{
    /**
     * @return list<User>
     */
    public function listUsers(?int $roleId = null, ?string $search = null, ?int $limit = null, ?int $offset = null): array;

    public function countUsers(?int $roleId = null, ?string $search = null): int;

    public function find(int $id): ?User;

    public function findByUsername(string $username, ?int $excludeId = null): ?User;

    public function findByEmail(string $email, ?int $excludeId = null): ?User;

    public function create(array $data): int;

    public function update(int $id, array $data): bool;

    public function delete(int $id): bool;

    public function fetchRoleOptions(): array;
}
