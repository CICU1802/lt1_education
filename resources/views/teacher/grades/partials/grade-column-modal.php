<?php
/** @var array $subjectOptions */
/** @var int $classId */
/** @var array $modalErrors */
/** @var array $modalOld */

$modalErrors = $modalErrors ?? [];
$modalOld = $modalOld ?? [];
$modalTitle = !empty($modalOld['column_id']) ? 'Chỉnh sửa cột điểm' : 'Thêm cột điểm mới';
$submitLabel = !empty($modalOld['column_id']) ? 'Lưu thay đổi' : 'Tạo cột điểm';
?>
<div class="modal-backdrop" id="grade-column-modal" role="dialog" aria-modal="true" aria-hidden="true">
    <div class="modal">
        <header class="modal__header">
            <h2 class="modal__title" data-modal-title><?= htmlspecialchars($modalTitle) ?></h2>
            <button class="modal__close" type="button" data-modal-close aria-label="Đóng">
                <?= get_icon('x', ['aria-hidden' => 'true']); ?>
            </button>
        </header>
        <section class="modal__body">
            <form id="grade-column-form"
                class="modal-form"
                method="post"
                action="<?= htmlspecialchars(url_for('teacher/grades/store-column')) ?>"
                data-create-action="<?= htmlspecialchars(url_for('teacher/grades/store-column')) ?>"
                data-update-action="<?= htmlspecialchars(url_for('teacher/grades/update-column')) ?>"
                novalidate>
                <input type="hidden" name="class_id" value="<?= htmlspecialchars((string)$classId) ?>" data-field="class_id">
                <input type="hidden" name="column_id" value="<?= htmlspecialchars($modalOld['column_id'] ?? '') ?>" data-field="column_id">

                <div class="form-control">
                    <label for="grade-column-subject">Môn học</label>
                    <select id="grade-column-subject" 
                        name="subject_id" 
                        required
                        data-field="subject_id"
                        <?= empty($subjectOptions) ? 'disabled' : '' ?>>
                        <option value="">-- Chọn môn học --</option>
                        <?php foreach ($subjectOptions as $subject): ?>
                            <option value="<?= htmlspecialchars((string)$subject['id']) ?>"
                                <?= isset($modalOld['subject_id']) && $modalOld['subject_id'] == $subject['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($subject['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <p class="form-helper form-helper--error" data-error-for="subject_id">
                        <?= !empty($modalErrors['subject_id']) ? htmlspecialchars($modalErrors['subject_id']) : '' ?>
                    </p>
                </div>

                <div class="form-control">
                    <label for="grade-column-name">Tên cột điểm</label>
                    <input type="text" 
                        id="grade-column-name" 
                        name="column_name" 
                        value="<?= htmlspecialchars($modalOld['column_name'] ?? '') ?>"
                        placeholder="VD: Kiểm tra 15 phút, Giữa kỳ, Cuối kỳ..."
                        required
                        data-field="column_name"
                        maxlength="100">
                    <p class="form-helper form-helper--error" data-error-for="column_name">
                        <?= !empty($modalErrors['column_name']) ? htmlspecialchars($modalErrors['column_name']) : '' ?>
                    </p>
                </div>

                <div class="form-control">
                    <label for="grade-column-weight">Hệ số (Trọng số)</label>
                    <input type="number" 
                        step="0.5" 
                        min="0.5" 
                        max="10"
                        id="grade-column-weight" 
                        name="weight" 
                        value="<?= htmlspecialchars($modalOld['weight'] ?? '1') ?>"
                        placeholder="1.0"
                        required
                        data-field="weight">
                    <p class="form-helper" data-error-for="weight">
                        <?= !empty($modalErrors['weight']) ? htmlspecialchars($modalErrors['weight']) : 'Miệng=1, 15p=1, 1 tiết=2, Giữa kỳ=2, Cuối kỳ=3' ?>
                    </p>
                </div>
            </form>
        </section>
        <footer class="modal__footer">
            <button class="btn btn-secondary" type="button" data-modal-close>Hủy</button>
            <button class="btn btn-primary" type="submit" form="grade-column-form" data-submit-label><?= htmlspecialchars($submitLabel) ?></button>
        </footer>
    </div>
</div>
