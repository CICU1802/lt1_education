<?php
/** @var array $errors */
/** @var array $old */
/** @var array $gradeOptions */
/** @var string $mode */
/** @var int|null $subjectId */
/** @var array $currentUser */

$pageTitle = $pageTitle ?? 'Quản lý môn học';
$errors = $errors ?? [];
$old = $old ?? [];
$gradeOptions = $gradeOptions ?? [];
$mode = $mode ?? 'create';
$subjectId = $subjectId ?? null;
$currentUser = $currentUser ?? (Session::get('user') ?? []);

$action = $mode === 'edit' ? url_for('admin/subjects/update') : url_for('admin/subjects');
$submitLabel = $mode === 'edit' ? 'Lưu thay đổi' : 'Tạo môn học';

ob_start();
?>
<section class="card">
    <div class="card__header">
        <div>
            <h2 class="card__title"><?= htmlspecialchars($mode === 'edit' ? 'Chỉnh sửa môn học' : 'Thêm môn học mới') ?>
            </h2>
            <p class="card__meta">
                <?= htmlspecialchars($mode === 'edit' ? 'Điều chỉnh thông tin môn học để đồng bộ với chương trình.' : 'Nhập thông tin môn học chuẩn để áp dụng cho toàn trường.') ?>
            </p>
        </div>
        <a class="btn btn-ghost" href="<?= htmlspecialchars(url_for('admin/subjects')) ?>">Quay lại danh sách</a>
    </div>

    <div class="flash-stack">
        <?php include __DIR__ . '/../../components/flash.php'; ?>
    </div>

    <form class="admin-form" action="<?= htmlspecialchars($action) ?>" method="post" novalidate>
        <?php if ($mode === 'edit'): ?>
            <input type="hidden" name="id" value="<?= htmlspecialchars((string) $subjectId) ?>">
        <?php endif; ?>

        <div class="form-control">
            <label for="name">Tên môn học</label>
            <input type="text" id="name" name="name" value="<?= htmlspecialchars($old['name'] ?? '') ?>" required>
            <?php if (!empty($errors['name'])): ?>
                <p class="form-helper form-helper--error"><?= htmlspecialchars($errors['name']) ?></p>
            <?php endif; ?>
        </div>

        <div class="form-control">
            <label for="grade">Khối áp dụng</label>
            <select id="grade" name="grade" class="form-control" required>
                <option value="" disabled <?= empty($old['grade']) ? 'selected' : '' ?>>-- Chọn khối --</option>
                <?php foreach ($gradeOptions as $value => $label): ?>
                    <option value="<?= htmlspecialchars($value) ?>" <?= (($old['grade'] ?? '') === (string) $value) ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if (!empty($errors['grade'])): ?>
                <p class="form-helper form-helper--error"><?= htmlspecialchars($errors['grade']) ?></p>
            <?php endif; ?>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary"><?= htmlspecialchars($submitLabel) ?></button>
            <a class="btn btn-ghost" href="<?= htmlspecialchars(url_for('admin/subjects')) ?>">Hủy</a>
        </div>
    </form>
</section>

<?php
$content = ob_get_clean();
include __DIR__ . '/../../layouts/main.php';
?>