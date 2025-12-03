<?php
/** @var array $classOptions */
/** @var array $dayOptions */
/** @var array $filters */
/** @var array $formState */

$classOptions = $classOptions ?? [];
$dayOptions = $dayOptions ?? [];
$filters = $filters ?? ['class' => null, 'day' => null, 'search' => null];
$formState = $formState ?? ['mode' => null, 'old' => [], 'errors' => [], 'subjectOptions' => [], 'teacherOptions' => []];

$modalMode = $formState['mode'] ?? null;
$modalOld = $formState['old'] ?? [];
$modalErrors = $formState['errors'] ?? [];
$subjectOptions = $formState['subjectOptions'] ?? [];
$teacherOptions = $formState['teacherOptions'] ?? [];

$selectedClass = isset($modalOld['class_id']) ? (string) $modalOld['class_id'] : '';
$selectedSubject = isset($modalOld['subject_id']) ? (string) $modalOld['subject_id'] : '';
$selectedTeacher = isset($modalOld['teacher_id']) ? (string) $modalOld['teacher_id'] : '';
$selectedDay = isset($modalOld['day_of_week']) ? (string) $modalOld['day_of_week'] : '';
$startTime = isset($modalOld['start_time']) ? (string) $modalOld['start_time'] : '';
$endTime = isset($modalOld['end_time']) ? (string) $modalOld['end_time'] : '';
$scheduleId = isset($modalOld['id']) ? (string) $modalOld['id'] : '';

$modalTitle = $modalMode === 'edit' ? 'Chỉnh sửa lịch học' : 'Thêm lịch học mới';
$submitLabel = $modalMode === 'edit' ? 'Lưu thay đổi' : 'Tạo lịch học';

