<?php
/** @var array $classes */
/** @var array $gradeOptions */
/** @var array $filters */
/** @var array $errors */
/** @var string|null $success */
/** @var array $currentUser */
/** @var array $pagination */
/** @var array $teacherOptions */
/** @var array $formState */

$pageTitle = $pageTitle ?? 'Quản lý lớp học';
$classes = $classes ?? [];
$gradeOptions = $gradeOptions ?? [];
$filters = $filters ?? ['grade' => 'all', 'search' => ''];
$errors = $errors ?? [];
$success = $success ?? null;
$currentUser = $currentUser ?? (Session::get('user') ?? []);
$pagination = $pagination ?? ['page' => 1, 'per_page' => 10, 'total' => count($classes), 'total_pages' => 1];
$teacherOptions = $teacherOptions ?? [];
$formState = $formState ?? ['mode' => null, 'old' => null, 'errors' => []];

$gradeTabs = ['all' => 'Tất cả'];
foreach ($gradeOptions as $gradeValue => $label) {
    $gradeTabs[$gradeValue] = $label;
}

$activeGrade = array_key_exists($filters['grade'] ?? 'all', $gradeTabs)
    ? ($filters['grade'] ?? 'all')
    : 'all';

$baseUrl = url_for('admin/classes');
$buildQueryUrl = function (array $overrides = []) use ($filters, $baseUrl, $pagination) {
    $params = [
        'grade' => $filters['grade'] ?? 'all',
        'page' => $pagination['page'] ?? 1,
    ];
    if (!empty($filters['search'])) {
        $params['search'] = $filters['search'];
    }
    $params = array_merge($params, $overrides);
    return $baseUrl . '?' . http_build_query($params);
};

