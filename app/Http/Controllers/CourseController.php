<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Core\Controller;
use App\Repositories\CourseRepository;
use RuntimeException;

class CourseController extends Controller
{
    private CourseRepository $repository;

    public function __construct(?CourseRepository $repository = null)
    {
        parent::__construct();

        if ($repository !== null) {
            $this->repository = $repository;
            return;
        }

        $database = $this->db ?? null;
        if ($database === null) {
            throw new RuntimeException('Không thể khởi tạo CourseController do thiếu kết nối cơ sở dữ liệu.');
        }

        $this->repository = new CourseRepository($database);
    }

    public function index(): void
    {
        $this->addCss('css/courses.css')
            ->addScriptArray(['js/landing.js', 'js/courses.js']);

        $courses = $this->repository->getAllCoursesGrouped();

        $this->render('courses/index', [
            'courses' => $courses,
        ]);
    }

    public function show(): void
    {
        $courseId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
        if ($courseId <= 0) {
            $this->redirectToCourses();
        }

        $course = $this->repository->getCourseById($courseId);
        if ($course === null) {
            $this->redirectToCourses();
        }

        $this->render('courses/show', [
            'course' => $course,
        ]);
    }

    public function filter(): void
    {
        $gradeLevel = isset($_GET['grade']) ? (int) $_GET['grade'] : 0;
        $courses = $gradeLevel > 0
            ? $this->repository->getCoursesByGradeLevel($gradeLevel)
            : $this->repository->getAllCourses();

        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'data' => $courses,
        ]);
        exit;
    }

    private function redirectToCourses(): void
    {
        redirect_to('courses');
    }
}
