<?php

declare(strict_types=1);

namespace App\Repositories\Admin;

use App\Core\Database;
use App\Models\User;
use App\Repositories\Concerns\HydratesModels;
use App\Repositories\Interfaces\UserRepositoryInterface;
use PDO;
use RuntimeException;

class UserRepository implements UserRepositoryInterface
{
    use HydratesModels;

    protected PDO $pdo;

    public function __construct(Database|\Database $database)
    {
        $pdo = $database->pdo();

        if (!$pdo instanceof PDO) {
            throw new RuntimeException('Database connection is not available.');
        }

        $this->pdo = $pdo;
    }

    /**
     * @return list<User>
     */
    public function listUsers(?int $roleId = null, ?string $search = null, ?int $limit = null, ?int $offset = null): array
    {
        $allowedRoles = $this->teacherStudentRoleIds();
        if ($allowedRoles === []) {
            return [];
        }

        $params = [];
        $conditions = [];

        if ($allowedRoles !== []) {
            $placeholders = implode(', ', array_fill(0, count($allowedRoles), '?'));
            $conditions[] = 'u.role_id IN (' . $placeholders . ')';
            $params = array_merge($params, $allowedRoles);
        }

        if ($roleId && in_array($roleId, $allowedRoles, true)) {
            $conditions[] = 'u.role_id = ?';
            $params[] = $roleId;
        }

        if ($search) {
            $conditions[] = '(u.full_name LIKE ? OR u.username LIKE ? OR u.email LIKE ?)';
            $like = '%' . $search . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $sql = 'SELECT u.user_id, u.username, u.full_name, u.email, u.phone_number, u.role_id, u.date_of_birth, u.address, u.created_at, r.role_name
            FROM users u
            INNER JOIN roles r ON r.role_id = u.role_id';

        if ($conditions !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }

        $sql .= ' ORDER BY u.created_at DESC';

        if ($limit !== null) {
            $sql .= ' LIMIT ' . (int) $limit;
            if ($offset !== null) {
                $sql .= ' OFFSET ' . (int) $offset;
            }
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        /** @var list<User> $users */
        $users = $this->hydrateMany($stmt, User::class);

        return $users;
    }

    public function countUsers(?int $roleId = null, ?string $search = null): int
    {
        $allowedRoles = $this->teacherStudentRoleIds();
        if ($allowedRoles === []) {
            return 0;
        }

        $params = [];
        $conditions = [];

        if ($allowedRoles !== []) {
            $placeholders = implode(', ', array_fill(0, count($allowedRoles), '?'));
            $conditions[] = 'u.role_id IN (' . $placeholders . ')';
            $params = array_merge($params, $allowedRoles);
        }

        if ($roleId && in_array($roleId, $allowedRoles, true)) {
            $conditions[] = 'u.role_id = ?';
            $params[] = $roleId;
        }

        if ($search) {
            $conditions[] = '(u.full_name LIKE ? OR u.username LIKE ? OR u.email LIKE ?)';
            $like = '%' . $search . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $sql = 'SELECT COUNT(*) FROM users u';

        if ($conditions !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    public function find(int $id): ?User
    {
        $allowedRoles = $this->teacherStudentRoleIds();
        if ($allowedRoles === []) {
            return null;
        }

        $placeholders = implode(', ', array_fill(0, count($allowedRoles), '?'));

        $sql = 'SELECT u.*, r.role_name
            FROM users u
            INNER JOIN roles r ON r.role_id = u.role_id
            WHERE u.user_id = ? AND u.role_id IN (' . $placeholders . ')
            LIMIT 1';

        $params = array_merge([$id], $allowedRoles);
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        /** @var User|null $user */
        $user = $this->hydrateOne($stmt, User::class);

        return $user;
    }

    public function findByUsername(string $username, ?int $excludeId = null): ?User
    {
        $params = [$username];
        $sql = 'SELECT user_id, username FROM users WHERE username = ?';
        if ($excludeId) {
            $sql .= ' AND user_id != ?';
            $params[] = $excludeId;
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        /** @var User|null $user */
        $user = $this->hydrateOne($stmt, User::class);

        return $user;
    }

    public function findByEmail(string $email, ?int $excludeId = null): ?User
    {
        $params = [$email];
        $sql = 'SELECT user_id, email FROM users WHERE email = ?';
        if ($excludeId) {
            $sql .= ' AND user_id != ?';
            $params[] = $excludeId;
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        /** @var User|null $user */
        $user = $this->hydrateOne($stmt, User::class);

        return $user;
    }

    public function create(array $data): int
    {
        $sql = 'INSERT INTO users (username, password_hash, full_name, date_of_birth, email, phone_number, address, role_id, created_at)
            VALUES (:username, :password_hash, :full_name, :date_of_birth, :email, :phone_number, :address, :role_id, NOW())';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':username' => $data['username'],
            ':password_hash' => $data['password_hash'],
            ':full_name' => $data['full_name'],
            ':date_of_birth' => $data['date_of_birth'],
            ':email' => $data['email'],
            ':phone_number' => $data['phone_number'],
            ':address' => $data['address'],
            ':role_id' => $data['role_id'],
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $fields = [
            'username = :username',
            'full_name = :full_name',
            'date_of_birth = :date_of_birth',
            'email = :email',
            'phone_number = :phone_number',
            'address = :address',
            'role_id = :role_id',
        ];
        $params = [
            ':id' => $id,
            ':username' => $data['username'],
            ':full_name' => $data['full_name'],
            ':date_of_birth' => $data['date_of_birth'],
            ':email' => $data['email'],
            ':phone_number' => $data['phone_number'],
            ':address' => $data['address'],
            ':role_id' => $data['role_id'],
        ];

        if (!empty($data['password_hash'])) {
            $fields[] = 'password_hash = :password_hash';
            $params[':password_hash'] = $data['password_hash'];
        }

        $sql = 'UPDATE users SET ' . implode(', ', $fields) . ' WHERE user_id = :id';
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($params);
    }

    public function delete(int $id): bool
    {
        $allowedRoles = $this->teacherStudentRoleIds();
        if ($allowedRoles === []) {
            return false;
        }

        $placeholders = implode(', ', array_fill(0, count($allowedRoles), '?'));
        $sql = 'DELETE FROM users WHERE user_id = ? AND role_id IN (' . $placeholders . ')';
        $params = array_merge([$id], $allowedRoles);
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($params);
    }

    private function teacherStudentRoleIds(): array
    {
        $sql = 'SELECT role_id FROM roles WHERE role_name IN ("Teacher", "Student")';
        $stmt = $this->pdo->query($sql);
        $roles = $stmt->fetchAll(PDO::FETCH_COLUMN);
        return array_map('intval', $roles ?: []);
    }

    public function fetchRoleOptions(): array
    {
        $sql = 'SELECT role_id, role_name FROM roles WHERE role_name IN ("Teacher", "Student") ORDER BY role_name ASC';
        $stmt = $this->pdo->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }
}