$queryForGrade = function (string $grade) use ($buildQueryUrl) {
    return $buildQueryUrl(['grade' => $grade, 'page' => 1]);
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
$shouldOpenModal = in_array($modalMode, ['create', 'edit'], true) && ($modalOld !== null || !empty($modalErrors));

ob_start();
?>
<section class="card">
    <div class="card__header">
        <div>
            <h2 class="card__title">Danh sách lớp học</h2>
            <p class="card__meta">Điều phối lớp học, giáo viên chủ nhiệm và sĩ số theo từng khối.</p>
        </div>
        <div class="card__actions">
            <button
                class="btn btn-primary"
                type="button"
                data-modal-target="class-modal"
                data-modal-mode="create"
            >
                + Thêm lớp học
            </button>
        </div>
    </div>

    <div class="flash-stack">
        <?php include __DIR__ . '/../../components/flash.php'; ?>
    </div>

    <div class="toolbar">
        <div class="filter-tabs" role="tablist" aria-label="Lọc theo khối lớp">
            <?php foreach ($gradeTabs as $grade => $label):
                $isActive = $grade === $activeGrade;
            ?>
                <a class="filter-tab<?= $isActive ? ' is-active' : '' ?>" href="<?= htmlspecialchars($queryForGrade($grade)) ?>" role="tab" aria-selected="<?= $isActive ? 'true' : 'false' ?>">
                    <?= htmlspecialchars($label) ?>
                </a>
            <?php endforeach; ?>
        </div>
        <form class="search-form" method="get" action="<?= htmlspecialchars($baseUrl) ?>">
            <input type="hidden" name="grade" value="<?= htmlspecialchars($activeGrade) ?>">
            <div class="input-group">
                <input
                    class="form-input"
                    type="search"
                    name="search"
                    value="<?= htmlspecialchars($filters['search'] ?? '') ?>"
                    placeholder="Tìm theo tên lớp..."
                    aria-label="Tìm kiếm lớp học"
                >
                <button class="btn btn-secondary" type="submit">Tìm kiếm</button>
            </div>
        </form>
    </div>

    <?php if (!empty($classes)): ?>
        <div class="data-table-wrapper">
            <table class="data-table">
                <thead>
                    <tr>
                        <th scope="col">Tên lớp</th>
                        <th scope="col">Khối</th>
                        <th scope="col">Giáo viên chủ nhiệm</th>
                        <th scope="col">Sĩ số</th>
                        <th scope="col" class="text-right">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($classes as $class):
                        $dataset = json_encode([
                            'id' => $class['id'],
                            'name' => $class['name'],
                            'grade' => $class['grade'],
                            'homeroom_teacher_id' => $class['homeroom_teacher_id'],
                        ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
                    ?>
                        <tr>
                            <td>
                                <div class="table-user">
                                    <a class="table-user__name" href="<?= htmlspecialchars(url_for('admin/classes/show') . '?id=' . urlencode((string)$class['id'])) ?>">
                                        <?= htmlspecialchars($class['name']) ?>
                                    </a>
                                    <span class="table-user__meta">Mã #<?= htmlspecialchars((string)$class['id']) ?></span>
                                </div>
                            </td>
                            <td>
                                <span class="tag"><?= htmlspecialchars($class['grade_label']) ?></span>
                            </td>
                            <td>
                                <?php if ($class['homeroom_teacher_name']): ?>
                                    <div class="table-user__account">
                                        <span><?= htmlspecialchars($class['homeroom_teacher_name']) ?></span>
                                        <span class="table-user__meta">ID #<?= htmlspecialchars((string)$class['homeroom_teacher_id']) ?></span>
                                    </div>
                                <?php else: ?>
                                    <span class="table-user__meta">Chưa phân công</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="table-user__meta"><?= htmlspecialchars((string)$class['student_count']) ?> học sinh</span>
                            </td>
                            <td class="table-actions">
                                <button
                                    class="btn btn-ghost btn-sm"
                                    type="button"
                                    data-modal-target="class-modal"
                                    data-modal-mode="edit"
                                    data-class='<?= htmlspecialchars($dataset) ?>'
                                >
                                    Chỉnh sửa
                                </button>
                                <form class="inline-form" method="post" action="<?= htmlspecialchars(url_for('admin/classes/delete')) ?>">
                                    <input type="hidden" name="id" value="<?= htmlspecialchars((string)$class['id']) ?>">
                                    <input type="hidden" name="redirect_grade" value="<?= htmlspecialchars($activeGrade) ?>">
                                    <input type="hidden" name="redirect_search" value="<?= htmlspecialchars($filters['search'] ?? '') ?>">
                                    <input type="hidden" name="redirect_page" value="<?= htmlspecialchars((string)$currentPage) ?>">
                                    <button
                                        class="btn btn-danger btn-sm"
                                        type="submit"
                                        data-confirm-target="class-delete-modal"
                                        data-class-name="<?= htmlspecialchars($class['name']) ?>"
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
            <h3>Chưa có lớp học phù hợp</h3>
            <p>Hãy thử thay đổi bộ lọc hoặc tạo mới lớp học để bắt đầu.</p>
            <div class="empty-state__actions">
                <button class="btn btn-primary" type="button" data-modal-target="class-modal" data-modal-mode="create">Thêm lớp học</button>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($totalItems > $perPage):
        $buildPageUrl = function (int $page) use ($buildQueryUrl) {
            return $buildQueryUrl(['page' => $page]);
        };
    ?>
        <nav class="pagination" aria-label="Phân trang lớp học">
            <p class="pagination__summary">
                Hiển thị <?= htmlspecialchars((string)$from) ?>–<?= htmlspecialchars((string)$to) ?> trong tổng số <?= htmlspecialchars((string)$totalItems) ?> lớp học.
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
                            <span class="pagination__link pagination__link--active" aria-current="page"><?= htmlspecialchars((string)$page) ?></span>
                        <?php else: ?>
                            <a class="pagination__link" href="<?= htmlspecialchars($buildPageUrl($page)) ?>"><?= htmlspecialchars((string)$page) ?></a>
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
    'activeGrade' => $activeGrade,
    'pagination' => $pagination,
];

include __DIR__ . '/partials/class-modal.php';
?>

<script>
    window.ADMIN_CLASSES_CONTEXT = <?= json_encode([
        'modal' => $modalContext,
        'filters' => $filters,
        'pagination' => $pagination,
        'routes' => [
            'create' => url_for('admin/classes'),
            'update' => url_for('admin/classes/update'),
            'delete' => url_for('admin/classes/delete'),
        ],
    ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
</script>
<script src="<?= htmlspecialchars(asset_url('js/admin-classes.js')) ?>" defer></script>

<?php
$content = ob_get_clean();
include __DIR__ . '/../../layouts/main.php';
?>
