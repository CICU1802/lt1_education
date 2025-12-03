<?php

declare(strict_types=1);

use App\Core\RouteCollection;
use App\Http\Controllers\Admin\ClassController as AdminClassController;
use App\Http\Controllers\Api\Admin\AnnouncementController as AdminAnnouncementApiController;
use App\Http\Controllers\Api\Admin\UserController as AdminUserApiController;
use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Admin\ScheduleController as AdminScheduleController;
use App\Http\Controllers\Admin\SubjectController as AdminSubjectController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Student\CommentController as StudentCommentController;
use App\Http\Controllers\Student\DocumentController as StudentDocumentController;
use App\Http\Controllers\Student\LearningHubController;
use App\Http\Controllers\Student\ProfileController;
use App\Http\Controllers\Student\ScheduleController as StudentScheduleController;
use App\Http\Controllers\Teacher\AttendanceController as TeacherAttendanceController;
use App\Http\Controllers\Teacher\ClassController as TeacherClassController;
use App\Http\Controllers\Teacher\CommentController as TeacherCommentController;
use App\Http\Controllers\Teacher\DocumentController as TeacherDocumentController;
use App\Http\Controllers\Teacher\GradeController as TeacherGradeController;
use App\Http\Controllers\Teacher\StudentDetailController;

$routes = new RouteCollection();

$routes->get('/', [HomeController::class, 'index']);
$routes->get('/courses', [CourseController::class, 'index']);
$routes->get('/courses/show', [CourseController::class, 'show']);
$routes->get('/courses/filter', [CourseController::class, 'filter']);

$routes->get('/login', [AuthController::class, 'loginForm']);
$routes->post('/auth/login', [AuthController::class, 'login']);
$routes->get('/auth/logout', [AuthController::class, 'logout'], ['auth']);

