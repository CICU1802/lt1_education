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
$modalTitle = $modalMode === 'edit' ? 'Chỉnh sửa môn học' : 'Thêm môn học mới';
$submitLabel = $modalMode === 'edit' ? 'Lưu thay đổi' : 'Tạo môn học';
$selectedTeacherIds = $modalOld['teacher_ids'] ?? [];
if (!is_array($selectedTeacherIds)) {
    $selectedTeacherIds = [$selectedTeacherIds];
}
$selectedTeacherIds = array_values(array_unique(array_filter(array_map('intval', $selectedTeacherIds), static fn($id) => $id > 0)));
?>
<div class="modal-backdrop" id="subject-modal" role="dialog" aria-modal="true" aria-hidden="true">
    <div class="modal">
        <header class="modal__header">
            <h2 class="modal__title" data-modal-title><?= htmlspecialchars($modalTitle) ?></h2>
            <button class="modal__close" type="button" data-modal-close aria-label="Đóng">
                <?= get_icon('x', ['aria-hidden' => 'true']); ?>
            </button>
        </header>
        <section class="modal__body">
            <form id="admin-subject-form" class="modal-form" action="<?= htmlspecialchars(url_for('admin/subjects')) ?>"
                method="post" data-create-action="<?= htmlspecialchars(url_for('admin/subjects')) ?>"
                data-update-action="<?= htmlspecialchars(url_for('admin/subjects/update')) ?>" novalidate>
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
                    <label for="admin-subject-name">Tên môn học</label>
                    <input type="text" id="admin-subject-name" name="name"
                        value="<?= htmlspecialchars($modalOld['name'] ?? '') ?>" required data-field="name">
                    <p class="form-helper form-helper--error" data-error-for="name">
                        <?= !empty($modalErrors['name']) ? htmlspecialchars($modalErrors['name']) : '' ?>
                    </p>
                </div>

                <div class="form-control">
                    <label for="admin-subject-grade">Khối áp dụng</label>
                    <select id="admin-subject-grade" name="grade" class="form-control" required data-field="grade">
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
                    <label for="admin-subject-teachers">Giáo viên phụ trách</label>
                    <select id="admin-subject-teachers" name="teacher_ids[]" multiple size="6" data-field="teacher_ids"
                        aria-describedby="admin-subject-teachers-helper">
                        <?php foreach ($teacherOptions as $teacher):
                            $teacherId = (int) ($teacher['id'] ?? 0);
                            $isSelected = in_array($teacherId, $selectedTeacherIds, true);
                            ?>
                            <option value="<?= htmlspecialchars((string) $teacherId) ?>" <?= $isSelected ? 'selected' : '' ?>>
                                <?= htmlspecialchars($teacher['full_name'] ?? '') ?>    <?= !empty($teacher['email']) ? ' · ' . htmlspecialchars($teacher['email']) : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <p id="admin-subject-teachers-helper" class="form-helper">
                        Giữ Ctrl (hoặc Cmd) để chọn nhiều giáo viên. Bỏ chọn để tạm thời chưa phân công.
                    </p>
                    <p class="form-helper form-helper--error" data-error-for="teacher_ids">
                        <?= !empty($modalErrors['teacher_ids']) ? htmlspecialchars($modalErrors['teacher_ids']) : '' ?>
                    </p>
                </div>
            </form>
        </section>
        <footer class="modal__footer">
            <button class="btn btn-secondary" type="button" data-modal-close>Hủy</button>
            <button class="btn btn-primary" type="submit" form="admin-subject-form"
                data-submit-label><?= htmlspecialchars($submitLabel) ?></button>
        </footer>
    </div>
</div>

<div class="modal-backdrop" id="subject-delete-modal" role="dialog" aria-modal="true" aria-hidden="true">
    <div class="modal">
        <header class="modal__header">
            <h2 class="modal__title">Xác nhận xóa môn học</h2>
            <button class="modal__close" type="button" data-modal-close aria-label="Đóng">
                <?= get_icon('x', ['aria-hidden' => 'true']); ?>
            </button>
        </header>
        <section class="modal__body">
            <p>Bạn có chắc chắn muốn xóa môn học <strong data-subject-name></strong> khỏi hệ thống? Hành động này không
                thể hoàn tác.</p>
        </section>
        <footer class="modal__footer">
            <button class="btn btn-ghost" type="button" data-modal-close>Hủy</button>
            <button class="btn btn-danger" type="button" data-modal-confirm>Xóa môn học</button>
        </footer>
    </div>
</div>