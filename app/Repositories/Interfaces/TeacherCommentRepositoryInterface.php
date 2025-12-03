<?php

declare(strict_types=1);

namespace App\Repositories\Interfaces;

interface TeacherCommentRepositoryInterface
{
    /**
     * @param array<string, mixed> $filters
     * @return array<int, array<string, mixed>>
     */
    public function getAll(array $filters = [], int $limit = 20, int $offset = 0): array;

    /**
     * @param array<string, mixed> $filters
     */
    public function count(array $filters = []): int;

    public function getById(int $commentId): ?array;

    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data): int;

    /**
     * @param array<string, mixed> $data
     */
    public function update(int $commentId, array $data): bool;

    public function delete(int $commentId): bool;

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getByStudent(int $studentId, int $limit = 10): array;

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getByTeacher(int $teacherId, int $limit = 20): array;

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getRecentForStudent(int $studentId, int $limit = 5): array;

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getRecentCommentsForStudent(int $studentId, int $days = 30): array;

    /**
     * @return array<string, string>
     */
    public function getCommentTypes(): array;
}
