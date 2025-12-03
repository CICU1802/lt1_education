<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Core\App;
use App\Core\Controller;
use App\Core\Session;
use App\Services\Admin\UserService;

class UserController extends Controller
{
    private UserService $service;

    public function __construct(?UserService $service = null)
    {
        parent::__construct();

        $this->service = $service ?? App::get(UserService::class);
    }

    public function index(): void
    {
        $this->addCss('css/admin/users.css');
        $this->addScriptArray([
            'js/admin/users-table.js',
            'js/admin/users-modal.js',
        ]);

        $role = $_GET['role'] ?? 'teacher';
        $search = trim((string) ($_GET['search'] ?? ''));
        $page = max(1, (int) ($_GET['page'] ?? 1));

        $roleOptions = $this->service->getRoleOptions();
        $normalizedRole = $role === 'all' ? 'all' : (isset($roleOptions[$role]) ? $role : 'teacher');
        $filters = [
            'role' => $normalizedRole,
            'search' => $search,
        ];

        $usersResult = $this->service->listUsers($normalizedRole, $search, $page);

        $formMode = Session::flash('form_mode');
        $formOld = Session::flash('form_old') ?? [];
        $formErrors = Session::flash('form_errors') ?? [];

        $data = [
            'pageTitle' => 'Quản lý người dùng',
            'currentUser' => Session::get('user'),
            'success' => Session::flash('success'),
            'errors' => Session::flash('errors') ?? [],
            'users' => $usersResult['data'],
            'roleOptions' => $roleOptions,
            'filters' => $filters,
            'pagination' => $usersResult['pagination'],
            'formState' => [
                'mode' => $formMode,
                'old' => $formOld,
                'errors' => $formErrors,
            ],
        ];

        $this->render('admin/users/index', $data);
    }

    public function create(): void
    {
        $role = $_GET['role'] ?? 'teacher';
        $roleOptions = $this->service->getRoleOptions();
        if ($role === 'all' || !isset($roleOptions[$role])) {
            $role = 'teacher';
        }

        $old = Session::flash('old') ?? ['role' => $role];
        if (!isset($old['role'])) {
            $old['role'] = $role;
        }

        Session::flash('form_mode', 'create');
        Session::flash('form_old', $old);
        Session::flash('form_errors', Session::flash('errors') ?? []);

        header('Location: ' . url_for('admin/users') . '?role=' . urlencode($role));
        exit;
    }

    public function store(): void
    {
        $this->ensurePostRequest('admin/users');

        $input = $_POST;
        $result = $this->service->createUser($input);
        $role = strtolower(trim($input['role'] ?? 'teacher'));
        $redirectRole = $role === 'all' ? 'teacher' : $role;

        if (!$result['success']) {
            Session::flash('form_mode', 'create');
            Session::flash('form_errors', $result['errors']);
            Session::flash('form_old', $this->filteredOld($result['data'] ?? $input));
            header('Location: ' . url_for('admin/users') . '?role=' . urlencode($redirectRole));
            exit;
        }

        Session::flash('success', 'Tạo người dùng mới thành công.');
        header('Location: ' . url_for('admin/users') . '?role=' . urlencode($redirectRole));
        exit;
    }

    public function edit(): void
    {
        $id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
        if ($id <= 0) {
            Session::flash('errors', ['Không xác định được người dùng cần chỉnh sửa.']);
            header('Location: ' . url_for('admin/users'));
            exit;
        }

        $user = $this->service->getUser($id);
        if (!$user) {
            Session::flash('errors', ['Người dùng không tồn tại hoặc không thuộc phạm vi quản lý.']);
            header('Location: ' . url_for('admin/users'));
            exit;
        }

        $roleOptions = $this->service->getRoleOptions();
        $old = Session::flash('old') ?? $this->filteredOld(array_merge($user, ['role' => $user['role_slug']]));
        if (!isset($old['role'])) {
            $old['role'] = $user['role_slug'];
        }

        Session::flash('form_mode', 'edit');
        Session::flash('form_old', array_merge($old, ['id' => $id]));
        Session::flash('form_errors', Session::flash('errors') ?? []);

        header('Location: ' . url_for('admin/users') . '?role=' . urlencode($user['role_slug']));
        exit;
    }

    public function update(): void
    {
        $this->ensurePostRequest('admin/users');
        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            Session::flash('errors', ['Thiếu mã người dùng cần cập nhật.']);
            header('Location: ' . url_for('admin/users'));
            exit;
        }

        $input = $_POST;
        $result = $this->service->updateUser($id, $input);
        $role = strtolower(trim($input['role'] ?? 'teacher'));
        $redirectRole = $role === 'all' ? 'teacher' : $role;

        if (!$result['success']) {
            $old = $this->filteredOld($result['data'] ?? $input);
            $old['id'] = $id;
            Session::flash('form_mode', 'edit');
            Session::flash('form_errors', $result['errors']);
            Session::flash('form_old', $old);
            header('Location: ' . url_for('admin/users') . '?role=' . urlencode($redirectRole));
            exit;
        }

        Session::flash('success', 'Cập nhật thông tin người dùng thành công.');
        header('Location: ' . url_for('admin/users') . '?role=' . urlencode($redirectRole));
        exit;
    }

    public function destroy(): void
    {
        $this->ensurePostRequest('admin/users');
        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            Session::flash('errors', ['Thiếu mã người dùng cần xóa.']);
            header('Location: ' . url_for('admin/users'));
            exit;
        }

        $role = strtolower(trim($_POST['role'] ?? 'teacher'));
        $redirectRole = $role === 'all' ? 'teacher' : $role;

        $result = $this->service->deleteUser($id);
        if ($result['success']) {
            Session::flash('success', 'Đã xóa người dùng khỏi hệ thống.');
        } else {
            Session::flash('errors', ['Không thể xóa người dùng. Vui lòng thử lại.']);
        }

        header('Location: ' . url_for('admin/users') . '?role=' . urlencode($redirectRole));
        exit;
    }

    protected function ensurePostRequest(string $fallback): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            header('Location: ' . url_for($fallback));
            exit;
        }
    }

    protected function filteredOld(array $input): array
    {
        $filtered = $input;
        unset($filtered['password'], $filtered['password_confirmation']);
        if (isset($filtered['date_of_birth_raw'])) {
            $filtered['date_of_birth'] = $filtered['date_of_birth_raw'];
            unset($filtered['date_of_birth_raw']);
        }
        return $filtered;
    }
}
