<?php
/** @var array $errors */
/** @var array $old */
/** @var array $gradeOptions */
/** @var array $teacherOptions */
/** @var string $mode */
/** @var int|null $classId */
/** @var array $currentUser */

$pageTitle = $pageTitle ?? 'Quản lý lớp học';
$errors = $errors ?? [];
$old = $old ?? [];
$gradeOptions = $gradeOptions ?? [];
$teacherOptions = $teacherOptions ?? [];
$mode = $mode ?? 'create';
$classId = $classId ?? null;
$currentUser = $currentUser ?? (Session::get('user') ?? []);

$action = $mode === 'edit' ? url_for('admin/classes/update') : url_for('admin/classes');
$submitLabel = $mode === 'edit' ? 'Lưu thay đổi' : 'Tạo lớp học';

ob_start();
?>
<section class="card">
    <div class="card__header">
        <div>
            <h2 class="card__title"><?= htmlspecialchars($mode === 'edit' ? 'Chỉnh sửa lớp học' : 'Thêm lớp học mới') ?>
            </h2>
            <p class="card__meta">
                <?= htmlspecialchars($mode === 'edit' ? 'Điều chỉnh thông tin lớp học và phân công giáo viên chủ nhiệm.' : 'Nhập thông tin chuẩn cho lớp học mới.') ?>
            </p>
        </div>
        <a class="btn btn-ghost" href="<?= htmlspecialchars(url_for('admin/classes')) ?>">Quay lại danh sách</a>
    </div>

    <div class="flash-stack">
        <?php include __DIR__ . '/../../components/flash.php'; ?>
    </div>

    <form class="admin-form" action="<?= htmlspecialchars($action) ?>" method="post" novalidate>
        <?php if ($mode === 'edit'): ?>
            <input type="hidden" name="id" value="<?= htmlspecialchars((string) $classId) ?>">
        <?php endif; ?>

        <div class="form-row form-row--two-cols">
            <div class="form-control">
                <label for="name">Tên lớp</label>
                <input type="text" id="name" name="name" value="<?= htmlspecialchars($old['name'] ?? '') ?>" required>
                <?php if (!empty($errors['name'])): ?>
                    <p class="form-helper form-helper--error"><?= htmlspecialchars($errors['name']) ?></p>
                <?php endif; ?>
            </div>
            <div class="form-control">
                <label for="grade">Khối</label>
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
        </div>

        <div class="form-control">
            <label for="homeroom_teacher_id">Giáo viên chủ nhiệm</label>
            <select id="homeroom_teacher_id" name="homeroom_teacher_id" class="form-control">
                <option value="">-- Chưa phân công --</option>
                <?php foreach ($teacherOptions as $teacher): ?>
                    <option value="<?= htmlspecialchars((string) $teacher['id']) ?>" <?= (isset($old['homeroom_teacher_id']) && (string) $old['homeroom_teacher_id'] === (string) $teacher['id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($teacher['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if (!empty($errors['homeroom_teacher_id'])): ?>
                <p class="form-helper form-helper--error"><?= htmlspecialchars($errors['homeroom_teacher_id']) ?></p>
            <?php else: ?>
                <p class="form-helper">Có thể để trống và phân công sau.</p>
            <?php endif; ?>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary"><?= htmlspecialchars($submitLabel) ?></button>
            <a class="btn btn-ghost" href="<?= htmlspecialchars(url_for('admin/classes')) ?>">Hủy</a>
        </div>
    </form>
</section>

<?php
$content = ob_get_clean();
include __DIR__ . '/../../layouts/main.php';
?>