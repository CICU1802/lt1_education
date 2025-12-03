<?php

declare(strict_types=1);

namespace App\Repositories\Interfaces;

interface TeacherDashboardRepositoryInterface
{
    public function countAssignedClasses(int $teacherId): int;

    public function countAssignedSubjects(int $teacherId): int;

    public function countStudentsForTeacher(int $teacherId): int;

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getSchedulesForTeacher(int $teacherId): array;

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getAssignedClasses(int $teacherId): array;

    /**
     * @param array<int> $classIds
     * @return array<int, array<string, int>>
     */
    public function getAttendanceSummaryForClasses(int $teacherId, array $classIds, string $startDate, string $endDate): array;

    public function getClassOverview(int $teacherId, int $classId): ?array;

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getClassSubjects(int $teacherId, int $classId): array;

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getClassSchedule(int $teacherId, int $classId): array;

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getClassStudents(int $classId): array;

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getClassDocuments(int $teacherId, int $classId, int $limit = 5): array;

    public function getAttendanceSummaryForClass(int $teacherId, int $classId, string $startDate, string $endDate): array;

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getFlaggedStudentsForClass(int $teacherId, int $classId, string $startDate, string $endDate, int $limit = 5): array;

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getTeacherAnnouncements(int $limit = 3): array;
}
