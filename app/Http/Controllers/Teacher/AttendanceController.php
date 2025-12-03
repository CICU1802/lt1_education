<?php

declare(strict_types=1);

namespace App\Http\Controllers\Teacher;

use App\Core\App;
use App\Core\Controller;
use App\Core\Session;
use App\Services\Teacher\TeacherAttendanceService;

class AttendanceController extends Controller
{
    private TeacherAttendanceService $service;

    public function __construct(?TeacherAttendanceService $service = null)
    {
        parent::__construct();

        if ($service === null) {
            $service = App::get(TeacherAttendanceService::class);
        }

        $this->service = $service;
    }

    public function index(): void
    {



        $user = Session::get('user');
        if ($user === null) {
            $this->redirectToLogin();
        }

        $classId = isset($_GET['class_id']) ? (int) $_GET['class_id'] : 0;
        if ($classId <= 0) {
            Session::flash('errors', ['Thiếu thông tin lớp học.']);
            $this->redirectToClasses();
        }

        $teacherId = (int) ($user['user_id'] ?? 0);
        $overview = $this->service->getOverview($teacherId, $classId);
        if (($overview['context'] ?? null) === null) {
            Session::flash('errors', ['Bạn không có quyền truy cập lớp học này.']);
            $this->redirectToClasses();
        }

        $subjects = $overview['subjects'];
        $selectedSubjectId = isset($_GET['subject_id']) ? (int) $_GET['subject_id'] : 0;
        if ($selectedSubjectId <= 0 && $subjects !== []) {
            $selectedSubjectId = (int) $subjects[0]['subject_id'];
        }

        $date = isset($_GET['date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $_GET['date'])
            ? (string) $_GET['date']
            : date('Y-m-d');

        $sheet = null;
        if ($selectedSubjectId > 0) {
            try {
                $sheet = $this->service->getDailySheet($teacherId, $classId, $selectedSubjectId, $date);
            } catch (RuntimeException $e) {
                Session::flash('errors', [$e->getMessage()]);
                $this->redirectToClasses();
            }
        }

        $data = [
            'pageTitle' => 'Điểm danh lớp học',
            'currentUser' => $user,
            'success' => Session::flash('success'),
            'errors' => Session::flash('errors') ?? [],
            'classId' => $classId,
            'classContext' => $overview['context'],
            'subjects' => $subjects,
            'selectedSubjectId' => $selectedSubjectId,
            'date' => $date,
            'sheet' => $sheet,
            'statuses' => TeacherAttendanceService::STATUSES,
        ];

        $this->render('teacher/attendance/index', $data);
    }

    public function report(): void
    {
        $user = Session::get('user');
        if ($user === null) {
            $this->redirectToLogin();
        }

        $classId = isset($_GET['class_id']) ? (int) $_GET['class_id'] : 0;
        if ($classId <= 0) {
            Session::flash('errors', ['Thiếu thông tin lớp học.']);
            $this->redirectToClasses();
        }

        $teacherId = (int) ($user['user_id'] ?? 0);
        $overview = $this->service->getOverview($teacherId, $classId);
        if (($overview['context'] ?? null) === null) {
            Session::flash('errors', ['Bạn không có quyền truy cập lớp học này.']);
            $this->redirectToClasses();
        }

        $subjects = $overview['subjects'];
        $selectedSubjectId = isset($_GET['subject_id']) ? (int) $_GET['subject_id'] : 0;
        if ($selectedSubjectId <= 0 && $subjects !== []) {
            $selectedSubjectId = (int) $subjects[0]['subject_id'];
        }

        $startDateParam = $_GET['start_date'] ?? null;
        $endDateParam = $_GET['end_date'] ?? null;

        $report = null;
        if ($selectedSubjectId > 0) {
            try {
                $report = $this->service->getReport($teacherId, $classId, $selectedSubjectId, [
                    'start_date' => $startDateParam,
                    'end_date' => $endDateParam,
                ]);
            } catch (RuntimeException $e) {
                Session::flash('errors', [$e->getMessage()]);
                $this->redirectToClasses();
            }
        }

        $range = $report['range'] ?? ['start' => $startDateParam, 'end' => $endDateParam];
        $exportQuery = http_build_query([
            'class_id' => $classId,
            'subject_id' => $selectedSubjectId,
            'start_date' => $range['start'] ?? null,
            'end_date' => $range['end'] ?? null,
        ]);

        $data = [
            'pageTitle' => 'Báo cáo chuyên cần',
            'currentUser' => $user,
            'success' => Session::flash('success'),
            'errors' => Session::flash('errors') ?? [],
            'classId' => $classId,
            'classContext' => $overview['context'],
            'subjects' => $subjects,
            'selectedSubjectId' => $selectedSubjectId,
            'report' => $report,
            'exportUrl' => url_for('teacher/attendance/export') . ($exportQuery ? ('?' . $exportQuery) : ''),
        ];

        $this->render('teacher/attendance/report', $data);
    }

    public function export(): void
    {
        $user = Session::get('user');
        if ($user === null) {
            $this->redirectToLogin();
        }

        $classId = isset($_GET['class_id']) ? (int) $_GET['class_id'] : 0;
        $subjectId = isset($_GET['subject_id']) ? (int) $_GET['subject_id'] : 0;

        if ($classId <= 0 || $subjectId <= 0) {
            Session::flash('errors', ['Thiếu thông tin để xuất báo cáo']);
            $this->redirectWithQuery('teacher/attendance', ['class_id' => $classId > 0 ? $classId : null]);
        }

        $teacherId = (int) ($user['user_id'] ?? 0);

        try {
            $payload = $this->service->generateCsvPayload($teacherId, $classId, $subjectId, $_GET);
        } catch (RuntimeException $e) {
            Session::flash('errors', [$e->getMessage()]);
            $this->redirectWithQuery('teacher/attendance', ['class_id' => $classId]);
        }

        $csvLines = [];
        $csvLines[] = implode(',', $this->escapeCsvRow($payload['headers']));
        foreach ($payload['rows'] as $row) {
            $csvLines[] = implode(',', $this->escapeCsvRow([
                $row['attendance_date'],
                $row['full_name'],
                $row['email'],
                $row['status'],
            ]));
        }

        $filename = $payload['filename'] ?? 'bao-cao-chuyen-can.csv';

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        echo implode("\r\n", $csvLines);
        exit;
    }

    public function save(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->respondJson(['success' => false, 'message' => 'Phương thức không hợp lệ.'], 405);
            return;
        }

        $user = Session::get('user');
        if ($user === null) {
            $this->respondJson(['success' => false, 'message' => 'Vui lòng đăng nhập lại.'], 401);
            return;
        }

        $input = $this->resolveRequestBody();

        $classId = (int) ($input['class_id'] ?? 0);
        $subjectId = (int) ($input['subject_id'] ?? 0);
        $date = isset($input['date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $input['date'])
            ? (string) $input['date']
            : date('Y-m-d');

        if ($classId <= 0 || $subjectId <= 0) {
            $this->respondJson(['success' => false, 'message' => 'Thiếu thông tin lớp học hoặc môn học.'], 422);
            return;
        }

        $teacherId = (int) ($user['user_id'] ?? 0);

        try {
            $sheet = $this->service->saveDailySheet($teacherId, $classId, $subjectId, $date, $input);
            $this->respondJson([
                'success' => true,
                'sheet' => $sheet,
                'message' => 'Đã lưu điểm danh cho lớp.',
            ]);
        } catch (RuntimeException $e) {
            $this->respondJson([
                'success' => false,
                'message' => $e->getMessage(),
            ], 403);
        }
    }

    private function redirectToClasses(): void
    {
        header('Location: ' . url_for('teacher/classes'));
        exit;
    }

    private function redirectToLogin(): void
    {
        header('Location: ' . url_for('login'));
        exit;
    }

    private function redirectWithQuery(string $route, array $params = []): void
    {
        $filtered = array_filter($params, static fn($value) => $value !== null && $value !== '');
        $query = $filtered ? ('?' . http_build_query($filtered)) : '';
        header('Location: ' . url_for($route) . $query);
        exit;
    }

    private function respondJson(array $payload, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE);
        exit;
    }

    private function resolveRequestBody(): array
    {
        $contentType = $_SERVER['CONTENT_TYPE'] ?? $_SERVER['HTTP_CONTENT_TYPE'] ?? '';
        if (stripos($contentType, 'application/json') !== false) {
            $raw = file_get_contents('php://input');
            $data = json_decode($raw, true);
            return is_array($data) ? $data : [];
        }

        $records = $_POST['records'] ?? [];
        if (is_array($records)) {
            $normalized = [];
            foreach ($records as $studentId => $status) {
                $normalized[] = [
                    'student_id' => (int) $studentId,
                    'status' => $status,
                ];
            }

            return array_merge($_POST, ['records' => $normalized]);
        }

        return $_POST;
    }

    /**
     * @param array<int, string> $fields
     */
    private function escapeCsvRow(array $fields): array
    {
        return array_map(static function ($value): string {
            $string = (string) $value;
            if (preg_match('/[",\n]/', $string)) {
                $quote = chr(34);
                $string = $quote . str_replace($quote, $quote . $quote, $string) . $quote;
            }

            return $string;
        }, $fields);
    }
}
