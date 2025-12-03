<?php

declare(strict_types=1);

namespace App\Repositories\Interfaces;

interface TeacherAttendanceRepositoryInterface
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public function listSubjectsForClass(int $teacherId, int $classId): array;

    public function getClassContext(int $teacherId, int $classId): ?array;

    public function verifyAssignment(int $teacherId, int $classId, int $subjectId): bool;

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listAttendanceRows(int $teacherId, int $classId, int $subjectId, string $date): array;

    /**
     * @param array<int, array{student_id: int, status: string}> $records
     */
    public function saveAttendanceBatch(int $classId, int $subjectId, string $date, array $records): void;

    public function getSummaryForDate(int $classId, int $subjectId, string $date): array;

    /**
     * @return array<int, array<string, mixed>>
     */
    public function summarizeRange(int $classId, int $subjectId, string $startDate, string $endDate): array;

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getDailyCounts(int $classId, int $subjectId, string $startDate, string $endDate): array;

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getStudentTotals(int $classId, int $subjectId, string $startDate, string $endDate): array;

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getDetailedRows(int $classId, int $subjectId, string $startDate, string $endDate): array;

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getStudentAttendanceHistory(int $studentId, int $classId, int $limit = 30): array;
}
