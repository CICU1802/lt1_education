<?php

declare(strict_types=1);

namespace App\Http\Controllers\Teacher;

use App\Core\App;
use App\Core\Controller;
use App\Core\Session;
use App\Services\Teacher\TeacherDashboardService;

class ClassController extends Controller
{
    private TeacherDashboardService $service;

    public function __construct(?TeacherDashboardService $service = null)
    {
        parent::__construct();

        if ($service === null) {
            $service = App::get(TeacherDashboardService::class);
        }

        $this->service = $service;
    }

    public function index(): void
    {


        $user = Session::get('user');
        if ($user === null) {
            $this->redirectToLogin();
        }

        $teacherId = (int) ($user['user_id'] ?? 0);
        $classes = $this->service->getClassList($teacherId);

        $data = [
            'pageTitle' => 'Lớp học của tôi',
            'currentUser' => $user,
            'success' => Session::flash('success'),
            'errors' => Session::flash('errors') ?? [],
            'classes' => $classes,
        ];

        $this->render('teacher/classes/index', $data);
    }

    public function show(): void
    {


        $user = Session::get('user');
        if ($user === null) {
            $this->redirectToLogin();
        }

        $classId = isset($_GET['id']) ? (int) $_GET['id'] : (int) ($_GET['class_id'] ?? 0);
        if ($classId <= 0) {
            Session::flash('errors', ['Không xác định được lớp học cần xem.']);
            $this->redirectToClasses();
        }

        $teacherId = (int) ($user['user_id'] ?? 0);
        $overview = $this->service->getClassOverview($teacherId, $classId);

        if ($overview === null) {
            Session::flash('errors', ['Bạn không có quyền truy cập lớp học này hoặc lớp không tồn tại.']);
            $this->redirectToClasses();
        }

        $data = [
            'pageTitle' => 'Lớp ' . ($overview['class']['name'] ?? ''),
            'currentUser' => $user,
            'success' => Session::flash('success'),
            'errors' => Session::flash('errors') ?? [],
            'overview' => $overview,
        ];

        $this->render('teacher/classes/show', $data);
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
}
