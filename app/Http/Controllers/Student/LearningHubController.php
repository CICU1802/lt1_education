<?php

declare(strict_types=1);

namespace App\Http\Controllers\Student;

use App\Core\App;
use App\Core\Controller;
use App\Core\Session;
use App\Services\Student\StudentDashboardService;

class LearningHubController extends Controller
{
    private StudentDashboardService $service;

    public function __construct(?StudentDashboardService $service = null)
    {
        parent::__construct();

        if ($service === null) {
            $service = App::get(StudentDashboardService::class);
        }

        $this->service = $service;
    }

    public function index(): void
    {
        $this->addCss('css/student/learning-hub.css')
            ->addScript('js/student/progress-tracker.js');

        if (!Session::get('authenticated')) {
            $this->redirectToLogin();
        }

        $user = Session::get('user') ?? [];
        if ($user === [] || $user === null) {
            Session::flash('errors', ['session' => 'Phiên đăng nhập không hợp lệ. Vui lòng đăng nhập lại.']);
            $this->redirectToLogin();
        }

        $studentId = (int) ($user['user_id'] ?? 0);
        if ($studentId <= 0) {
            Session::flash('errors', ['auth' => 'Không tìm thấy thông tin học sinh.']);
            $this->redirectToDashboard();
        }

        $subjectId = isset($_GET['subject_id']) ? (int) $_GET['subject_id'] : null;
        if ($subjectId !== null && $subjectId <= 0) {
            $subjectId = null;
        }

        $search = isset($_GET['search']) ? trim((string) $_GET['search']) : null;
        if ($search === '') {
            $search = null;
        }

        $page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
        if ($page <= 0) {
            $page = 1;
        }

        $perPage = 12;
        $hubData = $this->service->getLearningHubData($studentId, $subjectId, $perPage, $search, $page);

        $data = [
            'pageTitle' => 'Góc học tập',
            'currentUser' => $user,
            'success' => Session::flash('success'),
            'errors' => Session::flash('errors') ?? [],
            'classInfo' => $hubData['class'],
            'subjects' => $hubData['subjects'],
            'selectedSubjectId' => $hubData['selectedSubjectId'],
            'searchTerm' => $hubData['search'],
            'schedule' => $hubData['schedule'],
            'documents' => $hubData['documents'],
            'documentStats' => $hubData['documentStats'],
            'currentDayLabel' => $hubData['currentDayLabel'],
            'learningTools' => $hubData['learningTools'],
            'pagination' => $hubData['pagination'],
        ];

        $this->render('student/learning-hub', $data);
    }

    private function redirectToLogin(): void
    {
        header('Location: ' . url_for('login'));
        exit;
    }

    private function redirectToDashboard(): void
    {
        header('Location: ' . url_for('dashboard/student'));
        exit;
    }
}
