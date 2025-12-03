<?php

declare(strict_types=1);

namespace App\Repositories\Interfaces;

interface TeacherGradeRepositoryInterface
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public function listGradeColumns(int $teacherId, int $classId): array;

    public function findGradeColumn(int $teacherId, int $columnId): ?array;

    public function createGradeColumn(int $teacherId, array $data): int;

    public function updateGradeColumn(int $teacherId, int $columnId, array $data): bool;

    public function deleteGradeColumn(int $teacherId, int $columnId): bool;

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listStudentsForClass(int $classId): array;

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getGradesForColumn(int $columnId): array;

    /**
     * @param array<int, array{student_id: int, score: float|null, grade_date: string|null}> $grades
     */
    public function upsertGrades(int $columnId, array $grades): void;

    public function createSingleGrade(int $columnId, int $studentId, float $score, string $gradeDate): int;

    public function updateSingleGrade(int $gradeId, float $score, string $gradeDate): bool;

    public function deleteGrade(int $teacherId, int $columnId, int $gradeId): bool;

    public function deleteSingleGrade(int $gradeId): bool;

    /**
     * @return array<int, array<string, mixed>>
     */
    public function relevantSubjectsForClass(int $teacherId, int $classId): array;

    public function getClassContext(int $teacherId, int $classId): ?array;

    public function verifyTeacherOwnsColumn(int $teacherId, int $columnId): bool;

    public function getGradeForStudent(int $columnId, int $studentId): ?array;
}
