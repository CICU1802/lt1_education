<?php

declare(strict_types=1);

namespace App\Http\Controllers\Student;

use App\Core\Controller;
use App\Core\Session;
use App\Repositories\ScheduleRepository;
use App\Services\Student\StudentScheduleService;
use RuntimeException;

class ScheduleController extends Controller
{
    private StudentScheduleService $service;

    public function __construct(?StudentScheduleService $service = null)
    {
        parent::__construct();

        if ($service !== null) {
            $this->service = $service;
            return;
        }

        $database = $this->db ?? null;
        if ($database === null) {
            throw new RuntimeException('Không thể khởi tạo kết nối cơ sở dữ liệu.');
        }

        $repository = new ScheduleRepository($database);
        $this->service = new StudentScheduleService($repository);
    }

    public function index(): void
    {
        $this->addCss('css/student/schedule.css');
        $this->addScript('js/student/schedule-view.js');

        $user = Session::get('user');
        if ($user === null) {
            $this->redirectToLogin();
        }

        $studentId = (int) ($user['user_id'] ?? 0);
        if ($studentId <= 0) {
            Session::flash('errors', ['Không tìm thấy thông tin học sinh.']);
            $this->redirectToStudentDashboard();
        }

        $scheduleData = $this->service->getScheduleData($studentId);
        if ($scheduleData['classInfo'] === null) {
            Session::flash('errors', ['Bạn chưa được xếp vào lớp học nào.']);
            $this->redirectToStudentDashboard();
        }

        $data = [
            'pageTitle' => 'Thời khóa biểu',
            'currentUser' => $user,
            'classInfo' => $scheduleData['classInfo'],
            'scheduleByDay' => $scheduleData['scheduleByDay'],
            'currentDay' => $scheduleData['currentDay'],
            'dayLabels' => $scheduleData['dayLabels'],
            'success' => Session::flash('success'),
            'errors' => Session::flash('errors') ?? [],
        ];

        $this->render('student/schedule', $data);
    }

    private function redirectToLogin(): void
    {
        header('Location: ' . url_for('login'));
        exit;
    }

    private function redirectToStudentDashboard(): void
    {
        header('Location: ' . url_for('dashboard/student'));
        exit;
    }
}
