<?php

declare(strict_types=1);

namespace App\Repositories\Interfaces;

interface AnnouncementRepositoryInterface
{
    public function countAll(): int;

    /**
     * @return list<array<string, mixed>>
     */
    public function paginate(int $limit, int $offset): array;

    /**
     * @return array<string, mixed>|null
     */
    public function find(int $id): ?array;

    /**
     * @param array{title:string,content:string,target_role:string,author_id:int} $data
     */
    public function create(array $data): int;

    /**
     * @param array{title:string,content:string,target_role:string} $data
     */
    public function update(int $id, array $data): bool;

    public function delete(int $id): bool;
}
