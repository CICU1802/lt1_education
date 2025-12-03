<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Core\App;
use App\Core\Controller;
use App\Core\Session;
use App\Services\Admin\ReportService;
use DateTimeImmutable;

class ReportController extends Controller
{
    private const DEFAULT_TAB = 'overview';
    private const ALLOWED_TABS = ['overview', 'academic', 'attendance', 'teaching', 'grade_distribution'];
    private const ALLOWED_EXPORT_TYPES = ['academic', 'attendance', 'teaching'];

    private ReportService $service;

    public function __construct(?ReportService $service = null)
    {
        parent::__construct();

        $this->service = $service ?? App::get(ReportService::class);
    }

    public function index(): void
    {
        $this->addScript('js/admin/reports.js');

        $currentUser = Session::get('user');

        $currentTab = $this->sanitizeTab($_GET['tab'] ?? self::DEFAULT_TAB);
        $filters = $this->extractFilters($_GET ?? []);

        $overallStats = $this->service->getOverallStatistics();
        $classes = $this->service->getAllClasses();
        $subjects = $this->service->getAllSubjects();
        $teachers = $this->service->getAllTeachers();

        $reportData = [];
        switch ($currentTab) {
            case 'academic':
                $reportData = $this->service->getAcademicPerformanceReport($filters);
                break;
            case 'attendance':
                $reportData = $this->service->getAttendanceReport($filters);
                break;
            case 'teaching':
                $reportData = $this->service->getTeachingQualityReport($filters['teacher_id'] ?? null);
                break;
            case 'grade_distribution':
                $reportData = $this->service->getGradeDistribution($filters);
                break;
        }

        $data = [
            'pageTitle' => 'Báo cáo & Thống kê',
            'currentUser' => $currentUser,
            'overallStats' => $overallStats,
            'classes' => $classes,
            'subjects' => $subjects,
            'teachers' => $teachers,
            'currentTab' => $currentTab,
            'filters' => $filters,
            'reportData' => $reportData,
            'success' => Session::flash('success'),
            'errors' => Session::flash('errors') ?? [],
        ];

        $this->render('admin/reports/index', $data);
    }

    public function export(): void
    {
        $reportType = $this->sanitizeExportType($_GET['type'] ?? 'academic');
        $filters = $this->extractFilters($_GET ?? []);

        $data = [];
        switch ($reportType) {
            case 'academic':
                $result = $this->service->getAcademicPerformanceReport($filters);
                $data = $result['data'] ?? [];
                break;
            case 'attendance':
                $result = $this->service->getAttendanceReport($filters);
                $data = $result['data'] ?? [];
                break;
            case 'teaching':
                $result = $this->service->getTeachingQualityReport($filters['teacher_id'] ?? null);
                $data = $result['data'] ?? [];
                break;
        }

        $filename = 'bao_cao_' . $reportType . '_' . date('Y-m-d_H-i-s') . '.csv';
        $this->service->exportToCSV($reportType, $data, $filename);
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    private function extractFilters(array $input): array
    {
        $filters = [
            'class_id' => $this->sanitizeId($input['class_id'] ?? null),
            'subject_id' => $this->sanitizeId($input['subject_id'] ?? null),
            'teacher_id' => $this->sanitizeId($input['teacher_id'] ?? null),
            'start_date' => $this->sanitizeDate($input['start_date'] ?? null),
            'end_date' => $this->sanitizeDate($input['end_date'] ?? null),
        ];

        return array_filter($filters, static fn ($value) => $value !== null);
    }

    private function sanitizeTab(mixed $value): string
    {
        $tab = is_string($value) ? strtolower(trim($value)) : self::DEFAULT_TAB;

        return in_array($tab, self::ALLOWED_TABS, true) ? $tab : self::DEFAULT_TAB;
    }

    private function sanitizeExportType(mixed $value): string
    {
        $type = is_string($value) ? strtolower(trim($value)) : 'academic';

        return in_array($type, self::ALLOWED_EXPORT_TYPES, true) ? $type : 'academic';
    }

    private function sanitizeId(mixed $value): ?int
    {
        if ($value === null || $value === '' || !is_numeric($value)) {
            return null;
        }

        $intValue = (int) $value;

        return $intValue > 0 ? $intValue : null;
    }

    private function sanitizeDate(mixed $value): ?string
    {
        if (!is_string($value) || trim($value) === '') {
            return null;
        }

        $date = DateTimeImmutable::createFromFormat('Y-m-d', $value);

        return $date !== false ? $date->format('Y-m-d') : null;
    }
}
