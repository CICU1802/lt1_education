<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Core\App;
use App\Core\Controller;
use App\Core\Session;
use App\Services\Admin\DashboardService as AdminDashboardService;
use App\Services\Student\StudentDashboardService;
use App\Services\Teacher\TeacherDashboardService;

class DashboardController extends Controller
{
    private ?AdminDashboardService $adminService;
    private ?TeacherDashboardService $teacherService;
    private ?StudentDashboardService $studentService;

    public function __construct(
        ?AdminDashboardService $adminService = null,
        ?TeacherDashboardService $teacherService = null,
        ?StudentDashboardService $studentService = null
    ) {
        parent::__construct();

        $this->adminService = $adminService ?? $this->resolveService(AdminDashboardService::class);
        $this->teacherService = $teacherService ?? $this->resolveService(TeacherDashboardService::class);
        $this->studentService = $studentService ?? $this->resolveService(StudentDashboardService::class);
    }

    public function index(): void
    {
        if (!Session::get('authenticated')) {
            $this->redirectToLogin();
        }

        $user = Session::get('user');
        if (empty($user)) {
            Session::flash('errors', ['session' => 'Phiên đăng nhập không hợp lệ. Vui lòng đăng nhập lại.']);
            $this->redirectToLogin();
        }

        header('Location: ' . route_for_role($user['role_name'] ?? ''));
        exit;
    }

    public function admin(): void
    {
        $this->addScript('js/admin/notifications.js');

        $overviewCards = [];
        $activityLogs = [];
        $announcements = [];

        if ($this->adminService !== null) {
            $overviewCards = $this->adminService->getOverviewCards();
            $activityLogs = $this->adminService->getRecentActivityLogs();
            $announcements = $this->adminService->getRecentAnnouncements();
        }

        $this->renderDashboard('admin', [
            'highlights' => $overviewCards,
            'activityLogs' => $activityLogs,
            'announcements' => $announcements,
        ]);
    }

    public function teacher(): void
    {
        if ($this->teacherService === null) {
            $this->renderDashboard('teacher', [
                'highlights' => [],
                'upcomingSessions' => [],
                'classSummaries' => [],
                'announcements' => [],
            ]);
            return;
        }

        $user = Session::get('user') ?? [];
        $teacherId = (int) ($user['user_id'] ?? 0);
        $payload = $this->teacherService->getDashboardData($teacherId);

        $this->renderDashboard('teacher', $payload);
    }

    public function student(): void
    {
        $this->addCss('css/student/dashboard.css')
            ->addScriptArray([
                'js/student/schedule-today.js',
                'js/student/progress-widget.js',
            ]);

        if ($this->studentService === null) {
            $this->renderDashboard('student', [
                'highlights' => [],
                'todaySchedule' => [],
                'upcomingSessions' => [],
                'recentGrades' => [],
                'documents' => [],
                'announcements' => [],
                'profile' => [],
                'attendance' => [],
            ]);
            return;
        }

        $user = Session::get('user') ?? [];
        $studentId = (int) ($user['user_id'] ?? 0);
        $data = $this->studentService->getDashboardData($studentId);

        $this->renderDashboard('student', $data);
    }

    protected function renderDashboard(string $roleSlug, array $data = []): void
    {
        if (!Session::get('authenticated')) {
            $this->redirectToLogin();
        }

        $user = Session::get('user');
        if (empty($user)) {
            Session::flash('errors', ['session' => 'Phiên đăng nhập không hợp lệ. Vui lòng đăng nhập lại.']);
            $this->redirectToLogin();
        }

        $roleName = $user['role_name'] ?? '';
        if (!$this->verifyRoleAccess($roleSlug, $roleName)) {
            Session::flash('errors', ['auth' => 'Bạn không có quyền truy cập trang này.']);
            header('Location: ' . url_for('dashboard'));
            exit;
        }

        $pageTitle = $this->titleForRole($roleSlug);
        $success = Session::flash('success');
        $errors = Session::flash('errors') ?? [];

        $defaultData = [
            'pageTitle' => $pageTitle,
            'currentUser' => $user,
            'success' => $success,
            'errors' => $errors,
            'highlights' => $data['highlights'] ?? [],
            'activityLogs' => $data['activityLogs'] ?? [],
            'announcements' => $data['announcements'] ?? [],
            'upcomingSessions' => $data['upcomingSessions'] ?? [],
            'classSummaries' => $data['classSummaries'] ?? [],
            'attendanceRange' => $data['attendanceRange'] ?? null,
            'todaySchedule' => $data['todaySchedule'] ?? [],
            'recentGrades' => $data['recentGrades'] ?? [],
            'documents' => $data['documents'] ?? [],
            'profile' => $data['profile'] ?? [],
            'attendance' => $data['attendance'] ?? [],
        ];

        $this->render('dashboard/' . $roleSlug . '.php', $defaultData);
    }

    protected function verifyRoleAccess(string $roleSlug, string $roleName): bool
    {
        return role_matches($roleName, [$roleSlug]);
    }

    protected function titleForRole(string $roleSlug): string
    {
        return match ($roleSlug) {
            'admin' => 'Bảng điều khiển Quản trị',
            'teacher' => 'Bảng điều khiển Giáo viên',
            'student' => 'Bảng điều khiển Học sinh',
            default => 'Bảng điều khiển',
        };
    }

    private function redirectToLogin(): void
    {
        header('Location: ' . url_for('login'));
        exit;
    }

    /**
     * @template T
     * @param class-string<T> $abstract
     * @return T|null
     */
    private function resolveService(string $abstract): ?object
    {
        if (!App::has($abstract)) {
            return null;
        }

        /** @var T $service */
        $service = App::get($abstract);

        return $service;
    }
}
