<?php

declare(strict_types=1);

namespace App\Repositories\Interfaces;

use App\Models\Classroom;
use App\Models\Reports\ClassAcademicPerformance;
use App\Models\Reports\ClassAttendanceStatistic;
use App\Models\Reports\GradeDistributionBucket;
use App\Models\Reports\OverallStatistic;
use App\Models\Reports\StudentPerformance;
use App\Models\Reports\TeacherQualityStatistic;
use App\Models\Subject;
use App\Models\User;

interface ReportRepositoryInterface
{
    /**
     * @return list<ClassAcademicPerformance>
     */
    public function getAcademicPerformanceByClass(?int $classId = null, ?int $subjectId = null): array;

    /**
     * @return list<ClassAttendanceStatistic>
     */
    public function getAttendanceStatistics(?int $classId = null, ?string $startDate = null, ?string $endDate = null): array;

    /**
     * @return list<TeacherQualityStatistic>
     */
    public function getTeachingQualityReport(?int $teacherId = null): array;

    /**
     * @return list<StudentPerformance>
     */
    public function getStudentPerformanceByClass(int $classId): array;

    public function getOverallStatistics(): OverallStatistic;

    /**
     * @return list<GradeDistributionBucket>
     */
    public function getGradeDistribution(?int $classId = null, ?int $subjectId = null): array;

    /**
     * @return list<Classroom>
     */
    public function getAllClasses(): array;

    /**
     * @return list<Subject>
     */
    public function getAllSubjects(): array;

    /**
     * @return list<User>
     */
    public function getAllTeachers(): array;
}
