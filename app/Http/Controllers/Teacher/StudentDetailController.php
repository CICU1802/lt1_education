<?php

declare(strict_types=1);

namespace App\Http\Controllers\Teacher;

use App\Core\App;
use App\Core\Controller;
use App\Core\Session;
use App\Services\Teacher\TeacherStudentDetailService;

class StudentDetailController extends Controller
{
    private TeacherStudentDetailService $service;

    public function __construct(?TeacherStudentDetailService $service = null)
    {
        parent::__construct();

        if ($service === null) {
            $service = App::get(TeacherStudentDetailService::class);
        }

        $this->service = $service;
    }

    public function getGrades(): void
    {
        $params = $this->validateQueryParams();
        $user = $this->getTeacherUser();

        try {
            $payload = $this->service->getStudentGrades($user['user_id'], $params['class_id'], $params['student_id']);
            $this->jsonResponse([
                'success' => true,
                'data' => $payload,
            ]);
        } catch (RuntimeException $exception) {
            $this->jsonResponse([
                'success' => false,
                'message' => $exception->getMessage(),
            ], 403);
        }
    }

    public function getAttendance(): void
    {
        $params = $this->validateQueryParams();
        $user = $this->getTeacherUser();

        try {
            $payload = $this->service->getStudentAttendance($user['user_id'], $params['class_id'], $params['student_id']);
            $this->jsonResponse([
                'success' => true,
                'data' => $payload,
            ]);
        } catch (RuntimeException $exception) {
            $this->jsonResponse([
                'success' => false,
                'message' => $exception->getMessage(),
            ], 403);
        }
    }

    public function getOverview(): void
    {
        $params = $this->validateQueryParams();
        $user = $this->getTeacherUser();

        try {
            $payload = $this->service->getStudentOverview($user['user_id'], $params['class_id'], $params['student_id']);
            $this->jsonResponse([
                'success' => true,
                'data' => $payload,
            ]);
        } catch (RuntimeException $exception) {
            $this->jsonResponse([
                'success' => false,
                'message' => $exception->getMessage(),
            ], 403);
        }
    }

    private function validateQueryParams(): array
    {
        $studentId = isset($_GET['student_id']) ? (int) $_GET['student_id'] : 0;
        $classId = isset($_GET['class_id']) ? (int) $_GET['class_id'] : 0;

        if ($studentId <= 0 || $classId <= 0) {
            $this->jsonResponse([
                'success' => false,
                'message' => 'Missing student_id or class_id',
            ], 400);
        }

        return [
            'student_id' => $studentId,
            'class_id' => $classId,
        ];
    }

    private function getTeacherUser(): array
    {
        $user = Session::get('user');
        if ($user === null || !isset($user['user_id'])) {
            $this->jsonResponse([
                'success' => false,
                'message' => 'Unauthorized',
            ], 401);
        }

        return $user;
    }

    private function jsonResponse(array $payload, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE);
        exit;
    }
}
