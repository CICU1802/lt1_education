<?php

declare(strict_types=1);

namespace App\Http\Controllers\Student;

use App\Core\App;
use App\Core\Controller;
use App\Core\Session;
use App\Services\Student\StudentDashboardService;

class ProfileController extends Controller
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
        $this->addCss('css/student/profile.css')
            ->addScript('js/student/profile-editor.js');

        $user = Session::get('user');
        if ($user === null) {
            $this->redirectToLogin();
        }

        $studentId = (int) ($user['user_id'] ?? 0);
        if ($studentId <= 0) {
            Session::flash('errors', ['Không tìm thấy thông tin học sinh.']);
            $this->redirectToStudentDashboard();
        }

        $profileData = $this->service->getProfileData($studentId);

        $formData = Session::get('student_profile_form_data', []);
        Session::forget('student_profile_form_data');
        $formErrors = Session::get('student_profile_form_errors', []);
        Session::forget('student_profile_form_errors');

        $data = [
            'pageTitle' => 'Hồ sơ của tôi',
            'currentUser' => $user,
            'success' => Session::flash('success'),
            'errors' => Session::flash('errors') ?? [],
            'profileData' => $profileData,
            'formData' => $formData,
            'formErrors' => $formErrors,
        ];

        $this->render('student/profile', $data);
    }

    public function update(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirectToProfile();
        }

        $user = Session::get('user');
        if ($user === null) {
            $this->redirectToLogin();
        }

        $studentId = (int) ($user['user_id'] ?? 0);
        if ($studentId <= 0) {
            Session::flash('errors', ['Không tìm thấy thông tin học sinh.']);
            $this->redirectToStudentDashboard();
        }

        $payload = [
            'full_name' => $_POST['full_name'] ?? '',
            'email' => $_POST['email'] ?? '',
            'phone_number' => $_POST['phone_number'] ?? '',
            'date_of_birth' => $_POST['date_of_birth'] ?? '',
            'address' => $_POST['address'] ?? '',
        ];

        $result = $this->service->updateProfile($studentId, $payload);

        if (!empty($result['data'])) {
            Session::put('student_profile_form_data', $result['data']);
        }

        if (!empty($result['errors'])) {
            Session::put('student_profile_form_errors', $result['errors']);
        }

        if (!empty($result['success'])) {
            $messages = isset($result['message'])
                ? [(string) $result['message']]
                : ['Cập nhật hồ sơ thành công.'];
            Session::flash('success', $messages);

            $updatedUser = array_merge($user, [
                'full_name' => $result['data']['full_name'] ?? $user['full_name'] ?? '',
                'name' => $result['data']['full_name'] ?? $user['name'] ?? '',
                'email' => $result['data']['email'] ?? $user['email'] ?? '',
                'phone_number' => $result['data']['phone_number'] ?? ($user['phone_number'] ?? null),
                'address' => $result['data']['address'] ?? ($user['address'] ?? null),
                'date_of_birth' => $result['data']['date_of_birth'] ?? ($user['date_of_birth'] ?? null),
            ]);
            Session::put('user', $updatedUser);

            Session::forget('student_profile_form_data');
            Session::forget('student_profile_form_errors');
        } else {
            $errorMessages = isset($result['errors'])
                ? array_values($result['errors'])
                : ['Không thể cập nhật hồ sơ.'];
            Session::flash('errors', $errorMessages);
        }

        $this->redirectToProfile();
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

    private function redirectToProfile(): void
    {
        header('Location: ' . url_for('student/profile'));
        exit;
    }
}
