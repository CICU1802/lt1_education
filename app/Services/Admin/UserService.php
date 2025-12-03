<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Models\User;
use App\Repositories\Interfaces\UserRepositoryInterface;

class UserService
{
    public function __construct(private UserRepositoryInterface $repository)
    {
    }

    public function getRoleOptions(): array
    {
        $options = $this->repository->fetchRoleOptions();
        $normalized = [];
        foreach ($options as $option) {
            $slug = $this->slugFromRoleName($option['role_name'] ?? '');
            if (!$slug) {
                continue;
            }

            $normalized[$slug] = [
                'id' => (int) $option['role_id'],
                'label' => $this->labelForRole($slug),
                'slug' => $slug,
            ];
        }

        $preferredOrder = ['teacher', 'student'];
        $ordered = [];
        foreach ($preferredOrder as $slug) {
            if (isset($normalized[$slug])) {
                $ordered[$slug] = $normalized[$slug];
                unset($normalized[$slug]);
            }
        }

        return $ordered + $normalized;
    }

    public function listUsers(?string $roleSlug = null, ?string $search = null, int $page = 1, int $perPage = 10): array
    {
        $roleSlug = $roleSlug ? strtolower(trim($roleSlug)) : 'teacher';
        $roleOptions = $this->getRoleOptions();
        $roleId = null;

        if ($roleSlug !== 'all') {
            if (isset($roleOptions[$roleSlug])) {
                $roleId = $roleOptions[$roleSlug]['id'];
            } else {
                $roleSlug = 'teacher';
                $roleId = $roleOptions[$roleSlug]['id'];
            }
        }

        $searchTerm = $search ? trim($search) : null;

        $perPage = max(1, min(50, $perPage));
        $page = max(1, $page);
        $offset = ($page - 1) * $perPage;

        $total = $this->repository->countUsers($roleId, $searchTerm);
        /** @var list<User> $rows */
        $rows = $this->repository->listUsers($roleId, $searchTerm, $perPage, $offset);

        $totalPages = (int) max(1, ceil($total / $perPage));
        if ($page > $totalPages) {
            $page = $totalPages;
            $offset = ($page - 1) * $perPage;
            $rows = $this->repository->listUsers($roleId, $searchTerm, $perPage, $offset);
        }

        $data = array_map(function (User $user) use ($roleOptions) {
            $slug = $this->slugFromRoleName($user->roleName() ?? '') ?: 'teacher';
            $roleId = $roleOptions[$slug]['id'] ?? $user->roleId() ?? 0;
            return [
                'id' => (int) ($user->id() ?? 0),
                'full_name' => $user->fullName() ?? '',
                'username' => $user->username() ?? '',
                'email' => $user->email() ?? '',
                'phone_number' => $user->phoneNumber() ?? '',
                'role_name' => $user->roleName() ?? '',
                'role_slug' => $slug,
                'role_id' => (int) $roleId,
                'date_of_birth' => $user->dateOfBirth() ?? '',
                'address' => $user->address() ?? '',
                'created_at' => $user->createdAt(),
                'created_at_display' => $this->formatDateTime($user->createdAt()),
            ];
        }, $rows);

        return [
            'data' => $data,
            'pagination' => [
                'page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'total_pages' => $totalPages,
            ],
        ];
    }

    public function getUser(int $id): ?array
    {
        $user = $this->repository->find($id);
        if (!$user) {
            return null;
        }

        return [
            'id' => (int) ($user->id() ?? 0),
            'full_name' => $user->fullName() ?? '',
            'username' => $user->username() ?? '',
            'email' => $user->email() ?? '',
            'phone_number' => $user->phoneNumber() ?? '',
            'date_of_birth' => $user->dateOfBirth() ?? '',
            'address' => $user->address() ?? '',
            'role_id' => (int) ($user->roleId() ?? 0),
            'role_slug' => $this->slugFromRoleName($user->roleName() ?? ''),
        ];
    }

    public function createUser(array $input): array
    {
        $payload = $this->sanitizeInput($input);
        $validation = $this->validate($payload, true);
        if (!$validation['valid']) {
            return ['success' => false, 'errors' => $validation['errors'], 'data' => $payload];
        }

        $roleId = $validation['role_id'];
        $passwordHash = password_hash($payload['password'], PASSWORD_BCRYPT);

        $data = [
            'username' => $payload['username'],
            'password_hash' => $passwordHash,
            'full_name' => $payload['full_name'],
            'date_of_birth' => $payload['date_of_birth'] ?: null,
            'email' => $payload['email'],
            'phone_number' => $payload['phone_number'] ?: null,
            'address' => $payload['address'] ?: null,
            'role_id' => $roleId,
        ];

        $id = $this->repository->create($data);
        return ['success' => true, 'id' => $id];
    }

    public function updateUser(int $id, array $input): array
    {
        $payload = $this->sanitizeInput($input);
        $payload['id'] = $id;

        $validation = $this->validate($payload, false);
        if (!$validation['valid']) {
            return ['success' => false, 'errors' => $validation['errors'], 'data' => $payload];
        }

        $roleId = $validation['role_id'];
        $passwordHash = null;
        if (!empty($payload['password'])) {
            $passwordHash = password_hash($payload['password'], PASSWORD_BCRYPT);
        }

        $data = [
            'username' => $payload['username'],
            'full_name' => $payload['full_name'],
            'date_of_birth' => $payload['date_of_birth'] ?: null,
            'email' => $payload['email'],
            'phone_number' => $payload['phone_number'] ?: null,
            'address' => $payload['address'] ?: null,
            'role_id' => $roleId,
            'password_hash' => $passwordHash,
        ];

        $updated = $this->repository->update($id, $data);
        return ['success' => (bool) $updated, 'id' => $id];
    }

