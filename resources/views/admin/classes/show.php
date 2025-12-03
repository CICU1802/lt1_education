<?php
/** @var array $class */
/** @var array $students */
/** @var array $studentPagination */
/** @var string $studentSearch */
/** @var array $availableStudents */
/** @var array $errors */
/** @var string|null $success */
/** @var array $modalState */
/** @var array $currentUser */

$pageTitle = $pageTitle ?? 'Chi tiết lớp';
$class = $class ?? null;
$students = $students ?? [];
$studentPagination = $studentPagination ?? ['page' => 1, 'per_page' => 12, 'total' => count($students), 'total_pages' => 1];
$studentSearch = $studentSearch ?? '';
$availableStudents = $availableStudents ?? [];
$errors = $errors ?? [];
$success = $success ?? null;
$currentUser = $currentUser ?? (Session::get('user') ?? []);
$modalState = $modalState ?? ['open' => null, 'errors' => []];

$currentPage = max(1, (int)($studentPagination['page'] ?? 1));
$perPage = max(1, (int)($studentPagination['per_page'] ?? 12));
$totalItems = max(0, (int)($studentPagination['total'] ?? 0));
$totalPages = max(1, (int)($studentPagination['total_pages'] ?? 1));
$from = $totalItems > 0 ? (($currentPage - 1) * $perPage) + 1 : 0;
$to = min($totalItems, $currentPage * $perPage);

$studentListUrl = url_for('admin/classes/show') . '?id=' . urlencode((string)($class['id'] ?? 0));

ob_start();
?>
<section class="card">
    <div class="card__header">
        <div>
            <h2 class="card__title">Thông tin lớp <?= htmlspecialchars($class['name'] ?? '') ?></h2>
            <p class="card__meta">Khối <?= htmlspecialchars($class['grade_label'] ?? '') ?> · <?= htmlspecialchars((string)($class['student_count'] ?? 0)) ?> học sinh</p>
        </div>
        <div class="card__actions">
            <a class="btn btn-ghost" href="<?= htmlspecialchars(url_for('admin/classes')) ?>">Quay lại danh sách</a>
        </div>
    </div>

    <div class="flash-stack">
        <?php include __DIR__ . '/../../components/flash.php'; ?>
    </div>

    <div class="grid grid--two">
        <section class="info-tile">
            <h3 class="info-tile__title">Giáo viên chủ nhiệm</h3>
            <?php if (!empty($class['homeroom_teacher_name'])): ?>
                <p class="info-tile__value"><?= htmlspecialchars($class['homeroom_teacher_name']) ?></p>
                <ul class="info-tile__meta">
                    <?php if (!empty($class['homeroom_teacher_email'])): ?>
                        <li>Email: <?= htmlspecialchars($class['homeroom_teacher_email']) ?></li>
                    <?php endif; ?>
                    <?php if (!empty($class['homeroom_teacher_phone'])): ?>
                        <li>Điện thoại: <?= htmlspecialchars($class['homeroom_teacher_phone']) ?></li>
                    <?php endif; ?>
                </ul>
            <?php else: ?>
                <p class="info-tile__value info-tile__value--muted">Chưa phân công</p>
            <?php endif; ?>
        </section>
        <section class="info-tile">
            <h3 class="info-tile__title">Phân công môn học</h3>
            <?php if (!empty($class['subjects'])): ?>
                <ul class="info-list">
                    <?php foreach ($class['subjects'] as $subject): ?>
                        <li class="info-list__item">
                            <div>
                                <strong><?= htmlspecialchars($subject['subject_name']) ?></strong>
                                <span class="info-list__meta">Khối <?= htmlspecialchars($subject['grade']) ?></span>
                            </div>
                            <div>
                                <?php if (!empty($subject['assigned_teacher_name'])): ?>
                                    <span class="info-list__value"><?= htmlspecialchars($subject['assigned_teacher_name']) ?></span>
                                <?php else: ?>
                                    <span class="info-list__value info-list__value--muted">Chưa phân công giáo viên</span>
                                <?php endif; ?>
                                <?php if (!empty($subject['available_teachers'])): ?>
                                    <p class="info-list__helper">Đề xuất: <?= htmlspecialchars(implode(', ', $subject['available_teachers'])) ?></p>
                                <?php endif; ?>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p class="info-tile__value info-tile__value--muted">Chưa có môn học nào được gắn với lớp này.</p>
            <?php endif; ?>
        </section>
    </div>
