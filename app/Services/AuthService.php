<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use App\Repositories\UserRepository;

class AuthService
{
    public function __construct(private UserRepository $users)
    {
    }

    public function attempt(string $identifier, string $password): array
    {
        $user = $this->users->findByIdentifier($identifier);
        if ($user === null) {
            return [
                'success' => false,
                'message' => 'Tài khoản không tồn tại trong hệ thống.',
            ];
        }

        $hash = (string) ($user->password_hash ?? '');
        if ($hash === '' || !password_verify($password, $hash)) {
            return [
                'success' => false,
                'message' => 'Thông tin đăng nhập không chính xác.',
            ];
        }

        return [
            'success' => true,
            'user' => $this->transformAuthenticatedUser($user),
        ];
    }

    private function transformAuthenticatedUser(User $user): array
    {
        $data = $user->toArray();

        unset($data['password_hash'], $data['remember_token']);

        $data['id'] = $data['user_id'] ?? null;
        $data['full_name'] = $data['full_name'] ?? $data['name'] ?? null;

        return $data;
    }
}
