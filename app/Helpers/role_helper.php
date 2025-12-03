<?php

declare(strict_types=1);

use App\Core\Session;

if (!function_exists('normalize_role_slug')) {
    function normalize_role_slug(string $roleName): string
    {
        return strtolower(trim($roleName));
    }
}

if (!function_exists('route_for_role')) {
    function route_for_role(string $roleName): string
    {
        switch (normalize_role_slug($roleName)) {
            case 'admin':
                return url_for('dashboard/admin');
            case 'teacher':
                return url_for('dashboard/teacher');
            case 'student':
                return url_for('dashboard/student');
            default:
                return url_for('dashboard');
        }
    }
}

if (!function_exists('role_matches')) {
    function role_matches(string $roleName, array $expected): bool
    {
        $normalized = normalize_role_slug($roleName);
        foreach ($expected as $role) {
            if ($normalized === normalize_role_slug($role)) {
                return true;
            }
        }

        return false;
    }
}

if (!function_exists('requireTeacherAccess')) {
    function requireTeacherAccess(): void
    {
        $user = Session::get('user');
        if (!$user || !isset($user['role_name']) || normalize_role_slug((string) $user['role_name']) !== 'teacher') {
            http_response_code(403);
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
            exit;
        }
    }
}

if (!function_exists('requireStudentAccess')) {
    function requireStudentAccess(): void
    {
        $user = Session::get('user');
        if (!$user || !isset($user['role_name']) || normalize_role_slug((string) $user['role_name']) !== 'student') {
            http_response_code(403);
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
            exit;
        }
    }
}

if (!function_exists('requireAdminAccess')) {
    function requireAdminAccess(): void
    {
        $user = Session::get('user');
        if (!$user || !isset($user['role_name']) || normalize_role_slug((string) $user['role_name']) !== 'admin') {
            http_response_code(403);
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
            exit;
        }
    }
}
