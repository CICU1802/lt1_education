<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Session;
use App\Repositories\UserRepository;
use App\Services\AuthService;
use RuntimeException;
use Throwable;

class AuthController extends Controller
{
    private AuthService $authService;

    public function __construct(?AuthService $authService = null)
    {
        parent::__construct();

        if ($authService !== null) {
            $this->authService = $authService;
            return;
        }

        $database = $this->db;
        if (!$database instanceof Database) {
            throw new RuntimeException('Không thể khởi tạo dịch vụ xác thực do lỗi kết nối CSDL.');
        }

        $this->authService = new AuthService(new UserRepository($database));
    }

    public function loginForm(): void
    {
        // Redirect to landing page and open login modal
        header('Location: ' . \url_for('/?login=true'));
        exit;
    }

    public function login(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            header('Location: ' . \url_for('login'));
            exit;
        }

        $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest');

        $identifier = trim((string) ($_POST['identifier'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if (!$isAjax) {
            Session::flash('old', ['identifier' => $identifier]);
        }

        $errors = [];
        if ($identifier === '' || $password === '') {
            $errors['required'] = 'Vui lòng nhập đầy đủ thông tin đăng nhập.';
        }

        if ($errors !== []) {
            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'errors' => $errors]);
                exit;
            }
            Session::flash('errors', $errors);
            header('Location: ' . \url_for('login'));
            exit;
        }

        try {
            $result = $this->authService->attempt($identifier, $password);
            if (!$result['success']) {
                if ($isAjax) {
                    header('Content-Type: application/json');
                    echo json_encode(['success' => false, 'errors' => ['credentials' => $result['message']]]);
                    exit;
                }
                Session::flash('errors', ['credentials' => $result['message']]);
                header('Location: ' . \url_for('login'));
                exit;
            }

            $user = $result['user'];

            if (!$isAjax) {
                Session::flash('old', []);
            }

            Session::put('authenticated', true);
            Session::put('user', [
                'user_id' => $user['user_id'] ?? $user['id'] ?? null,
                'id' => $user['id'] ?? $user['user_id'] ?? null,
                'name' => $user['full_name'] ?? $user['name'] ?? null,
                'full_name' => $user['full_name'] ?? $user['name'] ?? null,
                'email' => $user['email'] ?? null,
                'role_id' => $user['role_id'] ?? null,
                'role_name' => $user['role_name'] ?? null,
            ]);

            session_regenerate_id(true);

            $redirectTo = $this->redirectForRole((string) ($user['role_name'] ?? ''));

            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => true,
                    'message' => 'Chào mừng trở lại, ' . ($user['full_name'] ?? 'User') . '!',
                    'redirect' => $redirectTo
                ]);
                exit;
            }

            if (isset($user['full_name'])) {
                Session::flash('success', 'Chào mừng trở lại, ' . $user['full_name'] . '!');
            }

            header('Location: ' . $redirectTo);
            exit;
        } catch (Throwable $throwable) {
            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => false,
                    'errors' => ['system' => 'Error: ' . $throwable->getMessage() . ' in ' . $throwable->getFile() . ':' . $throwable->getLine()]
                ]);
                exit;
            }
            Session::flash('errors', ['system' => 'Đang có lỗi hệ thống. Vui lòng thử lại sau.']);
            header('Location: ' . \url_for('login'));
            exit;
        }
    }

    public function logout(): void
    {
        Session::forget('user');
        Session::forget('authenticated');
        Session::flash('old', []);
        Session::flash('success', 'Bạn đã đăng xuất khỏi hệ thống.');
        session_regenerate_id(true);
        header('Location: ' . \url_for('login'));
        exit;
    }

    protected function redirectForRole(string $roleName): string
    {
        return \route_for_role($roleName);
    }
}
