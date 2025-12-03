<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Core\App;
use App\Core\Controller;
use App\Core\Session;
use App\Services\Admin\ScheduleService;

class ScheduleController extends Controller
{
    private ScheduleService $service;

    public function __construct(?ScheduleService $service = null)
    {
        parent::__construct();

        $this->service = $service ?? App::get(ScheduleService::class);
    }

    public function index(): void
    {
        $this->addCss('css/admin/schedules.css');
        $this->addCssArray([
            'css/calendar-view.css',
        ]);
        $this->addScriptArray([
            'js/admin/schedule-builder.js',
            'js/drag-drop.js',
        ]);

        $filters = $this->service->prepareFilters($_GET ?? []);

        $formMode = Session::flash('schedule_form_mode');
        $formOldRaw = Session::flash('schedule_form_old') ?? [];
        $formErrors = Session::flash('schedule_form_errors') ?? [];
        $formOld = $this->normalizeFormState($formOldRaw);

        $selectedClassId = isset($formOld['class_id']) && $formOld['class_id'] !== ''
            ? $this->sanitizeId($formOld['class_id'])
            : null;
        $selectedSubjectId = isset($formOld['subject_id']) && $formOld['subject_id'] !== ''
            ? $this->sanitizeId($formOld['subject_id'])
            : null;

        $subjectOptions = $this->service->getSubjectOptions($selectedClassId);
        $teacherOptions = $this->service->getTeacherOptions($selectedClassId, $selectedSubjectId);

        $data = [
            'pageTitle' => 'Quản lý thời khóa biểu',
            'currentUser' => Session::get('user'),
            'success' => Session::flash('success'),
            'errors' => Session::flash('errors') ?? [],
            'schedules' => $this->service->listSchedules($filters),
            'classOptions' => $this->service->getClassOptions(),
            'dayOptions' => $this->service->getDayOptions(),
            'filters' => $filters,
            'formState' => [
                'mode' => $formMode,
                'old' => $formOld,
                'errors' => $formErrors,
                'subjectOptions' => $subjectOptions,
                'teacherOptions' => $teacherOptions,
            ],
        ];

        $this->render('admin/schedules/index', $data);
    }

    public function create(): void
    {
        $filters = $this->service->prepareFilters($_GET ?? []);

        $old = Session::flash('schedule_form_old') ?? [];
        if (!isset($old['class_id']) && $filters['class'] !== null) {
            $old['class_id'] = $filters['class'];
        }
        if (!isset($old['day_of_week']) && $filters['day'] !== null) {
            $old['day_of_week'] = $filters['day'];
        }

        Session::flash('schedule_form_mode', 'create');
        Session::flash('schedule_form_old', $old);
        Session::flash('schedule_form_errors', Session::flash('errors') ?? []);

        $this->redirectToIndex($filters);
    }

    public function store(): void
    {
        $this->ensurePostRequest('admin/schedules');

        $input = $_POST;
        $result = $this->service->createSchedule($input);

        $redirectFilters = $this->filtersFromRedirectInput($input);

        if (!$result['success']) {
            Session::flash('schedule_form_mode', 'create');
            Session::flash('schedule_form_errors', $result['errors']);
            Session::flash('schedule_form_old', $result['data'] ?? $input);
            $this->redirectToIndex($redirectFilters);
        }

        Session::flash('success', 'Đã tạo lịch học mới.');
        $this->redirectToIndex($redirectFilters);
    }

    public function edit(): void
    {
        $filters = $this->service->prepareFilters($_GET ?? []);
        $id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
        if ($id <= 0) {
            Session::flash('errors', ['Không xác định được lịch học cần chỉnh sửa.']);
            $this->redirectToIndex($filters);
        }

        $schedule = $this->service->getSchedule($id);
        if ($schedule === null) {
            Session::flash('errors', ['Lịch học không tồn tại.']);
            $this->redirectToIndex($filters);
        }

        $old = [
            'id' => $schedule['id'],
            'class_id' => $schedule['class_id'],
            'subject_id' => $schedule['subject_id'],
            'teacher_id' => $schedule['teacher_id'],
            'day_of_week' => $schedule['day'],
            'start_time' => $schedule['start_time'],
            'end_time' => $schedule['end_time'],
        ];

        Session::flash('schedule_form_mode', 'edit');
        Session::flash('schedule_form_old', $old);
        Session::flash('schedule_form_errors', Session::flash('errors') ?? []);

        $this->redirectToIndex($filters);
    }

    public function options(): void
    {
        $classId = $this->sanitizeId($_GET['class_id'] ?? null);
        $subjectId = $this->sanitizeId($_GET['subject_id'] ?? null);

        try {
            $subjects = $this->service->getSubjectOptions($classId);
            $teachers = $this->service->getTeacherOptions($classId, $subjectId);
        } catch (\Throwable) {
            $this->respondJson([
                'success' => false,
                'message' => 'Không thể tải dữ liệu thời khóa biểu. Vui lòng thử lại.',
            ], 500);
        }

        $this->respondJson([
            'success' => true,
            'subjects' => $subjects,
            'teachers' => $teachers,
        ]);
    }

    public function update(): void
    {
        $this->ensurePostRequest('admin/schedules');

        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            Session::flash('errors', ['Thiếu mã lịch học cần cập nhật.']);
            $this->redirectToIndex($this->filtersFromRedirectInput($_POST));
        }

