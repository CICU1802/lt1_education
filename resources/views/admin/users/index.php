<?php
/** @var array $users */
/** @var array $roleOptions */
/** @var array $filters */
/** @var array $errors */
/** @var string|null $success */
/** @var array $currentUser */
/** @var array $pagination */
/** @var array $formState */

$pageTitle = $pageTitle ?? 'Quản lý người dùng';
$users = $users ?? [];
$roleOptions = $roleOptions ?? [];
$filters = $filters ?? ['role' => 'teacher', 'search' => ''];
$errors = $errors ?? [];
$success = $success ?? null;
$currentUser = $currentUser ?? (Session::get('user') ?? []);
$pagination = $pagination ?? ['page' => 1, 'per_page' => 10, 'total' => count($users), 'total_pages' => 1];
$formState = $formState ?? ['mode' => null, 'old' => null, 'errors' => []];

$roleTabs = ['all' => 'Tất cả'];
foreach ($roleOptions as $slug => $meta) {
    $roleTabs[$slug] = $meta['label'];
}

$activeRole = array_key_exists($filters['role'] ?? 'teacher', $roleTabs)
    ? $filters['role']
    : 'teacher';

$baseUsersUrl = url_for('admin/users');
$buildQueryUrl = function (array $overrides = []) use ($filters, $baseUsersUrl, $pagination) {
    $params = [
        'role' => $filters['role'] ?? 'teacher',
        'page' => $pagination['page'] ?? 1,
    ];
    if (!empty($filters['search'])) {
        $params['search'] = $filters['search'];
    }
    $params = array_merge($params, $overrides);
    return $baseUsersUrl . '?' . http_build_query($params);
};

$queryForRole = function (string $role) use ($buildQueryUrl) {
    return $buildQueryUrl(['role' => $role, 'page' => 1]);
};

$currentPage = max(1, (int)($pagination['page'] ?? 1));
$perPage = max(1, (int)($pagination['per_page'] ?? 10));
$totalItems = max(0, (int)($pagination['total'] ?? 0));
$totalPages = max(1, (int)($pagination['total_pages'] ?? 1));
$from = $totalItems > 0 ? (($currentPage - 1) * $perPage) + 1 : 0;
$to = min($totalItems, $currentPage * $perPage);

$modalMode = $formState['mode'] ?? null;
$modalOld = $formState['old'] ?? null;
$modalErrors = $formState['errors'] ?? [];
$shouldOpenModal = in_array($modalMode, ['create', 'edit'], true) && (!empty($modalErrors) || !empty($modalOld));

