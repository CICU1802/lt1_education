<?php
/** @var array $gradeOptions */
/** @var array $teacherOptions */
/** @var array $filters */
/** @var array $modalContext */

$gradeOptions = $gradeOptions ?? [];
$teacherOptions = $teacherOptions ?? [];
$filters = $filters ?? ['grade' => 'all'];
$modalContext = $modalContext ?? [];

$modalOld = $modalContext['old'] ?? [];
$modalErrors = $modalContext['errors'] ?? [];
$modalMode = $modalContext['mode'] ?? 'create';
$defaultGrade = $modalOld['grade'] ?? ($filters['grade'] ?? 'all');
if ($defaultGrade === 'all') {
    $defaultGrade = '';
}
$modalTitle = $modalMode === 'edit' ? 'Chỉnh sửa lớp học' : 'Thêm lớp học mới';
$submitLabel = $modalMode === 'edit' ? 'Lưu thay đổi' : 'Tạo lớp học';
$selectedTeacherId = $modalOld['homeroom_teacher_id'] ?? null;
$selectedTeacherId = $selectedTeacherId !== null ? (int) $selectedTeacherId : null;
?>
<div class="modal-backdrop" id="class-modal" role="dialog" aria-modal="true" aria-hidden="true">
    <div class="modal">
        <header class="modal__header">
            <h2 class="modal__title" data-modal-title><?= htmlspecialchars($modalTitle) ?></h2>
            <button class="modal__close" type="button" data-modal-close aria-label="Đóng">
                <?= get_icon('x', ['aria-hidden' => 'true']); ?>
            </button>
        </header>
        <section class="modal__body">
            <form id="admin-class-form" class="modal-form" action="<?= htmlspecialchars(url_for('admin/classes')) ?>"
                method="post" data-create-action="<?= htmlspecialchars(url_for('admin/classes')) ?>"
                data-update-action="<?= htmlspecialchars(url_for('admin/classes/update')) ?>" novalidate>
                <input type="hidden" name="id" value="<?= htmlspecialchars((string) ($modalOld['id'] ?? '')) ?>"
                    data-field="id">
                <input type="hidden" name="redirect_grade" value="<?= htmlspecialchars($filters['grade'] ?? 'all') ?>"
                    data-field="redirect_grade">
                <input type="hidden" name="redirect_search" value="<?= htmlspecialchars($filters['search'] ?? '') ?>"
                    data-field="redirect_search">
                <input type="hidden" name="redirect_page"
                    value="<?= htmlspecialchars((string) ($modalContext['pagination']['page'] ?? 1)) ?>"
                    data-field="redirect_page">

                <div class="form-control">
                    <label for="admin-class-name">Tên lớp học</label>
                    <input type="text" id="admin-class-name" name="name"
                        value="<?= htmlspecialchars($modalOld['name'] ?? '') ?>" required data-field="name">
                    <p class="form-helper form-helper--error" data-error-for="name">
                        <?= !empty($modalErrors['name']) ? htmlspecialchars($modalErrors['name']) : '' ?>
                    </p>
                </div>

                <div class="form-control">
                    <label for="admin-class-grade">Khối áp dụng</label>
                    <select id="admin-class-grade" name="grade" class="form-control" required data-field="grade">
                        <option value="" disabled <?= $defaultGrade === '' ? 'selected' : '' ?>>-- Chọn khối --</option>
                        <?php foreach ($gradeOptions as $value => $label): ?>
                            <option value="<?= htmlspecialchars($value) ?>" <?= ($value === ($modalOld['grade'] ?? $defaultGrade)) ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <p class="form-helper form-helper--error" data-error-for="grade">
                        <?= !empty($modalErrors['grade']) ? htmlspecialchars($modalErrors['grade']) : '' ?>
                    </p>
                </div>

                <div class="form-control">
                    <label for="admin-class-homeroom">Giáo viên chủ nhiệm</label>
                    <select id="admin-class-homeroom" name="homeroom_teacher_id" class="form-control"
                        data-field="homeroom_teacher_id">
                        <option value="">-- Chưa phân công --</option>
                        <?php foreach ($teacherOptions as $teacher):
                            $teacherId = (int) ($teacher['id'] ?? 0);
                            $teacherName = $teacher['name'] ?? '';
                            $isSelected = $selectedTeacherId !== null && $teacherId === $selectedTeacherId;
                            ?>
                            <option value="<?= htmlspecialchars((string) $teacherId) ?>" <?= $isSelected ? 'selected' : '' ?>>
                                <?= htmlspecialchars($teacherName) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <p class="form-helper form-helper--error" data-error-for="homeroom_teacher_id">
                        <?= !empty($modalErrors['homeroom_teacher_id']) ? htmlspecialchars($modalErrors['homeroom_teacher_id']) : '' ?>
                    </p>
                </div>
            </form>
        </section>
        <footer class="modal__footer">
            <button class="btn btn-secondary" type="button" data-modal-close>Hủy</button>
            <button class="btn btn-primary" type="submit" form="admin-class-form"
                data-submit-label><?= htmlspecialchars($submitLabel) ?></button>
        </footer>
    </div>
</div>

<div class="modal-backdrop" id="class-delete-modal" role="dialog" aria-modal="true" aria-hidden="true">
    <div class="modal">
        <header class="modal__header">
            <h2 class="modal__title">Xác nhận xóa lớp học</h2>
            <button class="modal__close" type="button" data-modal-close aria-label="Đóng">
                <?= get_icon('x', ['aria-hidden' => 'true']); ?>
            </button>
        </header>
        <section class="modal__body">
            <p>Bạn có chắc chắn muốn xóa lớp học <strong data-class-name></strong>? Hành động này có thể ảnh hưởng đến
                học sinh, thời khóa biểu và phân công phụ trách.</p>
        </section>
        <footer class="modal__footer">
            <button class="btn btn-ghost" type="button" data-modal-close>Hủy</button>
            <button class="btn btn-danger" type="button" data-modal-confirm>Xóa lớp học</button>
        </footer>
    </div>
</div>