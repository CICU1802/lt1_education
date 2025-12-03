<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Core\App;
use App\Core\Controller;
use App\Core\Session;
use App\Services\Admin\SubjectService;

class SubjectController extends Controller
{
    private SubjectService $service;

    public function __construct(?SubjectService $service = null)
    {
        parent::__construct();

        $this->service = $service ?? App::get(SubjectService::class);
    }

    public function index(): void
    {
        $this->addCss('css/admin/subjects.css');
        $this->addScript('js/admin/subjects-crud.js');

        $grade = $_GET['grade'] ?? 'all';
        $search = trim((string) ($_GET['search'] ?? ''));
        $page = max(1, (int) ($_GET['page'] ?? 1));

        $gradeOptions = $this->service->getGradeOptions();
        $normalizedGrade = $this->normalizeGradeFilterForView($grade, $gradeOptions);

        $subjectsResult = $this->service->listSubjects($normalizedGrade, $search, $page);
        $teacherOptions = $this->service->getTeacherOptions();

        $filters = [
            'grade' => $normalizedGrade ?? 'all',
            'search' => $search,
        ];

        $formMode = Session::flash('form_mode');
        $formOld = Session::flash('form_old') ?? [];
        $formErrors = Session::flash('form_errors') ?? [];

        $data = [
            'pageTitle' => 'Quản lý môn học',
            'currentUser' => Session::get('user'),
            'success' => Session::flash('success'),
            'errors' => Session::flash('errors') ?? [],
            'subjects' => $subjectsResult['data'],
            'gradeOptions' => $gradeOptions,
            'filters' => $filters,
            'pagination' => $subjectsResult['pagination'],
            'teacherOptions' => $teacherOptions,
            'formState' => [
                'mode' => $formMode,
                'old' => $formOld,
                'errors' => $formErrors,
            ],
        ];

        $this->render('admin/subjects/index', $data);
    }

    public function create(): void
    {
        $grade = $_GET['grade'] ?? 'all';
        $old = Session::flash('form_old') ?? [];
        if (!isset($old['grade']) && $this->service->isValidGrade($grade)) {
            $old['grade'] = $grade;
        }

        Session::flash('form_mode', 'create');
        Session::flash('form_old', $old);
        Session::flash('form_errors', Session::flash('errors') ?? []);

        $this->redirectToIndex(['grade' => $grade]);
    }

    public function store(): void
    {
        $this->ensurePostRequest('admin/subjects');

        $input = $_POST;
        $result = $this->service->createSubject($input);

        $redirectGrade = $input['redirect_grade'] ?? ($input['grade'] ?? 'all');
        $redirectSearch = $input['redirect_search'] ?? ($input['search'] ?? '');

        if (!$result['success']) {
            Session::flash('form_mode', 'create');
            Session::flash('form_errors', $result['errors']);
            Session::flash('form_old', $result['data'] ?? $input);
            $this->redirectToIndex([
                'grade' => $redirectGrade,
                'search' => $redirectSearch,
            ]);
        }

        Session::flash('success', 'Đã thêm môn học mới.');
        $this->redirectToIndex([
            'grade' => $redirectGrade,
            'search' => $redirectSearch,
        ]);
    }

    public function edit(): void
    {
        $id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
        if ($id <= 0) {
            Session::flash('errors', ['Không xác định được môn học cần chỉnh sửa.']);
            $this->redirectToIndex();
        }

        $subject = $this->service->getSubject($id);
        if ($subject === null) {
            Session::flash('errors', ['Môn học không tồn tại.']);
            $this->redirectToIndex();
        }

        $old = Session::flash('form_old') ?? [
            'id' => $subject['id'],
            'name' => $subject['name'],
            'grade' => $subject['grade'],
            'teacher_ids' => $subject['teacher_ids'] ?? [],
        ];

        Session::flash('form_mode', 'edit');
        Session::flash('form_old', array_merge($old, ['id' => $subject['id']]));
        Session::flash('form_errors', Session::flash('errors') ?? []);

        $grade = $_GET['grade'] ?? ($subject['grade'] ?? 'all');
        $search = $_GET['search'] ?? '';

        $this->redirectToIndex([
            'grade' => $grade,
            'search' => $search,
        ]);
    }

    public function update(): void
    {
        $this->ensurePostRequest('admin/subjects');
        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            Session::flash('errors', ['Thiếu mã môn học cần cập nhật.']);
            $this->redirectToIndex();
        }

        $input = $_POST;
        $result = $this->service->updateSubject($id, $input);

        $redirectGrade = $input['redirect_grade'] ?? ($input['grade'] ?? 'all');
        $redirectSearch = $input['redirect_search'] ?? ($input['search'] ?? '');

        if (!$result['success']) {
            $old = $result['data'] ?? $input;
            $old['id'] = $id;
            Session::flash('form_mode', 'edit');
            Session::flash('form_errors', $result['errors']);
            Session::flash('form_old', $old);
            $this->redirectToIndex([
                'grade' => $redirectGrade,
                'search' => $redirectSearch,
            ]);
        }

        Session::flash('success', 'Cập nhật môn học thành công.');
        $this->redirectToIndex([
            'grade' => $redirectGrade,
            'search' => $redirectSearch,
            'page' => $input['redirect_page'] ?? null,
        ]);
    }

    public function destroy(): void
    {
        $this->ensurePostRequest('admin/subjects');
        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            Session::flash('errors', ['Thiếu mã môn học cần xóa.']);
            $this->redirectToIndex();
        }

        $result = $this->service->deleteSubject($id);
        if ($result['success']) {
            Session::flash('success', 'Đã xóa môn học khỏi hệ thống.');
        } else {
            Session::flash('errors', ['Không thể xóa môn học. Vui lòng kiểm tra các ràng buộc liên quan.']);
        }

        $this->redirectToIndex([
            'grade' => $_POST['redirect_grade'] ?? 'all',
            'search' => $_POST['redirect_search'] ?? '',
            'page' => $_POST['redirect_page'] ?? null,
        ]);
    }

    private function ensurePostRequest(string $fallback): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            header('Location: ' . url_for($fallback));
            exit;
        }
    }

    private function redirectToIndex(array $params = []): void
    {
        $baseUrl = url_for('admin/subjects');
        $query = $this->buildQueryParams($params);
        header('Location: ' . $baseUrl . ($query ? '?' . $query : ''));
        exit;
    }

    private function buildQueryParams(array $params): string
    {
        $queryParams = [];

        $grade = trim((string) ($params['grade'] ?? ''));
        if ($grade !== '' && $grade !== 'all' && $this->service->isValidGrade($grade)) {
            $queryParams['grade'] = $grade;
        } elseif ($grade === 'all') {
            $queryParams['grade'] = 'all';
        }

        $search = trim((string) ($params['search'] ?? ''));
        if ($search !== '') {
            $queryParams['search'] = $search;
        }

        $page = isset($params['page']) ? (int) $params['page'] : null;
        if ($page !== null && $page > 1) {
            $queryParams['page'] = $page;
        }

        return http_build_query($queryParams);
    }

    private function normalizeGradeFilterForView(string $grade, array $gradeOptions): ?string
    {
        $grade = trim($grade);
        if ($grade === '' || $grade === 'all') {
            return null;
        }

        return array_key_exists($grade, $gradeOptions) ? $grade : null;
    }
}
