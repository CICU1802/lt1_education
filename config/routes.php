<?php
/**
 * @var \core\Router $router
 */

// Trang chủ
$router->get('', 'HomeController@index');

// Xác thực
$router->get('login', 'AuthController@showLoginForm');
$router->post('login', 'AuthController@login');
$router->get('logout', 'AuthController@logout');

// === ADMIN ROUTES ===
$router->get('admin/dashboard', 'AdminController@dashboard');
$router->get('admin/reports', 'AdminController@reports');
$router->get('admin/reports/class-grade-sheet', 'AdminController@getClassGradeSheetApi');
$router->post('admin/activities/delete', 'AdminController@deleteActivity');

// -- User Management CRUD --
$router->get('admin/users', 'AdminController@manageUsers');
$router->post('admin/users/store', 'AdminController@storeUser'); 
$router->get('admin/users/edit', 'AdminController@editUser'); 
$router->post('admin/users/update', 'AdminController@updateUser'); 
$router->post('admin/users/delete', 'AdminController@deleteUser'); 

// -- Subject Management CRUD --
$router->get('admin/subjects', 'AdminController@manageSubjects');     // <-- ROUTE MỚI
$router->post('admin/subjects/store', 'AdminController@storeSubject');    // <-- ROUTE MỚI
$router->get('admin/subjects/edit', 'AdminController@editSubject');     // <-- ROUTE MỚI
$router->post('admin/subjects/update', 'AdminController@updateSubject');  // <-- ROUTE MỚI
$router->post('admin/subjects/delete', 'AdminController@deleteSubject');  // <-- ROUTE MỚI


// -- Class Management CRUD --
$router->get('admin/classes', 'AdminController@manageClasses');
$router->post('admin/classes/store', 'AdminController@storeClass');
$router->get('admin/classes/edit', 'AdminController@editClass');
$router->post('admin/classes/update', 'AdminController@updateClass');
$router->post('admin/classes/delete', 'AdminController@deleteClass');
$router->get('admin/classes/view', 'AdminController@viewClass'); 
$router->post('admin/classes/add-student', 'AdminController@addStudentToClass'); 
$router->post('admin/classes/remove-student', 'AdminController@removeStudentFromClass'); 
$router->post('admin/classes/assign-teacher', 'AdminController@assignSubjectTeacher'); 

// === TEACHER & STUDENT ROUTES ===
$router->get('student/dashboard', 'StudentController@dashboard');

// --- ROUTE CHO TRUNG TÂM HỌC TẬP ---
$router->get('student/learning-hub', 'StudentController@learningHub');


// === TEACHER ROUTES ===
$router->get('teacher/dashboard', 'TeacherController@dashboard');