ob_start();
?>
<section class="card">
    <div class="card__header">
        <div>
            <h2 class="card__title">Quản lý người dùng</h2>
            <p class="card__meta">Theo dõi và thao tác với tài khoản giáo viên, học sinh trong hệ thống.</p>
        </div>
        <div class="card__actions">
            <button
                class="btn btn-secondary"
                type="button"
                data-modal-target="user-modal"
                data-modal-mode="create"
                data-role="teacher"
        >
                + Thêm giáo viên
            </button>
            <button
                class="btn btn-secondary"
                type="button"
                data-modal-target="user-modal"
                data-modal-mode="create"
                data-role="student"
        >
                + Thêm học sinh
            </button>
        </div>
    </div>

    <div class="flash-stack">
        <?php include __DIR__ . '/../../components/flash.php'; ?>
    </div>

    <div class="toolbar">
        <div class="filter-tabs" role="tablist" aria-label="Lọc theo vai trò">
            <?php foreach ($roleTabs as $slug => $label):
                $isActive = $slug === $activeRole;
            ?>
                <a class="filter-tab<?= $isActive ? ' is-active' : '' ?>" href="<?= htmlspecialchars($queryForRole($slug)) ?>" role="tab" aria-selected="<?= $isActive ? 'true' : 'false' ?>">
                    <?= htmlspecialchars($label) ?>
                </a>
            <?php endforeach; ?>
        </div>
        <form class="search-form" method="get" action="<?= htmlspecialchars($baseUsersUrl) ?>">
            <input type="hidden" name="role" value="<?= htmlspecialchars($activeRole) ?>">
            <div class="input-group">
                <input
                    class="form-input"
                    type="search"
                    name="search"
                    value="<?= htmlspecialchars($filters['search'] ?? '') ?>"
                    placeholder="Tìm theo họ tên, email hoặc username..."
                    aria-label="Tìm kiếm người dùng"
                >
                <button class="btn btn-secondary" type="submit">Tìm kiếm</button>
            </div>
        </form>
    </div>

    <?php if (!empty($users)): ?>
        <div class="data-table-wrapper">
            <table class="data-table">
                <thead>
                    <tr>
                        <th scope="col">Họ tên</th>
                        <th scope="col">Tài khoản</th>
                        <th scope="col">Liên hệ</th>
                        <th scope="col">Vai trò</th>
                        <th scope="col">Được tạo</th>
                        <th scope="col" class="text-right">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user):
                        $roleSlug = $user['role_slug'] ?? 'teacher';
                        $badgeClass = 'badge--' . $roleSlug;
                        $label = $roleTabs[$roleSlug] ?? ucfirst($roleSlug);
                        $dataset = json_encode([
                            'id' => $user['id'],
                            'full_name' => $user['full_name'],
                            'username' => $user['username'],
                            'email' => $user['email'],
                            'phone_number' => $user['phone_number'],
                            'role' => $user['role_slug'],
                            'role_id' => $user['role_id'] ?? null,
                            'date_of_birth' => $user['date_of_birth'] ?? '',
                            'address' => $user['address'] ?? '',
                        ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
                    ?>
                    <tr>
                        <td>
                            <div class="table-user">
                                <span class="table-user__name"><?= htmlspecialchars($user['full_name']) ?></span>
                                <span class="table-user__meta">ID #<?= htmlspecialchars((string)$user['id']) ?></span>
                            </div>
                        </td>
                        <td>
                            <div class="table-user__account">
                                <span><?= htmlspecialchars($user['username']) ?></span>
                                <span class="table-user__meta"><?= htmlspecialchars($user['email']) ?></span>
                            </div>
                        </td>
                        <td><?= htmlspecialchars($user['phone_number'] ?: '—') ?></td>
                        <td>
                            <span class="badge <?= htmlspecialchars($badgeClass) ?>"><?= htmlspecialchars($label) ?></span>
                        </td>
                        <td><?= htmlspecialchars($user['created_at_display'] ?: '—') ?></td>
                        <td class="table-actions">
                            <button
                                class="btn btn-ghost btn-sm"
                                type="button"
                                data-modal-target="user-modal"
                                data-modal-mode="edit"
                                data-user='<?= htmlspecialchars($dataset) ?>'
                            >
                                Chỉnh sửa
                            </button>
                            <form class="inline-form" method="post" action="<?= htmlspecialchars(url_for('admin/users/delete')) ?>">
                                <input type="hidden" name="id" value="<?= htmlspecialchars((string)$user['id']) ?>">
                                <input type="hidden" name="role" value="<?= htmlspecialchars($activeRole) ?>">
                                <button
                                    class="btn btn-danger btn-sm"
                                    type="submit"
                                    data-confirm-target="user-delete-modal"
                                    data-user-name="<?= htmlspecialchars($user['full_name']) ?>"
                                >
                                    Xóa
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <h3>Chưa có người dùng phù hợp</h3>
            <p>Hãy thử thay đổi bộ lọc hoặc tạo mới người dùng để bắt đầu.</p>
            <div class="empty-state__actions">
                <button class="btn btn-secondary" type="button" data-modal-target="user-modal" data-modal-mode="create" data-role="teacher">Thêm giáo viên</button>
                <button class="btn btn-secondary" type="button" data-modal-target="user-modal" data-modal-mode="create" data-role="student">Thêm học sinh</button>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($totalItems > $perPage):
        $buildPageUrl = function (int $page) use ($buildQueryUrl) {
            return $buildQueryUrl(['page' => $page]);
        };
    ?>
        <nav class="pagination" aria-label="Phân trang người dùng">
            <p class="pagination__summary">
                Hiển thị <?= htmlspecialchars((string) $from) ?>–<?= htmlspecialchars((string) $to) ?> trong tổng số <?= htmlspecialchars((string) $totalItems) ?> tài khoản.
            </p>
            <ul class="pagination__list">
                <li>
                    <?php if ($currentPage > 1): ?>
                        <a class="pagination__link" href="<?= htmlspecialchars($buildPageUrl($currentPage - 1)) ?>" rel="prev">Trước</a>
                    <?php else: ?>
                        <span class="pagination__link pagination__link--disabled">Trước</span>
                    <?php endif; ?>
                </li>
                <?php for ($page = 1; $page <= $totalPages; $page++): ?>
                    <li>
                        <?php if ($page === $currentPage): ?>
                            <span class="pagination__link pagination__link--active" aria-current="page"><?= htmlspecialchars((string) $page) ?></span>
                        <?php else: ?>
                            <a class="pagination__link" href="<?= htmlspecialchars($buildPageUrl($page)) ?>"><?= htmlspecialchars((string) $page) ?></a>
                        <?php endif; ?>
                    </li>
                <?php endfor; ?>
                <li>
                    <?php if ($currentPage < $totalPages): ?>
                        <a class="pagination__link" href="<?= htmlspecialchars($buildPageUrl($currentPage + 1)) ?>" rel="next">Sau</a>
                    <?php else: ?>
                        <span class="pagination__link pagination__link--disabled">Sau</span>
                    <?php endif; ?>
                </li>
            </ul>
        </nav>
    <?php endif; ?>
</section>

<?php
$modalContext = [
    'shouldOpen' => $shouldOpenModal,
    'mode' => $modalMode,
    'old' => $modalOld,
    'errors' => $modalErrors,
    'activeRole' => $activeRole,
];

include __DIR__ . '/partials/user-modal.php';
?>

<script>
    window.ADMIN_USERS_CONTEXT = <?= json_encode([
        'modal' => $modalContext,
        'roleOptions' => $roleOptions,
        'filters' => $filters,
        'routes' => [
            'create' => url_for('admin/users'),
            'update' => url_for('admin/users/update'),
            'delete' => url_for('admin/users/delete'),
        ],
    ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
</script>
<script src="<?= htmlspecialchars(asset_url('js/admin-users.js')) ?>" defer></script>

<?php
$content = ob_get_clean();
include __DIR__ . '/../../layouts/main.php';
?>
