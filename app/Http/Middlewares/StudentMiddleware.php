<?php

declare(strict_types=1);

namespace App\Http\Middlewares;

use App\Core\Middleware;
use App\Core\Session;

class StudentMiddleware extends Middleware
{
    public function handle(): bool
    {
        if (!Session::get('authenticated')) {
            Session::flash('errors', ['auth' => 'Vui lòng đăng nhập để tiếp tục.']);
            $this->redirect(\url_for('login'));

            return false;
        }

        $user = Session::get('user') ?? [];
        $roleName = (string) ($user['role_name'] ?? '');

        if (!\role_matches($roleName, ['student'])) {
            Session::flash('errors', ['auth' => 'Bạn không có quyền truy cập khu vực học sinh.']);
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
}
