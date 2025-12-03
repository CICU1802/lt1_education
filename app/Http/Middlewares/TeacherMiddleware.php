<?php

declare(strict_types=1);

namespace App\Http\Middlewares;

use App\Core\Middleware;
use App\Core\Session;

class TeacherMiddleware extends Middleware
{
    public function handle(): bool
    {
        $isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH'])
            && strtolower((string) $_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

        if (!Session::get('authenticated')) {
            if ($isAjax) {
                $this->respondJson(401, [
                    'success' => false,
                    'message' => 'Vui lòng đăng nhập để tiếp tục.',
                    'redirect' => \url_for('login'),
                ]);
            }

            Session::flash('errors', ['auth' => 'Vui lòng đăng nhập để tiếp tục.']);
            $this->redirect(\url_for('login'));

            return false;
        }

        $user = Session::get('user') ?? [];
        $roleName = (string) ($user['role_name'] ?? '');

        if (!\role_matches($roleName, ['teacher', 'admin'])) {
            if ($isAjax) {
                $this->respondJson(403, [
                    'success' => false,
                    'message' => 'Bạn không có quyền truy cập khu vực giáo viên.',
                ]);
            }

            Session::flash('errors', ['auth' => 'Bạn không có quyền truy cập khu vực giáo viên.']);
            $redirect = $roleName !== '' ? \route_for_role($roleName) : \url_for('dashboard');
            $this->redirect($redirect);

            return false;
        }

        return true;
    }

    private function redirect(string $url): void
    {
        header('Location: ' . $url);
        exit;
    }

    private function respondJson(int $status, array $payload): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE);
        exit;
    }
}
