<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Admin;

use App\Core\ApiController;
use App\Core\Session;
use App\Repositories\Admin\UserRepository;
use App\Services\Admin\UserService;
use RuntimeException;

class UserController extends ApiController
{
    private UserService $service;

    public function __construct(?UserService $service = null)
    {
        parent::__construct();

        if (!function_exists('requireAdminAccess')) {
            throw new RuntimeException('Authorization helper không khả dụng.');
        }

        \requireAdminAccess();

        if ($service !== null) {
            $this->service = $service;
            return;
        }

        $this->service = new UserService(new UserRepository($this->db));
    }

    public function create(): void
    {
        $this->requireMethod('POST');

        $payload = $this->getJsonInput();
        if (!is_array($payload)) {
            $this->error('Dữ liệu yêu cầu không hợp lệ.', 400);
        }

        $this->validateRequired($payload, ['username', 'email', 'full_name', 'password', 'role']);

        $result = $this->service->createUser([
            'username' => (string) ($payload['username'] ?? ''),
            'email' => (string) ($payload['email'] ?? ''),
            'full_name' => (string) ($payload['full_name'] ?? ''),
            'phone_number' => (string) ($payload['phone_number'] ?? ''),
            'date_of_birth' => (string) ($payload['date_of_birth'] ?? ''),
            'address' => (string) ($payload['address'] ?? ''),
            'role' => (string) ($payload['role'] ?? ''),
            'password' => (string) ($payload['password'] ?? ''),
            'password_confirmation' => (string) ($payload['password_confirmation'] ?? ($payload['password'] ?? '')),
        ]);

        if (!$result['success']) {
            $this->error('Không thể tạo người dùng.', 422, $result['errors'] ?? []);
        }

        $user = $this->service->getUser((int) $result['id']);

        $this->success([
            'user' => $user,
        ], 'Tạo người dùng thành công.', 201);
    }

    public function update(?string $id = null): void
    {
        $this->requireMethod('PUT');

        $payload = $this->getJsonInput();
        if (!is_array($payload)) {
            $payload = [];
        }

        $userId = $this->resolveIdentifier($id, $payload['id'] ?? ($_GET['id'] ?? null));
        if ($userId <= 0) {
            $this->error('ID người dùng không hợp lệ.', 400);
        }

        $this->validateRequired($payload, ['username', 'email', 'full_name', 'role']);

        $result = $this->service->updateUser($userId, [
            'username' => (string) ($payload['username'] ?? ''),
            'email' => (string) ($payload['email'] ?? ''),
            'full_name' => (string) ($payload['full_name'] ?? ''),
            'phone_number' => (string) ($payload['phone_number'] ?? ''),
            'date_of_birth' => (string) ($payload['date_of_birth'] ?? ''),
            'address' => (string) ($payload['address'] ?? ''),
            'role' => (string) ($payload['role'] ?? ''),
            'password' => (string) ($payload['password'] ?? ''),
            'password_confirmation' => (string) ($payload['password_confirmation'] ?? ($payload['password'] ?? '')),
        ]);

        if (!$result['success']) {
            $this->error('Không thể cập nhật người dùng.', 422, $result['errors'] ?? []);
        }

        $user = $this->service->getUser($userId);

        $this->success([
            'user' => $user,
        ], 'Cập nhật người dùng thành công.');
    }

    public function delete(?string $id = null): void
    {
        $this->requireMethod('DELETE');

        $payload = $this->getJsonInput();
        if (!is_array($payload)) {
            $payload = [];
        }

        $userId = $this->resolveIdentifier($id, $payload['id'] ?? ($_GET['id'] ?? null));
        if ($userId <= 0) {
            $this->error('ID người dùng không hợp lệ.', 400);
        }

        $currentUser = Session::get('user');
        $currentUserId = isset($currentUser['user_id']) ? (int) $currentUser['user_id'] : null;
        if ($currentUserId !== null && $currentUserId === $userId) {
            $this->error('Không thể xóa tài khoản của chính bạn.', 400);
        }

        $result = $this->service->deleteUser($userId);
        if (!$result['success']) {
            $this->error('Không thể xóa người dùng.', 500);
        }

        $this->success([
            'deleted_id' => $userId,
        ], 'Xóa người dùng thành công.');
    }

    public function list(): void
    {
        $this->requireMethod('GET');

        $page = $this->positiveInt($_GET['page'] ?? '1', 1);
        $limit = $this->positiveInt($_GET['limit'] ?? '20', 20);
        $search = isset($_GET['search']) ? trim((string) $_GET['search']) : '';
        $role = isset($_GET['role']) ? strtolower(trim((string) $_GET['role'])) : 'all';

        $result = $this->service->listUsers($role, $search, $page, $limit);

        $this->success([
            'users' => $result['data'],
            'pagination' => [
                'page' => $result['pagination']['page'],
                'limit' => $result['pagination']['per_page'],
                'total' => $result['pagination']['total'],
                'pages' => $result['pagination']['total_pages'],
            ],
        ]);
    }

    private function resolveIdentifier(mixed $primary, mixed $fallback): int
    {
        if (is_numeric($primary) && (int) $primary > 0) {
            return (int) $primary;
        }

        if (is_numeric($fallback) && (int) $fallback > 0) {
            return (int) $fallback;
        }

        return 0;
    }

    private function positiveInt(mixed $value, int $default = 1): int
    {
        $intValue = (int) $value;
        return $intValue > 0 ? $intValue : $default;
    }
}
