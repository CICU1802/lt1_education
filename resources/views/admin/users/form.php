<?php
/** @var array $errors */
/** @var array $old */
/** @var array $roleOptions */
/** @var string $mode */
/** @var int|null $userId */
/** @var array $currentUser */

$pageTitle = $pageTitle ?? 'Quản lý người dùng';
$errors = $errors ?? [];
$old = $old ?? [];
$roleOptions = $roleOptions ?? [];
$mode = $mode ?? 'create';
$userId = $userId ?? null;
$currentUser = $currentUser ?? (Session::get('user') ?? []);

$action = $mode === 'edit' ? url_for('admin/users/update') : url_for('admin/users');
$submitLabel = $mode === 'edit' ? 'Lưu thay đổi' : 'Tạo người dùng';
$activeRole = $old['role'] ?? 'teacher';
$roleLabel = $roleOptions[$activeRole]['label'] ?? 'người dùng';

ob_start();
?>
<section class="card">
    <div class="card__header">
        <div>
            <h2 class="card__title">
                <?= htmlspecialchars($mode === 'edit' ? 'Chỉnh sửa ' . strtolower($roleLabel) : 'Tạo người dùng mới') ?>
            </h2>
            <p class="card__meta">
                <?= htmlspecialchars($mode === 'edit' ? 'Cập nhật thông tin để đảm bảo dữ liệu chính xác.' : 'Nhập đầy đủ thông tin để tạo tài khoản truy cập hệ thống.') ?>
            </p>
        </div>
        <a class="btn btn-ghost"
            href="<?= htmlspecialchars(url_for('admin/users') . '?role=' . urlencode($activeRole)) ?>">Quay lại danh
            sách</a>
    </div>

    <div class="flash-stack">
        <?php include __DIR__ . '/../../components/flash.php'; ?>
    </div>

    <form class="admin-form" action="<?= htmlspecialchars($action) ?>" method="post" novalidate>
        <?php if ($mode === 'edit'): ?>
            <input type="hidden" name="id" value="<?= htmlspecialchars((string) $userId) ?>">
        <?php endif; ?>

        <div class="form-row form-row--two-cols">
            <div class="form-control">
                <label for="role">Vai trò</label>
                <select id="role" name="role" class="form-control" required>
                    <?php foreach ($roleOptions as $slug => $meta): ?>
                        <option value="<?= htmlspecialchars($slug) ?>" <?= $slug === $activeRole ? 'selected' : '' ?>>
                            <?= htmlspecialchars($meta['label']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if (!empty($errors['role'])): ?>
                    <p class="form-helper form-helper--error"><?= htmlspecialchars($errors['role']) ?></p>
                <?php endif; ?>
            </div>
            <div class="form-control">
                <label for="full_name">Họ và tên</label>
                <input type="text" id="full_name" name="full_name"
                    value="<?= htmlspecialchars($old['full_name'] ?? '') ?>" required>
                <?php if (!empty($errors['full_name'])): ?>
                    <p class="form-helper form-helper--error"><?= htmlspecialchars($errors['full_name']) ?></p>
                <?php endif; ?>
            </div>
        </div>

        <div class="form-row form-row--two-cols">
            <div class="form-control">
                <label for="username">Tên đăng nhập</label>
                <input type="text" id="username" name="username" value="<?= htmlspecialchars($old['username'] ?? '') ?>"
                    required>
                <?php if (!empty($errors['username'])): ?>
                    <p class="form-helper form-helper--error"><?= htmlspecialchars($errors['username']) ?></p>
                <?php endif; ?>
            </div>
            <div class="form-control">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="<?= htmlspecialchars($old['email'] ?? '') ?>"
                    required>
                <?php if (!empty($errors['email'])): ?>
                    <p class="form-helper form-helper--error"><?= htmlspecialchars($errors['email']) ?></p>
                <?php endif; ?>
            </div>
        </div>

        <div class="form-row form-row--two-cols">
            <div class="form-control">
                <label for="phone_number">Số điện thoại</label>
                <input type="text" id="phone_number" name="phone_number"
                    value="<?= htmlspecialchars($old['phone_number'] ?? '') ?>">
                <?php if (!empty($errors['phone_number'])): ?>
                    <p class="form-helper form-helper--error"><?= htmlspecialchars($errors['phone_number']) ?></p>
                <?php endif; ?>
            </div>
            <div class="form-control">
                <label for="date_of_birth">Ngày sinh</label>
                <input type="date" id="date_of_birth" name="date_of_birth"
                    value="<?= htmlspecialchars($old['date_of_birth'] ?? '') ?>">
                <?php if (!empty($errors['date_of_birth'])): ?>
                    <p class="form-helper form-helper--error"><?= htmlspecialchars($errors['date_of_birth']) ?></p>
                <?php endif; ?>
            </div>
        </div>

        <div class="form-control">
            <label for="address">Địa chỉ</label>
            <textarea id="address" name="address" rows="3"
                placeholder="vd: Tầng 3, khu nhà A, LT1 Campus"><?= htmlspecialchars($old['address'] ?? '') ?></textarea>
            <?php if (!empty($errors['address'])): ?>
                <p class="form-helper form-helper--error"><?= htmlspecialchars($errors['address']) ?></p>
            <?php endif; ?>
        </div>

        <div class="form-row form-row--two-cols">
            <div class="form-control">
                <label for="password">Mật khẩu <?= $mode === 'edit' ? '(để trống nếu không đổi)' : 'tạm thời' ?></label>
                <input type="password" id="password" name="password" autocomplete="new-password">
                <?php if (!empty($errors['password'])): ?>
                    <p class="form-helper form-helper--error"><?= htmlspecialchars($errors['password']) ?></p>
                <?php elseif ($mode === 'edit'): ?>
                    <p class="form-helper">Để trống nếu giữ nguyên mật khẩu hiện tại.</p>
                <?php else: ?>
                    <p class="form-helper">Tối thiểu 8 ký tự, quản trị viên nên nhắc người dùng đổi sau khi đăng nhập.</p>
                <?php endif; ?>
            </div>
            <div class="form-control">
                <label for="password_confirmation">Xác nhận mật khẩu</label>
                <input type="password" id="password_confirmation" name="password_confirmation"
                    autocomplete="new-password">
                <?php if (!empty($errors['password_confirmation'])): ?>
                    <p class="form-helper form-helper--error"><?= htmlspecialchars($errors['password_confirmation']) ?></p>
                <?php endif; ?>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary"><?= htmlspecialchars($submitLabel) ?></button>
            <a class="btn btn-ghost"
                href="<?= htmlspecialchars(url_for('admin/users') . '?role=' . urlencode($activeRole)) ?>">Hủy</a>
        </div>
    </form>
</section>

<?php
$content = ob_get_clean();
include __DIR__ . '/../../layouts/main.php';
?>