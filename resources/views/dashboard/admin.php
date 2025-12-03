<?php
/** @var array $highlights */
/** @var string|null $success */
/** @var array $currentUser */
/** @var array $errors */
/** @var array $activityLogs */
/** @var array $announcements */

$pageTitle = $pageTitle ?? 'Bảng điều khiển Quản trị';
$success = $success ?? null;
$highlights = $highlights ?? [];
$errors = $errors ?? [];
$activityLogs = $activityLogs ?? [];
$announcements = $announcements ?? [];
$adminName = $currentUser['name'] ?? $currentUser['full_name'] ?? 'Quản trị viên';

$roleBadgeMap = [
    'Admin' => 'badge--admin',
    'Teacher' => 'badge--teacher',
    'Student' => 'badge--student',
];

$targetRoleLabels = [
    'ALL' => 'Toàn trường',
    'TEACHER' => 'Giáo viên',
    'STUDENT' => 'Học sinh',
];

$announcementApiEndpoint = url_for('api/admin/announcements');

ob_start();
?>
<section class="card">
    <h2 class="card__title">Xin chào <?= htmlspecialchars($adminName) ?>!</h2>
    <p class="card__meta">Theo dõi hoạt động toàn hệ thống, phân bổ giáo viên và cập nhật dữ liệu học sinh trong thời gian thực.</p>
    <div class="card__actions">
        <a class="btn btn-primary" href="#">Xem nhật ký hoạt động</a>
        <a class="btn btn-secondary" href="#">Quản lý người dùng</a>
    </div>
</section>

<?php if ($success || !empty($errors)): ?>
    <div class="flash-stack">
        <?php include __DIR__ . '/../components/flash.php'; ?>
    </div>
<?php endif; ?>

<?php if (!empty($highlights)): ?>
    <section class="stat-grid">
        <?php foreach ($highlights as $highlight): ?>
            <article class="card stat-card">
                <span class="stat-card__value"><?= htmlspecialchars($highlight['value']) ?></span>
                <h3 class="stat-card__title"><?= htmlspecialchars($highlight['title']) ?></h3>
                <p class="stat-card__description"><?= htmlspecialchars($highlight['description']) ?></p>
            </article>
        <?php endforeach; ?>
    </section>
<?php endif; ?>

<div class="dashboard-panels">
    <section class="card">
        <div class="card__header">
            <h3 class="card__title">Nhật ký hoạt động gần đây</h3>
            <a class="btn btn-ghost btn-sm" href="#">Xem tất cả</a>
        </div>
        <?php if (!empty($activityLogs)): ?>
            <div class="data-table-wrapper">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">Thời gian</th>
                            <th scope="col">Người thực hiện</th>
                            <th scope="col">Hành động</th>
                            <th scope="col">Chi tiết</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($activityLogs as $log): ?>
                            <?php
                                $roleName = $log['role_name'] ?? 'User';
                                $badgeClass = $roleBadgeMap[$roleName] ?? 'badge--default';
                                $timestampValue = $log['timestamp'] ?? null;
                                $timestampUnix = $timestampValue ? strtotime($timestampValue) : false;
                                $timestamp = $timestampUnix ? date('d/m/Y H:i', $timestampUnix) : '—';
                            ?>
                            <tr>
                                <td>
                                    <span class="data-table__timestamp"><?= htmlspecialchars($timestamp) ?></span>
                                </td>
                                <td>
                                    <div class="data-table__user">
                                        <span class="badge <?= htmlspecialchars($badgeClass) ?>"><?= htmlspecialchars($roleName) ?></span>
                                        <span><?= htmlspecialchars($log['full_name'] ?? 'Người dùng hệ thống') ?></span>
                                    </div>
                                </td>
                                <td>
                                    <strong><?= htmlspecialchars($log['action'] ?? '') ?></strong>
                                </td>
                                <td>
                                    <p class="data-table__details"><?= htmlspecialchars($log['details'] ?? '') ?></p>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p class="card__meta">Chưa có hoạt động mới trong 24 giờ qua.</p>
        <?php endif; ?>
    </section>

    <section class="card">
        <div class="card__header">
            <h3 class="card__title">Thông báo nổi bật</h3>
            <button class="btn btn-ghost btn-sm" type="button" id="announcement-manager-trigger" aria-haspopup="dialog" aria-controls="admin-announcement-modal">
                Quản lý thông báo
            </button>
        </div>
        <?php if (!empty($announcements)): ?>
            <ul class="announcement-list">
                <?php foreach ($announcements as $announcement): ?>
                    <?php
                        $createdValue = $announcement['created_at'] ?? null;
                        $createdUnix = $createdValue ? strtotime($createdValue) : false;
                        $createdAt = $createdUnix ? date('d/m/Y H:i', $createdUnix) : '—';
                    ?>
                    <li class="announcement-item">
                        <h4 class="announcement-item__title"><?= htmlspecialchars($announcement['title']) ?></h4>
                        <p class="announcement-item__meta">
                            <span><?= htmlspecialchars($createdAt) ?></span>
                            •
                            <span><?= htmlspecialchars($announcement['full_name'] ?? 'Hệ thống') ?></span>
                            •
                            <?php $targetLabel = $targetRoleLabels[$announcement['target_role'] ?? 'ALL'] ?? 'Toàn trường'; ?>
                            <span class="badge badge--muted">Đối tượng: <?= htmlspecialchars($targetLabel) ?></span>
                        </p>
                        <p class="announcement-item__content"><?= htmlspecialchars($announcement['content']) ?></p>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p class="card__meta">Chưa có thông báo nào được đăng gần đây.</p>
        <?php endif; ?>
    </section>