        $input = $_POST;
        $result = $this->service->updateSchedule($id, $input);

        $redirectFilters = $this->filtersFromRedirectInput($input);

        if (!$result['success']) {
            $old = $result['data'] ?? $input;
            $old['id'] = $id;
            Session::flash('schedule_form_mode', 'edit');
            Session::flash('schedule_form_errors', $result['errors']);
            Session::flash('schedule_form_old', $old);
            $this->redirectToIndex($redirectFilters);
        }

        Session::flash('success', 'Đã cập nhật lịch học.');
        $this->redirectToIndex($redirectFilters);
    }

    public function destroy(): void
    {
        $this->ensurePostRequest('admin/schedules');

        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            Session::flash('errors', ['Thiếu mã lịch học cần xóa.']);
            $this->redirectToIndex($this->filtersFromRedirectInput($_POST));
        }

        $result = $this->service->deleteSchedule($id);
        if ($result['success']) {
            Session::flash('success', 'Đã xóa lịch học khỏi hệ thống.');
        } else {
            Session::flash('errors', ['Không thể xóa lịch học.']);
        }

        $this->redirectToIndex($this->filtersFromRedirectInput($_POST));
    }

    private function ensurePostRequest(string $fallback): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            header('Location: ' . url_for($fallback));
            exit;
        }
    }

    /**
     * @param array{class: ?int, day: ?string, search: ?string} $filters
     */
    private function redirectToIndex(array $filters = []): void
    {
        $baseUrl = url_for('admin/schedules');
        $query = $this->buildIndexQuery($filters);
        header('Location: ' . $baseUrl . ($query !== '' ? '?' . $query : ''));
        exit;
    }

    /**
     * @param array{class: ?int, day: ?string, search: ?string} $filters
     */
    private function buildIndexQuery(array $filters): string
    {
        $query = [];

        $classId = $this->sanitizeId($filters['class'] ?? null);
        if ($classId !== null) {
            $query['class'] = $classId;
        }

        $day = $this->sanitizeDay($filters['day'] ?? null);
        if ($day !== null) {
            $query['day'] = $day;
        }

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $query['search'] = $search;
        }

        return http_build_query($query);
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    private function normalizeFormState(array $input): array
    {
        if ($input === []) {
            return [];
        }

        $old = $input;

        if (isset($old['start_time_raw']) && $old['start_time_raw'] !== '') {
            $old['start_time'] = $old['start_time_raw'];
        } elseif (isset($old['start_time']) && $old['start_time'] !== '') {
            $old['start_time'] = $this->trimTime($old['start_time']);
        }

        if (isset($old['end_time_raw']) && $old['end_time_raw'] !== '') {
            $old['end_time'] = $old['end_time_raw'];
        } elseif (isset($old['end_time']) && $old['end_time'] !== '') {
            $old['end_time'] = $this->trimTime($old['end_time']);
        }

        if (!isset($old['day_of_week']) && isset($old['day'])) {
            $old['day_of_week'] = $old['day'];
        }

        foreach (['class_id', 'subject_id', 'teacher_id', 'id'] as $field) {
            if (isset($old[$field]) && $old[$field] !== null && $old[$field] !== '') {
                $old[$field] = (string) (int) $old[$field];
            } else {
                $old[$field] = '';
            }
        }

        if (isset($old['day_of_week']) && $old['day_of_week'] !== null) {
            $old['day_of_week'] = (string) $old['day_of_week'];
        }

        if (isset($old['start_time'])) {
            $old['start_time'] = $this->trimTime($old['start_time']);
        }

        if (isset($old['end_time'])) {
            $old['end_time'] = $this->trimTime($old['end_time']);
        }

        return $old;
    }

    private function trimTime(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        $stringValue = (string) $value;

        if (preg_match('/^\d{1,2}:\d{2}$/', $stringValue) === 1) {
            return $stringValue;
        }

        if (preg_match('/^(\d{1,2}:\d{2}):(\d{2})$/', $stringValue, $matches) === 1) {
            return $matches[1];
        }

        $date = date_create_from_format('H:i:s', $stringValue);
        if ($date !== false) {
            return $date->format('H:i');
        }

        $fallback = date_create_from_format('H:i', $stringValue);
        if ($fallback !== false) {
            return $fallback->format('H:i');
        }

        return $stringValue;
    }

    /**
     * @param array<string, mixed> $input
     * @return array{class: ?int, day: ?string, search: ?string}
     */
    private function filtersFromRedirectInput(array $input): array
    {
        $class = $this->sanitizeId($input['redirect_class'] ?? null);
        $day = $this->sanitizeDay($input['redirect_day'] ?? null);
        $search = trim((string) ($input['redirect_search'] ?? ''));

        return [
            'class' => $class,
            'day' => $day,
            'search' => $search !== '' ? $search : null,
        ];
    }

    private function respondJson(array $payload, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE);
        exit;
    }

    private function sanitizeId(mixed $value): ?int
    {
        if ($value === null || $value === '' || !is_numeric($value)) {
            return null;
        }

        $id = (int) $value;

        return $id > 0 ? $id : null;
    }

    private function sanitizeDay(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $value = strtolower(trim((string) $value));
        foreach (array_keys($this->service->getDayOptions()) as $day) {
            if (strtolower($day) === $value) {
                return $day;
            }
        }

        return null;
    }
}