</section>

<section class="card">
    <div class="card__header">
        <div>
            <h3 class="card__title">Danh sách học sinh</h3>
            <p class="card__meta">Quản lý học sinh thuộc lớp <?= htmlspecialchars($class['name'] ?? '') ?>.</p>
        </div>
        <div class="card__actions">
            <button
                class="btn btn-primary"
                type="button"
                data-modal-target="class-enroll-modal"
                <?= empty($availableStudents) ? 'disabled' : '' ?>
            >
                + Thêm học sinh
            </button>
        </div>
    </div>

    <div class="toolbar">
        <form class="search-form" method="get" action="<?= htmlspecialchars($studentListUrl) ?>">
            <input type="hidden" name="id" value="<?= htmlspecialchars((string)($class['id'] ?? 0)) ?>">
            <div class="input-group">
                <input
                    class="form-input"
                    type="search"
                    name="student_search"
                    value="<?= htmlspecialchars($studentSearch) ?>"
                    placeholder="Tìm theo tên hoặc email học sinh..."
                    aria-label="Tìm kiếm học sinh"
                >
                <button class="btn btn-secondary" type="submit">Tìm kiếm</button>
            </div>
        </form>
    </div>

    <?php if (!empty($students)): ?>
        <div class="data-table-wrapper">
            <table class="data-table">
                <thead>
                    <tr>
                        <th scope="col">Học sinh</th>
                        <th scope="col">Liên lạc</th>
                        <th scope="col" class="text-right">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($students as $student): ?>
                        <tr>
                            <td>
                                <div class="table-user">
                                    <span class="table-user__name"><?= htmlspecialchars($student['full_name']) ?></span>
                                    <span class="table-user__meta">Mã học sinh #<?= htmlspecialchars((string)$student['id']) ?></span>
                                </div>
                            </td>
                            <td>
                                <div class="table-user__account">
                                    <span><?= htmlspecialchars($student['email']) ?></span>
                                    <?php if (!empty($student['phone_number'])): ?>
                                        <span class="table-user__meta"><?= htmlspecialchars($student['phone_number']) ?></span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td class="table-actions">
                                <form class="inline-form" method="post" action="<?= htmlspecialchars(url_for('admin/classes/unenroll')) ?>">
                                    <input type="hidden" name="class_id" value="<?= htmlspecialchars((string)($class['id'] ?? 0)) ?>">
                                    <input type="hidden" name="student_id" value="<?= htmlspecialchars((string)$student['id']) ?>">
                                    <input type="hidden" name="redirect_student_search" value="<?= htmlspecialchars($studentSearch) ?>">
                                    <input type="hidden" name="redirect_student_page" value="<?= htmlspecialchars((string)$currentPage) ?>">
                                    <button
                                        class="btn btn-danger btn-sm"
                                        type="submit"
                                        data-confirm-target="class-unenroll-modal"
                                        data-student-name="<?= htmlspecialchars($student['full_name']) ?>"
                                    >
                                        Xóa khỏi lớp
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
            <h3>Chưa có học sinh nào trong lớp</h3>
            <p>Hãy thêm học sinh vào lớp để bắt đầu theo dõi.</p>
            <div class="empty-state__actions">
                <button class="btn btn-primary" type="button" data-modal-target="class-enroll-modal" <?= empty($availableStudents) ? 'disabled' : '' ?>>Thêm học sinh</button>
            </div>
        </div>
                // Removed helper include

    <?php if ($totalItems > $perPage):
        $buildPageUrl = function (int $page) use ($studentListUrl, $studentSearch, $class) {
            $query = [
                'id' => $class['id'] ?? 0,
                'student_page' => $page,
            ];
            if ($studentSearch !== '') {
                $query['student_search'] = $studentSearch;
            }
            return $studentListUrl . '&' . http_build_query($query);
        };
    ?>
        <nav class="pagination" aria-label="Phân trang học sinh">
            <p class="pagination__summary">
                Hiển thị <?= htmlspecialchars((string)$from) ?>–<?= htmlspecialchars((string)$to) ?> trong tổng số <?= htmlspecialchars((string)$totalItems) ?> học sinh.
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
$modalErrors = $modalState['errors'] ?? [];
$shouldOpenEnrollModal = ($modalState['open'] ?? null) === 'enroll';
?>
<div class="modal-backdrop" id="class-enroll-modal" role="dialog" aria-modal="true" aria-hidden="true">
    <div class="modal">
        <header class="modal__header">
            <h2 class="modal__title">Thêm học sinh vào lớp</h2>
            <button class="modal__close" type="button" data-modal-close aria-label="Đóng">
                <?= get_icon('x', ['aria-hidden' => 'true']); ?>
            </button>
        </header>
        <section class="modal__body">
            <?php if (!empty($availableStudents)): ?>
                <form id="admin-class-enroll-form" class="modal-form" method="post" action="<?= htmlspecialchars(url_for('admin/classes/enroll')) ?>">
                    <input type="hidden" name="class_id" value="<?= htmlspecialchars((string)($class['id'] ?? 0)) ?>">
                    <input type="hidden" name="redirect_student_search" value="<?= htmlspecialchars($studentSearch) ?>">
                    <input type="hidden" name="redirect_student_page" value="<?= htmlspecialchars((string)$currentPage) ?>">
                    <div class="form-control">
                        <label for="admin-class-enroll-select">Chọn học sinh</label>
                        <select id="admin-class-enroll-select" name="student_id" required size="7">
                            <option value="" disabled selected>-- Chọn học sinh --</option>
                            <?php foreach ($availableStudents as $studentOption): ?>
                                <option value="<?= htmlspecialchars((string)$studentOption['id']) ?>">
                                    <?= htmlspecialchars($studentOption['full_name']) ?> · <?= htmlspecialchars($studentOption['email']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <p class="form-helper form-helper--error" data-modal-error>
                            <?= !empty($modalErrors) ? htmlspecialchars(implode(' ', $modalErrors)) : '' ?>
                        </p>
                    </div>
                </form>
            <?php else: ?>
                <p>Không còn học sinh nào đủ điều kiện để thêm vào lớp này. Hãy tạo học sinh mới hoặc chuyển từ lớp khác.</p>
            <?php endif; ?>
        </section>
        <footer class="modal__footer">
            <button class="btn btn-secondary" type="button" data-modal-close>Hủy</button>
            <button class="btn btn-primary" type="submit" form="admin-class-enroll-form" <?= empty($availableStudents) ? 'disabled' : '' ?>>Thêm học sinh</button>
        </footer>
    </div>
</div>

<div class="modal-backdrop" id="class-unenroll-modal" role="dialog" aria-modal="true" aria-hidden="true">
    <div class="modal">
        <header class="modal__header">
            <h2 class="modal__title">Xóa học sinh khỏi lớp</h2>
            <button class="modal__close" type="button" data-modal-close aria-label="Đóng">
                <?= get_icon('x', ['aria-hidden' => 'true']); ?>
            </button>
        </header>
        <section class="modal__body">
            <p>Bạn có chắc chắn muốn xóa học sinh <strong data-student-name></strong> khỏi lớp <?= htmlspecialchars($class['name'] ?? '') ?>?</p>
        </section>
        <footer class="modal__footer">
            <button class="btn btn-ghost" type="button" data-modal-close>Hủy</button>
            <button class="btn btn-danger" type="button" data-modal-confirm>Xóa học sinh</button>
        </footer>
    </div>
</div>

<script>
    window.ADMIN_CLASS_VIEW_CONTEXT = <?= json_encode([
        'modal' => [
            'open' => $shouldOpenEnrollModal,
            'errors' => $modalErrors,
        ],
    ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
</script>
<script src="<?= htmlspecialchars(asset_url('js/admin-class-view.js')) ?>" defer></script>

<?php
$content = ob_get_clean();
include __DIR__ . '/../../layouts/main.php';
?>
