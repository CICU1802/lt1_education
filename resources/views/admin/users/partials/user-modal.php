<?php
/** @var array $roleOptions */
/** @var array $filters */
/** @var array $modalContext */

$roleOptions = $roleOptions ?? [];
$filters = $filters ?? ['role' => 'teacher'];
$modalContext = $modalContext ?? [];

$modalOld = $modalContext['old'] ?? [];
$modalErrors = $modalContext['errors'] ?? [];
$modalMode = $modalContext['mode'] ?? 'create';
$defaultRole = $modalOld['role'] ?? ($filters['role'] ?? 'teacher');
$modalTitle = $modalMode === 'edit' ? 'Chỉnh sửa tài khoản' : 'Tạo người dùng mới';
$submitLabel = $modalMode === 'edit' ? 'Lưu thay đổi' : 'Tạo người dùng';
?>
<div class="modal-backdrop" id="user-modal" role="dialog" aria-modal="true" aria-hidden="true">
    <div class="modal">
        <header class="modal__header">
            <h2 class="modal__title" data-modal-title><?= htmlspecialchars($modalTitle) ?></h2>
            <button class="modal__close" type="button" data-modal-close aria-label="Đóng">
                <?= get_icon('x', ['aria-hidden' => 'true']); ?>
            </button>
        </header>
        <section class="modal__body">
            <form id="admin-user-form" class="modal-form" action="<?= htmlspecialchars(url_for('admin/users')) ?>"
                method="post" data-create-action="<?= htmlspecialchars(url_for('admin/users')) ?>"
                data-update-action="<?= htmlspecialchars(url_for('admin/users/update')) ?>" novalidate>
                <input type="hidden" name="id" value="<?= htmlspecialchars((string) ($modalOld['id'] ?? '')) ?>"
                    data-field="id">
                <div class="form-row form-row--two-cols">
                    <div class="form-control">
                        <label for="admin-user-role">Vai trò</label>
                        <select id="admin-user-role" name="role" class="form-control" required data-field="role">
                            <?php foreach ($roleOptions as $slug => $meta): ?>
                                <option value="<?= htmlspecialchars($slug) ?>" <?= $slug === $defaultRole ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($meta['label']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <p class="form-helper form-helper--error" data-error-for="role">
                            <?= !empty($modalErrors['role']) ? htmlspecialchars($modalErrors['role']) : '' ?>
                        </p>
                    </div>
                    <div class="form-control">
                        <label for="admin-user-full-name">Họ và tên</label>
                        <input type="text" id="admin-user-full-name" name="full_name"
                            value="<?= htmlspecialchars($modalOld['full_name'] ?? '') ?>" required
                            data-field="full_name">
                        <p class="form-helper form-helper--error" data-error-for="full_name">
                            <?= !empty($modalErrors['full_name']) ? htmlspecialchars($modalErrors['full_name']) : '' ?>
                        </p>
                    </div>
                </div>

                <div class="form-row form-row--two-cols">
                    <div class="form-control">
                        <label for="admin-user-username">Tên đăng nhập</label>
                        <input type="text" id="admin-user-username" name="username"
                            value="<?= htmlspecialchars($modalOld['username'] ?? '') ?>" required data-field="username">
                        <p class="form-helper form-helper--error" data-error-for="username">
                            <?= !empty($modalErrors['username']) ? htmlspecialchars($modalErrors['username']) : '' ?>
                        </p>
                    </div>
                    <div class="form-control">
                        <label for="admin-user-email">Email</label>
                        <input type="email" id="admin-user-email" name="email"
                            value="<?= htmlspecialchars($modalOld['email'] ?? '') ?>" required data-field="email">
                        <p class="form-helper form-helper--error" data-error-for="email">
                            <?= !empty($modalErrors['email']) ? htmlspecialchars($modalErrors['email']) : '' ?>
                        </p>
                    </div>
                </div>

                <div class="form-row form-row--two-cols">
                    <div class="form-control">
                        <label for="admin-user-phone">Số điện thoại</label>
                        <input type="text" id="admin-user-phone" name="phone_number"
                            value="<?= htmlspecialchars($modalOld['phone_number'] ?? '') ?>" data-field="phone_number">
                        <p class="form-helper form-helper--error" data-error-for="phone_number">
                            <?= !empty($modalErrors['phone_number']) ? htmlspecialchars($modalErrors['phone_number']) : '' ?>
                        </p>
                    </div>
                    <div class="form-control">
                        <label for="admin-user-dob">Ngày sinh</label>
                        <input type="date" id="admin-user-dob" name="date_of_birth"
                            value="<?= htmlspecialchars($modalOld['date_of_birth'] ?? '') ?>"
                            data-field="date_of_birth">
                        <p class="form-helper form-helper--error" data-error-for="date_of_birth">
                            <?= !empty($modalErrors['date_of_birth']) ? htmlspecialchars($modalErrors['date_of_birth']) : '' ?>
                        </p>
                    </div>
                </div>

                <div class="form-control">
                    <label for="admin-user-address">Địa chỉ</label>
                    <textarea id="admin-user-address" name="address" rows="3" data-field="address"
                        placeholder="vd: Tầng 3, khu nhà A, LT1 Campus"><?= htmlspecialchars($modalOld['address'] ?? '') ?></textarea>
                    <p class="form-helper form-helper--error" data-error-for="address">
                        <?= !empty($modalErrors['address']) ? htmlspecialchars($modalErrors['address']) : '' ?>
                    </p>
                </div>

                <div class="form-row form-row--two-cols">
                    <div class="form-control">
                        <label for="admin-user-password">Mật khẩu <span
                                data-password-hint><?= $modalMode === 'edit' ? '(để trống nếu không đổi)' : 'tạm thời' ?></span></label>
                        <input type="password" id="admin-user-password" name="password" autocomplete="new-password"
                            data-field="password">
                        <p class="form-helper form-helper--error" data-error-for="password">
                            <?= !empty($modalErrors['password']) ? htmlspecialchars($modalErrors['password']) : '' ?>
                        </p>
                        <p class="form-helper" data-helper-for="password">
                            <?= $modalMode === 'edit'
                                ? 'Để trống nếu giữ nguyên mật khẩu hiện tại.'
                                : 'Tối thiểu 8 ký tự, người dùng nên đổi sau khi đăng nhập.'
                                ?>
                        </p>
                    </div>
                    <div class="form-control">
                        <label for="admin-user-password-confirmation">Xác nhận mật khẩu</label>
                        <input type="password" id="admin-user-password-confirmation" name="password_confirmation"
                            autocomplete="new-password" data-field="password_confirmation">
                        <p class="form-helper form-helper--error" data-error-for="password_confirmation">
                            <?= !empty($modalErrors['password_confirmation']) ? htmlspecialchars($modalErrors['password_confirmation']) : '' ?>
                        </p>
                    </div>
                </div>
            </form>
        </section>
        <footer class="modal__footer">
            <button class="btn btn-secondary" type="button" data-modal-close>Hủy</button>
            <button class="btn btn-primary" type="submit" form="admin-user-form"
                data-submit-label><?= htmlspecialchars($submitLabel) ?></button>
        </footer>
    </div>
</div>

<div class="modal-backdrop" id="user-delete-modal" role="dialog" aria-modal="true" aria-hidden="true">
    <div class="modal">
        <header class="modal__header">
            <h2 class="modal__title">Xác nhận xóa tài khoản</h2>
            <button class="modal__close" type="button" data-modal-close aria-label="Đóng">
                <?= get_icon('x', ['aria-hidden' => 'true']); ?>
            </button>
        </header>
        <section class="modal__body">
            <p>Bạn có chắc chắn muốn xóa tài khoản <span data-user-name></span> khỏi hệ thống? Hành động này không thể
                hoàn tác.</p>
        </section>
        <footer class="modal__footer">
            <button class="btn btn-ghost" type="button" data-modal-close>Hủy</button>
            <button class="btn btn-danger" type="button" data-modal-confirm>Xóa tài khoản</button>
        </footer>
    </div>
</div>