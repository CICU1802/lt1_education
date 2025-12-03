<?php

declare(strict_types=1);

namespace App\Repositories\Interfaces;

use App\Models\Subject;
use App\Models\User;

interface SubjectRepositoryInterface
{
    public function countSubjects(?string $gradeLevel = null, ?string $search = null): int;

    /**
     * @return list<Subject>
     */
    public function listSubjects(?string $gradeLevel = null, ?string $search = null, ?int $limit = null, ?int $offset = null): array;

    public function find(int $id): ?Subject;

    public function findByName(string $name, ?int $excludeId = null): ?Subject;

    public function create(array $data): int;

    public function update(int $id, array $data): bool;

    public function delete(int $id): bool;

    public function fetchGradeLevels(): array;

    /**
     * @return list<User>
     */
    public function fetchTeacherOptions(): array;

    public function filterValidTeacherIds(array $teacherIds): array;

    public function getAssignedTeacherIds(int $subjectId): array;

    public function syncSubjectTeachers(int $subjectId, array $teacherIds): void;
}