$redirectClass = isset($filters['class']) && $filters['class'] ? (string) $filters['class'] : '';
$redirectDay = isset($filters['day']) && $filters['day'] ? (string) $filters['day'] : '';
$redirectSearch = isset($filters['search']) ? (string) $filters['search'] : '';
?>
<div class="modal-backdrop" id="schedule-modal" role="dialog" aria-modal="true" aria-hidden="true">
    <div class="modal">
        <header class="modal__header">
            <h2 class="modal__title" data-modal-title><?= htmlspecialchars($modalTitle) ?></h2>
            <button class="modal__close" type="button" data-modal-close aria-label="Đóng">
                <?= get_icon('x', ['aria-hidden' => 'true']); ?>
            </button>
        </header>
        <section class="modal__body">
            <form id="admin-schedule-form" class="modal-form"
                action="<?= htmlspecialchars(url_for('admin/schedules')) ?>" method="post" data-schedule-form="true"
                data-options-endpoint="<?= htmlspecialchars(url_for('admin/schedules/options')) ?>" novalidate>
                <input type="hidden" name="id" value="<?= htmlspecialchars($scheduleId) ?>" data-field="id">
                <input type="hidden" name="redirect_class" value="<?= htmlspecialchars($redirectClass) ?>"
                    data-field="redirect_class">
                <input type="hidden" name="redirect_day" value="<?= htmlspecialchars($redirectDay) ?>"
                    data-field="redirect_day">
                <input type="hidden" name="redirect_search" value="<?= htmlspecialchars($redirectSearch) ?>"
                    data-field="redirect_search">

                <div class="form-row form-row--two-cols">
                    <div class="form-control">
                        <label for="admin-schedule-class">Lớp học</label>
                        <select id="admin-schedule-class" name="class_id" class="form-control" required
                            data-field="class_id">
                            <option value="" disabled <?= $selectedClass === '' ? 'selected' : '' ?>>-- Chọn lớp học --
                            </option>
                            <?php foreach ($classOptions as $classOption): ?>
                                <?php $classId = (string) ($classOption['id'] ?? ''); ?>
                                <option value="<?= htmlspecialchars($classId) ?>" <?= $selectedClass === $classId ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($classOption['label'] ?? ($classOption['name'] ?? $classId)) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <p class="form-helper form-helper--error" data-error-for="class_id">
                            <?= !empty($modalErrors['class_id']) ? htmlspecialchars($modalErrors['class_id']) : '' ?>
                        </p>
                    </div>
                    <div class="form-control">
                        <label for="admin-schedule-subject">Môn học</label>
                        <select id="admin-schedule-subject" name="subject_id" class="form-control" required
                            data-field="subject_id">
                            <option value="" disabled <?= $selectedSubject === '' ? 'selected' : '' ?>>-- Chọn môn học --
                            </option>
                            <?php foreach ($subjectOptions as $subject): ?>
                                <?php $subjectId = (string) ($subject['id'] ?? ''); ?>
                                <option value="<?= htmlspecialchars($subjectId) ?>" <?= $selectedSubject === $subjectId ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($subject['label'] ?? ($subject['name'] ?? $subjectId)) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <p class="form-helper form-helper--error" data-error-for="subject_id">
                            <?= !empty($modalErrors['subject_id']) ? htmlspecialchars($modalErrors['subject_id']) : '' ?>
                        </p>
                    </div>
                </div>

                <div class="form-row form-row--two-cols">
                    <div class="form-control">
                        <label for="admin-schedule-teacher">Giáo viên phụ trách</label>
                        <select id="admin-schedule-teacher" name="teacher_id" class="form-control" required
                            data-field="teacher_id">
                            <option value="" disabled <?= $selectedTeacher === '' ? 'selected' : '' ?>>-- Chọn giáo viên --
                            </option>
                            <?php foreach ($teacherOptions as $teacher): ?>
                                <?php $teacherId = (string) ($teacher['id'] ?? ''); ?>
                                <option value="<?= htmlspecialchars($teacherId) ?>" <?= $selectedTeacher === $teacherId ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($teacher['name'] ?? $teacherId) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <p class="form-helper form-helper--error" data-error-for="teacher_id">
                            <?= !empty($modalErrors['teacher_id']) ? htmlspecialchars($modalErrors['teacher_id']) : '' ?>
                        </p>
                        <p class="form-helper" data-teacher-helper>Danh sách ưu tiên giáo viên đã được phân công cho
                            lớp/môn tương ứng.</p>
                    </div>
                    <div class="form-control">
                        <label for="admin-schedule-day">Thứ</label>
                        <select id="admin-schedule-day" name="day_of_week" class="form-control" required
                            data-field="day_of_week">
                            <option value="" disabled <?= $selectedDay === '' ? 'selected' : '' ?>>-- Chọn thứ --</option>
                            <?php foreach ($dayOptions as $value => $label): ?>
                                <?php $dayValue = (string) $value; ?>
                                <option value="<?= htmlspecialchars($dayValue) ?>" <?= $selectedDay === $dayValue ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($label) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <p class="form-helper form-helper--error" data-error-for="day_of_week">
                            <?= !empty($modalErrors['day_of_week']) ? htmlspecialchars($modalErrors['day_of_week']) : '' ?>
                        </p>
                    </div>
                </div>

                <div class="form-row form-row--two-cols">
                    <div class="form-control">
                        <label for="admin-schedule-start">Giờ bắt đầu</label>
                        <input type="time" id="admin-schedule-start" name="start_time"
                            value="<?= htmlspecialchars($startTime) ?>" required data-field="start_time">
                        <p class="form-helper form-helper--error" data-error-for="start_time">
                            <?= !empty($modalErrors['start_time']) ? htmlspecialchars($modalErrors['start_time']) : '' ?>
                        </p>
                    </div>
                    <div class="form-control">
                        <label for="admin-schedule-end">Giờ kết thúc</label>
                        <input type="time" id="admin-schedule-end" name="end_time"
                            value="<?= htmlspecialchars($endTime) ?>" required data-field="end_time">
                        <p class="form-helper form-helper--error" data-error-for="end_time">
                            <?= !empty($modalErrors['end_time']) ? htmlspecialchars($modalErrors['end_time']) : '' ?>
                        </p>
                    </div>
                </div>
            </form>
        </section>
        <footer class="modal__footer">
            <button class="btn btn-secondary" type="button" data-modal-close>Hủy</button>
            <button class="btn btn-primary" type="submit" form="admin-schedule-form"
                data-submit-label><?= htmlspecialchars($submitLabel) ?></button>
        </footer>
    </div>
</div>

<div class="modal-backdrop" id="schedule-delete-modal" role="dialog" aria-modal="true" aria-hidden="true">
    <div class="modal">
        <header class="modal__header">
            <h2 class="modal__title">Xác nhận xóa lịch học</h2>
            <button class="modal__close" type="button" data-modal-close aria-label="Đóng">
                <?= get_icon('x', ['aria-hidden' => 'true']); ?>
            </button>
        </header>
        <section class="modal__body">
            <p>Bạn có chắc chắn muốn xóa lịch học <strong data-schedule-label></strong>? Hành động này sẽ gỡ các buổi
                học liên quan.</p>
        </section>
        <footer class="modal__footer">
            <button class="btn btn-ghost" type="button" data-modal-close>Hủy</button>
            <button class="btn btn-danger" type="button" data-modal-confirm>Xóa lịch học</button>
        </footer>
    </div>
</div>