    public function deleteUser(int $id): array
    {
        $deleted = $this->repository->delete($id);
        return ['success' => (bool) $deleted];
    }

    protected function sanitizeInput(array $input): array
    {
        $dateRaw = trim((string) ($input['date_of_birth'] ?? ''));
        return [
            'full_name' => trim((string) ($input['full_name'] ?? '')),
            'username' => trim((string) ($input['username'] ?? '')),
            'email' => strtolower(trim((string) ($input['email'] ?? ''))),
            'phone_number' => trim((string) ($input['phone_number'] ?? '')),
            'date_of_birth' => $this->sanitizeDate($dateRaw),
            'date_of_birth_raw' => $dateRaw,
            'address' => trim((string) ($input['address'] ?? '')),
            'role' => strtolower(trim((string) ($input['role'] ?? ''))),
            'password' => (string) ($input['password'] ?? ''),
            'password_confirmation' => (string) ($input['password_confirmation'] ?? ''),
        ];
    }

    protected function validate(array $payload, bool $isCreate): array
    {
        $errors = [];
        $roleOptions = $this->getRoleOptions();
        $roleSlug = $this->normalizeRoleSlug($payload['role'] ?? null);
        if (!$roleSlug || !isset($roleOptions[$roleSlug])) {
            $errors['role'] = 'Vui lòng chọn vai trò hợp lệ (Giáo viên hoặc Học sinh).';
        }

        $fullNameLength = mb_strlen($payload['full_name']);
        if ($payload['full_name'] === '') {
            $errors['full_name'] = 'Họ tên không được để trống.';
        } elseif ($fullNameLength < 3) {
            $errors['full_name'] = 'Họ tên phải có ít nhất 3 ký tự.';
        }

        $usernameLength = mb_strlen($payload['username']);
        if ($payload['username'] === '') {
            $errors['username'] = 'Tên đăng nhập không được để trống.';
        } elseif ($usernameLength < 4) {
            $errors['username'] = 'Tên đăng nhập phải có ít nhất 4 ký tự.';
        } elseif (!preg_match('/^[A-Za-z0-9_.-]+$/', $payload['username'])) {
            $errors['username'] = 'Tên đăng nhập chỉ chứa chữ cái, số và ký tự . _ -';
        }

        if ($payload['email'] === '') {
            $errors['email'] = 'Email không được để trống.';
        } elseif (!filter_var($payload['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Email không đúng định dạng.';
        }

        if ($payload['date_of_birth']) {
            $dobTime = strtotime($payload['date_of_birth']);
            if (!$dobTime) {
                $errors['date_of_birth'] = 'Ngày sinh không hợp lệ.';
            } elseif ($dobTime > time()) {
                $errors['date_of_birth'] = 'Ngày sinh không thể ở tương lai.';
            }
        }

        if ($payload['phone_number'] !== '' && !preg_match('/^[0-9+\-()\s]{8,20}$/', $payload['phone_number'])) {
            $errors['phone_number'] = 'Số điện thoại không hợp lệ.';
        }

        if ($isCreate) {
            if ($payload['password'] === '') {
                $errors['password'] = 'Vui lòng nhập mật khẩu tạm thời.';
            } elseif (strlen($payload['password']) < 8) {
                $errors['password'] = 'Mật khẩu phải có ít nhất 8 ký tự.';
            }

            if ($payload['password'] !== $payload['password_confirmation']) {
                $errors['password_confirmation'] = 'Mật khẩu xác nhận không khớp.';
            }
        } else {
            if ($payload['password'] !== '' && strlen($payload['password']) < 8) {
                $errors['password'] = 'Nếu đổi mật khẩu, vui lòng nhập ít nhất 8 ký tự.';
            }
            if ($payload['password'] !== $payload['password_confirmation']) {
                $errors['password_confirmation'] = 'Mật khẩu xác nhận không khớp.';
            }
        }

        $excludeId = $payload['id'] ?? null;
        if (!isset($errors['username']) && $payload['username'] !== '') {
            $existing = $this->repository->findByUsername($payload['username'], $excludeId);
            if ($existing !== null) {
                $errors['username'] = 'Tên đăng nhập đã được sử dụng.';
            }
        }

        if (!isset($errors['email']) && $payload['email'] !== '') {
            $existing = $this->repository->findByEmail($payload['email'], $excludeId);
            if ($existing !== null) {
                $errors['email'] = 'Email đã tồn tại trong hệ thống.';
            }
        }

        return [
            'valid' => $errors === [],
            'errors' => $errors,
            'role_id' => $roleSlug && isset($roleOptions[$roleSlug]) ? $roleOptions[$roleSlug]['id'] : null,
        ];
    }

    protected function sanitizeDate(mixed $value): string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return '';
        }

        $timestamp = strtotime($value);
        if (!$timestamp) {
            return '';
        }

        return date('Y-m-d', $timestamp);
    }

    protected function normalizeRoleSlug(?string $role): ?string
    {
        if (!$role) {
            return 'teacher';
        }
        $role = strtolower(trim($role));
        if (in_array($role, ['teacher', 'student'], true)) {
            return $role;
        }
        return null;
    }

    protected function slugFromRoleName(string $roleName): ?string
    {
        $normalized = strtolower(trim($roleName));
        return match ($normalized) {
            'teacher' => 'teacher',
            'student' => 'student',
            'admin' => 'admin',
            default => null,
        };
    }

    protected function labelForRole(string $slug): string
    {
        return $slug === 'student' ? 'Học sinh' : 'Giáo viên';
    }

    protected function formatDateTime(?string $value): string
    {
        if (!$value) {
            return '';
        }
        $timestamp = strtotime($value);
        if (!$timestamp) {
            return '';
        }
        return date('d/m/Y H:i', $timestamp);
    }
}