$routes->group(['middleware' => ['auth']], static function (RouteCollection $routes) {
	$routes->get('/dashboard', [DashboardController::class, 'index']);
	$routes->get('/dashboard/admin', [DashboardController::class, 'admin']);
	$routes->get('/dashboard/teacher', [DashboardController::class, 'teacher'], ['teacher']);
	$routes->get('/dashboard/student', [DashboardController::class, 'student'], ['student']);

	$routes->group(['prefix' => 'admin', 'middleware' => ['admin']], static function (RouteCollection $routes) {
		$routes->get('/users', [AdminUserController::class, 'index']);
		$routes->get('/users/create', [AdminUserController::class, 'create']);
		$routes->get('/users/edit', [AdminUserController::class, 'edit']);
		$routes->post('/users', [AdminUserController::class, 'store']);
		$routes->post('/users/update', [AdminUserController::class, 'update']);
		$routes->post('/users/delete', [AdminUserController::class, 'destroy']);

		$routes->get('/subjects', [AdminSubjectController::class, 'index']);
		$routes->get('/subjects/create', [AdminSubjectController::class, 'create']);
		$routes->get('/subjects/edit', [AdminSubjectController::class, 'edit']);
		$routes->post('/subjects', [AdminSubjectController::class, 'store']);
		$routes->post('/subjects/update', [AdminSubjectController::class, 'update']);
		$routes->post('/subjects/delete', [AdminSubjectController::class, 'destroy']);

		$routes->get('/classes', [AdminClassController::class, 'index']);
		$routes->get('/classes/create', [AdminClassController::class, 'create']);
		$routes->get('/classes/edit', [AdminClassController::class, 'edit']);
		$routes->get('/classes/show', [AdminClassController::class, 'show']);
		$routes->post('/classes', [AdminClassController::class, 'store']);
		$routes->post('/classes/update', [AdminClassController::class, 'update']);
		$routes->post('/classes/delete', [AdminClassController::class, 'destroy']);
		$routes->post('/classes/enroll', [AdminClassController::class, 'enrollStudent']);
		$routes->post('/classes/unenroll', [AdminClassController::class, 'unenrollStudent']);

		$routes->get('/schedules', [AdminScheduleController::class, 'index']);
		$routes->get('/schedules/create', [AdminScheduleController::class, 'create']);
		$routes->get('/schedules/edit', [AdminScheduleController::class, 'edit']);
		$routes->get('/schedules/options', [AdminScheduleController::class, 'options']);
		$routes->post('/schedules', [AdminScheduleController::class, 'store']);
		$routes->post('/schedules/update', [AdminScheduleController::class, 'update']);
		$routes->post('/schedules/delete', [AdminScheduleController::class, 'destroy']);

		$routes->get('/reports', [AdminReportController::class, 'index']);
		$routes->get('/reports/export', [AdminReportController::class, 'export']);
	});

	$routes->group(['prefix' => 'teacher', 'middleware' => ['teacher']], static function (RouteCollection $routes) {
		$routes->get('/classes', [TeacherClassController::class, 'index']);
		$routes->get('/classes/show', [TeacherClassController::class, 'show']);

		$routes->get('/student/grades', [StudentDetailController::class, 'getGrades']);
		$routes->get('/student/attendance', [StudentDetailController::class, 'getAttendance']);
		$routes->get('/student/overview', [StudentDetailController::class, 'getOverview']);

		$routes->get('/grades', [TeacherGradeController::class, 'index']);
		$routes->get('/grades/edit', [TeacherGradeController::class, 'edit']);
		$routes->post('/grades/store-column', [TeacherGradeController::class, 'storeColumn']);
		$routes->post('/grades/update-column', [TeacherGradeController::class, 'updateColumn']);
		$routes->post('/grades/delete-column', [TeacherGradeController::class, 'deleteColumn']);
		$routes->post('/grades/update-grades', [TeacherGradeController::class, 'updateGrades']);
		$routes->post('/grades/save-grade', [TeacherGradeController::class, 'saveGradeAjax']);
		$routes->post('/grades/delete-grade', [TeacherGradeController::class, 'destroyGrade']);

		$routes->get('/attendance', [TeacherAttendanceController::class, 'index']);
		$routes->get('/attendance/report', [TeacherAttendanceController::class, 'report']);
		$routes->get('/attendance/export', [TeacherAttendanceController::class, 'export']);
		$routes->post('/attendance/save', [TeacherAttendanceController::class, 'save']);

		$routes->get('/documents', [TeacherDocumentController::class, 'index']);
		$routes->get('/documents/create', [TeacherDocumentController::class, 'create']);
		$routes->get('/documents/{id}/edit', [TeacherDocumentController::class, 'edit']);
		$routes->get('/documents/{id}', [TeacherDocumentController::class, 'show']);
		$routes->get('/documents/{id}/download', [TeacherDocumentController::class, 'download']);
		$routes->post('/documents/store', [TeacherDocumentController::class, 'store']);
		$routes->post('/documents/{id}/update', [TeacherDocumentController::class, 'update']);
		$routes->post('/documents/delete', [TeacherDocumentController::class, 'destroy']);

		$routes->get('/comments', [TeacherCommentController::class, 'index']);
		$routes->get('/comments/create', [TeacherCommentController::class, 'create']);
		$routes->get('/comments/{id}/edit', [TeacherCommentController::class, 'edit']);
		$routes->get('/comments/students', [TeacherCommentController::class, 'getStudentsByClass']);
		$routes->post('/comments/store', [TeacherCommentController::class, 'store']);
		$routes->post('/comments/{id}/update', [TeacherCommentController::class, 'update']);
		$routes->post('/comments/delete', [TeacherCommentController::class, 'destroy']);
	});

	$routes->group(['prefix' => 'student', 'middleware' => ['student']], static function (RouteCollection $routes) {
		$routes->get('/profile', [ProfileController::class, 'index']);
		$routes->post('/profile', [ProfileController::class, 'update']);

		$routes->get('/learning-hub', [LearningHubController::class, 'index']);

		$routes->get('/documents', [StudentDocumentController::class, 'index']);
		$routes->get('/documents/download', [StudentDocumentController::class, 'download']);
		$routes->get('/documents/{id}', [StudentDocumentController::class, 'show']);
		$routes->get('/documents/{id}/download', [StudentDocumentController::class, 'download']);

		$routes->get('/schedule', [StudentScheduleController::class, 'index']);

		$routes->get('/comments', [StudentCommentController::class, 'index']);
		$routes->get('/comments/{id}', [StudentCommentController::class, 'show']);
	});
});

$routes->group(['prefix' => 'api'], static function (RouteCollection $routes) {
	$routes->group(['prefix' => 'admin'], static function (RouteCollection $routes) {
		$routes->post('/users/create', [AdminUserApiController::class, 'create']);
		$routes->put('/users/update/{id}', [AdminUserApiController::class, 'update']);
		$routes->delete('/users/delete/{id}', [AdminUserApiController::class, 'delete']);
		$routes->get('/users/list', [AdminUserApiController::class, 'list']);

		$routes->get('/announcements', [AdminAnnouncementApiController::class, 'index']);
		$routes->post('/announcements', [AdminAnnouncementApiController::class, 'store']);
		$routes->put('/announcements/{id}', [AdminAnnouncementApiController::class, 'update']);
		$routes->delete('/announcements/{id}', [AdminAnnouncementApiController::class, 'destroy']);
	});
});

return $routes->toArray();
