<?php

declare(strict_types=1);

namespace App\Http\Middlewares;

use App\Core\Middleware;
use App\Core\Session;

class AuthMiddleware extends Middleware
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
            Session::flash('old', []);
            $this->redirect(\url_for('login'));

            return false;
        }

        $user = Session::get('user');
        if (!$user || !isset($user['user_id'])) {
            if ($isAjax) {
                $this->respondJson(401, [
                    'success' => false,
                    'message' => 'Phiên đăng nhập không hợp lệ. Vui lòng đăng nhập lại.',
                    'redirect' => \url_for('login'),
                ]);
            }

            Session::forget('authenticated');
            Session::forget('user');
            Session::flash('errors', ['auth' => 'Phiên đăng nhập không hợp lệ. Vui lòng đăng nhập lại.']);
            $this->redirect(\url_for('login'));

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
