<?php

declare(strict_types=1);

namespace App\Repositories\Interfaces;

use App\Models\Classroom;
use App\Models\Schedule;
use App\Models\Subject;
use App\Models\User;

interface ScheduleRepositoryInterface
{
    /**
     * @return list<Schedule>
     */
    public function listSchedules(?int $classId = null, ?string $dayOfWeek = null, ?string $search = null): array;

    public function find(int $id): ?Schedule;

    public function create(array $data): int;

    public function update(int $id, array $data): bool;

    public function delete(int $id): bool;

    /**
     * @return list<Classroom>
     */
    public function fetchClassOptions(): array;

    /**
     * @return list<Subject>
     */
    public function fetchSubjectOptions(): array;

    /**
     * @return list<User>
     */
    public function fetchTeacherOptions(): array;

    /**
     * @return list<User>
     */
    public function fetchTeacherOptionsFor(int $classId, int $subjectId): array;

    public function findClass(int $classId): ?Classroom;

    public function classExists(int $classId): bool;

    public function subjectExists(int $subjectId): bool;

    public function teacherExists(int $teacherId): bool;

    public function subjectMatchesClassGrade(int $subjectId, int $classId): bool;

    public function assignmentExists(int $teacherId, int $classId, int $subjectId): bool;

    public function hasClassConflict(int $classId, string $dayOfWeek, string $startTime, string $endTime, ?int $excludeId = null): bool;

    public function hasTeacherConflict(int $teacherId, string $dayOfWeek, string $startTime, string $endTime, ?int $excludeId = null): bool;
}
