<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/Repositories/Interfaces/TeacherGradeRepositoryInterface.php';
require_once __DIR__ . '/../app/Services/Teacher/TeacherGradeService.php';
require_once __DIR__ . '/../app/Repositories/Teacher/TeacherGradeRepository.php';

use App\Services\Teacher\TeacherGradeService;
use App\Repositories\Teacher\TeacherGradeRepository as BaseTeacherGradeRepository;

class FakeTeacherGradeRepository extends BaseTeacherGradeRepository
{
    public array $actions = [];
    private bool $ownsColumn;
    private int $nextId;

    public function __construct(bool $ownsColumn = true, int $nextId = 200)
    {
        $this->ownsColumn = $ownsColumn;
        $this->nextId = $nextId;
    }

    public function verifyTeacherOwnsColumn(int $teacherId, int $columnId): bool
    {
        $this->actions[] = ['verifyTeacherOwnsColumn', $teacherId, $columnId];

        return $this->ownsColumn;
    }

    public function deleteSingleGrade(int $gradeId): bool
    {
        $this->actions[] = ['deleteSingleGrade', $gradeId];

        return true;
    }

    public function updateSingleGrade(int $gradeId, float $score, string $gradeDate): bool
    {
        $this->actions[] = ['updateSingleGrade', $gradeId, $score, $gradeDate];

        return true;
    }

    public function createSingleGrade(int $columnId, int $studentId, float $score, string $gradeDate): int
    {
        $this->actions[] = ['createSingleGrade', $columnId, $studentId, $score, $gradeDate];

        return $this->nextId;
    }
}

class TeacherGradeServiceTest
{
    /**
     * @return array<int, array{name: string, passed: bool, message?: string}>
     */
    public function run(): array
    {
        return [
            $this->deniesAccessWhenTeacherHasNoOwnership(),
            $this->updatesExistingGrade(),
            $this->createsGradeWhenMissing(),
        ];
    }

    /**
     * @return array{name: string, passed: bool, message?: string}
     */
    private function deniesAccessWhenTeacherHasNoOwnership(): array
    {
        $repository = new FakeTeacherGradeRepository(false);
        $service = new TeacherGradeService($repository);

        $result = $service->saveGradeAjax(10, 5, 42, 8.5, 321);

        $passed = $result['success'] === false
            && isset($result['message'])
            && str_contains($result['message'], 'Bạn không có quyền');

        return [
            'name' => 'TeacherGradeService::saveGradeAjax denies unauthorized access',
            'passed' => $passed,
            'message' => $passed ? null : 'Expected unauthorized message when teacher lacks column ownership.',
        ];
    }

    /**
     * @return array{name: string, passed: bool, message?: string}
     */
    private function updatesExistingGrade(): array
    {
        $repository = new FakeTeacherGradeRepository(true);
        $service = new TeacherGradeService($repository);

        $result = $service->saveGradeAjax(10, 5, 42, 7.75, 888);

        $updateCall = array_filter($repository->actions, static function (array $action): bool {
            return $action[0] === 'updateSingleGrade';
        });

        $passed = $result['success'] === true
            && ($result['action'] ?? null) === 'updated'
            && $updateCall !== [];

        return [
            'name' => 'TeacherGradeService::saveGradeAjax updates existing grade when ID provided',
            'passed' => $passed,
            'message' => $passed ? null : 'Expected updateSingleGrade to be called and action to equal "updated".',
        ];
    }

    /**
     * @return array{name: string, passed: bool, message?: string}
     */
    private function createsGradeWhenMissing(): array
    {
        $repository = new FakeTeacherGradeRepository(true, 999);
        $service = new TeacherGradeService($repository);

        $result = $service->saveGradeAjax(10, 5, 42, 9.25, null);

        $createCall = array_filter($repository->actions, static function (array $action): bool {
            return $action[0] === 'createSingleGrade';
        });

        $passed = $result['success'] === true
            && ($result['action'] ?? null) === 'created'
            && ($result['grade_id'] ?? null) === 999
            && $createCall !== [];

        return [
            'name' => 'TeacherGradeService::saveGradeAjax creates grade when no grade ID supplied',
            'passed' => $passed,
            'message' => $passed ? null : 'Expected createSingleGrade to be called and new grade_id to match stubbed value.',
        ];
    }
}