</div>

<div class="modal-backdrop" id="admin-announcement-modal" role="dialog" aria-modal="true" aria-hidden="true"
    data-list-endpoint="<?= htmlspecialchars($announcementApiEndpoint) ?>"
    data-base-endpoint="<?= htmlspecialchars($announcementApiEndpoint) ?>">
    <div class="modal modal--wide" role="document">
        <header class="modal__header">
            <div>
                <h3 class="modal__title">Quản lý thông báo hệ thống</h3>
                <p class="card__meta">Tạo, chỉnh sửa hoặc xoá thông báo gửi đến từng vai trò.</p>
            </div>
            <button class="modal__close" type="button" data-modal-close aria-label="Đóng">
                <?= get_icon('x', ['aria-hidden' => 'true']); ?>
            </button>
        </header>
        <section class="modal__body">
            <div class="notification-manager">
                <div class="notification-manager__column notification-manager__column--list">
                    <div class="notification-manager__header">
                        <h4>Thông báo đã gửi</h4>
                        <button class="btn btn-ghost btn-sm" type="button" data-announcement-refresh>Đồng bộ</button>
                    </div>
                    <div class="notification-manager__list" data-announcement-list></div>
                    <p class="notification-manager__empty" data-announcement-empty>
                        Chưa có thông báo nào. Tạo thông báo đầu tiên để bắt đầu gửi đến các vai trò.
                    </p>
                    <p class="notification-manager__loading" data-announcement-loading hidden>Đang tải danh sách thông báo…</p>
                </div>
                <div class="notification-manager__column notification-manager__column--form">
                    <h4 class="notification-manager__form-title" data-announcement-form-title>Tạo thông báo mới</h4>
                    <form id="admin-announcement-form" novalidate>
                        <input type="hidden" name="announcement_id" id="announcement-id" value="">
                        <div class="form-group">
                            <label class="form-label" for="announcement-title">Tiêu đề</label>
                            <input class="form-control" type="text" id="announcement-title" name="title" maxlength="255" required>
                            <small class="form-error" data-error-for="title"></small>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="announcement-target">Đối tượng nhận</label>
                            <select class="form-control" id="announcement-target" name="target_role" required>
                                <option value="ALL">Toàn trường</option>
                                <option value="TEACHER">Giáo viên</option>
                                <option value="STUDENT">Học sinh</option>
                            </select>
                            <small class="form-error" data-error-for="target_role"></small>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="announcement-content">Nội dung</label>
                            <textarea class="form-control" id="announcement-content" name="content" rows="4" required></textarea>
                            <small class="form-error" data-error-for="content"></small>
                        </div>
                        <p class="form-feedback" data-announcement-feedback></p>
                        <div class="form-actions">
                            <button class="btn btn-primary" type="submit" data-submit-label>Lưu thông báo</button>
                            <button class="btn btn-ghost" type="button" data-reset-form>Huỷ chỉnh sửa</button>
                        </div>
                    </form>
                </div>
            </div>
        </section>
    </div>
</div>

<?php
$content = ob_get_clean();
include __DIR__ . '/../layouts/main.php';
?>
