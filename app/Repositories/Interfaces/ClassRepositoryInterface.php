<?php

declare(strict_types=1);

namespace App\Repositories\Interfaces;

use App\Models\ClassStudent;
use App\Models\ClassSubject;
use App\Models\Classroom;
use App\Models\User;

interface ClassRepositoryInterface
{
    public function countClasses(?string $gradeLevel = null, ?string $search = null): int;

    /**
     * @return list<Classroom>
     */
    public function listClasses(?string $gradeLevel = null, ?string $search = null, ?int $limit = null, ?int $offset = null): array;

    public function find(int $id): ?Classroom;

    public function create(array $data): int;

    public function update(int $id, array $data): bool;

    public function delete(int $id): bool;

    /**
     * @return list<User>
     */
    public function fetchTeacherOptions(): array;

    public function teacherExists(int $userId): bool;

    public function studentExists(int $userId): bool;

    public function fetchGradeLevels(): array;

    public function getClassDetails(int $classId): ?Classroom;

    public function countClassStudents(int $classId, ?string $search = null): int;

    /**
     * @return list<ClassStudent>
     */
    public function listClassStudents(int $classId, ?string $search = null, ?int $limit = null, ?int $offset = null): array;

    /**
     * @return list<User>
     */
    public function fetchAvailableStudents(int $classId, ?string $search = null, int $limit = 50): array;

    public function enrollStudent(int $classId, int $studentId): bool;

    public function unenrollStudent(int $classId, int $studentId): bool;

    /**
     * @return list<ClassSubject>
     */
    public function fetchClassSubjectsWithTeachers(int $classId): array;
}
