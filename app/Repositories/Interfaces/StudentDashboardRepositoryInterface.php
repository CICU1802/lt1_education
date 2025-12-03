<?php

declare(strict_types=1);

namespace App\Repositories\Interfaces;

interface StudentDashboardRepositoryInterface
{
    public function getStudentInfo(int $studentId): ?array;

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getClassmates(int $classId, int $excludeStudentId, int $limit = 5): array;

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getClassSchedule(int $classId): array;

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getRecentDocuments(int $classId, int $limit = 5): array;

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getDocumentsForClass(int $classId, ?int $subjectId = null, int $limit = 50, int $offset = 0, ?string $search = null): array;

    public function countDocumentsForClass(int $classId, ?int $subjectId = null, ?string $search = null): int;

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getDocumentSubjectSummary(int $classId, ?int $subjectId = null, ?string $search = null, int $limit = 5): array;

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getClassSubjects(int $classId): array;

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getAnnouncements(int $limit = 3): array;

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getGradeColumnsAndGrades(int $studentId): array;

    public function updateStudentProfile(int $studentId, array $fields): bool;

    public function emailExistsForAnotherUser(string $email, int $excludeUserId): bool;

    public function getAttendanceSummary(int $studentId, string $startDate, string $endDate): array;

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getAttendanceTimeline(int $studentId, string $startDate, string $endDate): array;
}
