<?php

declare(strict_types=1);

use App\Core\App;
use App\Core\Database;
use App\Core\Router;
use App\Repositories\Admin\ClassRepository;
use App\Repositories\Admin\DashboardRepository;
use App\Repositories\Admin\ReportRepository;
use App\Repositories\Admin\ScheduleRepository;
use App\Repositories\Admin\SubjectRepository;
use App\Repositories\Admin\UserRepository;
use App\Repositories\Interfaces\ClassRepositoryInterface;
use App\Repositories\Interfaces\DashboardRepositoryInterface;
use App\Repositories\Interfaces\ReportRepositoryInterface;
use App\Repositories\Interfaces\ScheduleRepositoryInterface;
use App\Repositories\Interfaces\StudentDashboardRepositoryInterface;
use App\Repositories\Interfaces\SubjectRepositoryInterface;
use App\Repositories\Interfaces\TeacherAttendanceRepositoryInterface;
use App\Repositories\Interfaces\TeacherCommentRepositoryInterface;
use App\Repositories\Interfaces\TeacherDashboardRepositoryInterface;
use App\Repositories\Interfaces\TeacherGradeRepositoryInterface;
use App\Repositories\Interfaces\UserRepositoryInterface;
use App\Repositories\Student\StudentDashboardRepository;
use App\Repositories\Teacher\TeacherAttendanceRepository;
use App\Repositories\Teacher\TeacherCommentRepository;
use App\Repositories\Teacher\TeacherDashboardRepository;
use App\Repositories\Teacher\TeacherGradeRepository;
use App\Services\Admin\ClassService;
use App\Services\Admin\DashboardService;
use App\Services\Admin\ReportService;
use App\Services\Admin\ScheduleService;
use App\Services\Admin\SubjectService;
use App\Services\Admin\UserService;
use App\Services\Student\StudentDashboardService;
use App\Services\Teacher\TeacherAttendanceService;
use App\Services\Teacher\TeacherDashboardService;
use App\Services\Teacher\TeacherGradeService;
use App\Services\Teacher\TeacherStudentDetailService;
use Dotenv\Dotenv;

$rootPath = dirname(__DIR__);
$autoloadFile = $rootPath . '/vendor/autoload.php';

if (!file_exists($autoloadFile)) {
    throw new \RuntimeException('Composer autoload file not found. Please run "composer install".');
}

require_once $autoloadFile;

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$dotenv = Dotenv::createMutable($rootPath);
$dotenv->safeLoad();

$timezone = env('APP_TIMEZONE', 'Asia/Ho_Chi_Minh');
if (!@date_default_timezone_set($timezone)) {
    date_default_timezone_set('UTC');
}

if (env('APP_ENV', 'development') === 'production') {
    error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED & ~E_STRICT);
    ini_set('display_errors', '0');
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
}

$databaseConfig = require $rootPath . '/config/database.php';
$database = new Database($databaseConfig);

App::bind(Database::class, $database);
App::bind('db', $database);

$routes = require $rootPath . '/routes/web.php';
App::bind('config.routes', $routes);

$router = new Router($routes);
App::bind(Router::class, $router);

// Repository bindings
App::singleton(UserRepositoryInterface::class, static function (): UserRepositoryInterface {
    return new UserRepository(App::get(Database::class));
});

App::singleton(ClassRepositoryInterface::class, static function (): ClassRepositoryInterface {
    return new ClassRepository(App::get(Database::class));
});

App::singleton(SubjectRepositoryInterface::class, static function (): SubjectRepositoryInterface {
    return new SubjectRepository(App::get(Database::class));
});

App::singleton(ScheduleRepositoryInterface::class, static function (): ScheduleRepositoryInterface {
    return new ScheduleRepository(App::get(Database::class));
});

App::singleton(ReportRepositoryInterface::class, static function (): ReportRepositoryInterface {
    return new ReportRepository(App::get(Database::class));
});

App::singleton(DashboardRepositoryInterface::class, static function (): DashboardRepositoryInterface {
    return new DashboardRepository(App::get(Database::class));
});

App::singleton(TeacherDashboardRepositoryInterface::class, static function (): TeacherDashboardRepositoryInterface {
    return new TeacherDashboardRepository(App::get(Database::class));
});

App::singleton(TeacherGradeRepositoryInterface::class, static function (): TeacherGradeRepositoryInterface {
    return new TeacherGradeRepository(App::get(Database::class));
});

App::singleton(TeacherAttendanceRepositoryInterface::class, static function (): TeacherAttendanceRepositoryInterface {
    return new TeacherAttendanceRepository(App::get(Database::class));
});

App::singleton(TeacherCommentRepositoryInterface::class, static function (): TeacherCommentRepositoryInterface {
    return new TeacherCommentRepository(App::get(Database::class));
});

App::singleton(StudentDashboardRepositoryInterface::class, static function (): StudentDashboardRepositoryInterface {
    return new StudentDashboardRepository(App::get(Database::class));
});

// Service bindings
App::singleton(UserService::class, static function (): UserService {
    return new UserService(App::get(UserRepositoryInterface::class));
});

App::singleton(ClassService::class, static function (): ClassService {
    return new ClassService(App::get(ClassRepositoryInterface::class));
});

App::singleton(SubjectService::class, static function (): SubjectService {
    return new SubjectService(App::get(SubjectRepositoryInterface::class));
});

App::singleton(ScheduleService::class, static function (): ScheduleService {
    return new ScheduleService(App::get(ScheduleRepositoryInterface::class));
});

App::singleton(ReportService::class, static function (): ReportService {
    return new ReportService(App::get(ReportRepositoryInterface::class));
});

App::singleton(DashboardService::class, static function (): DashboardService {
    return new DashboardService(App::get(DashboardRepositoryInterface::class));
});

App::singleton(TeacherDashboardService::class, static function (): TeacherDashboardService {
    return new TeacherDashboardService(App::get(TeacherDashboardRepositoryInterface::class));
});

App::singleton(TeacherGradeService::class, static function (): TeacherGradeService {
    return new TeacherGradeService(App::get(TeacherGradeRepositoryInterface::class));
});

App::singleton(TeacherAttendanceService::class, static function (): TeacherAttendanceService {
    return new TeacherAttendanceService(App::get(TeacherAttendanceRepositoryInterface::class));
});

App::singleton(TeacherStudentDetailService::class, static function (): TeacherStudentDetailService {
    return new TeacherStudentDetailService(
        App::get(TeacherGradeRepositoryInterface::class),
        App::get(TeacherAttendanceRepositoryInterface::class),
        new \App\Repositories\ClassRepository(App::get(Database::class)),
        App::get(TeacherCommentRepositoryInterface::class)
    );
});

App::singleton(StudentDashboardService::class, static function (): StudentDashboardService {
    return new StudentDashboardService(App::get(StudentDashboardRepositoryInterface::class));
});

return $router;
