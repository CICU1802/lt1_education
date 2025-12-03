<?php
/** @var array $errors */
/** @var array $old */
/** @var array $classOptions */
/** @var array $subjectOptions */
/** @var array $teacherOptions */
/** @var array $dayOptions */
/** @var string $mode */
/** @var int|null $scheduleId */
/** @var array $currentUser */

$pageTitle = $pageTitle ?? 'Quản lý thời khóa biểu';
$errors = $errors ?? [];
$old = $old ?? [];
$classOptions = $classOptions ?? [];
$subjectOptions = $subjectOptions ?? [];
$teacherOptions = $teacherOptions ?? [];
$dayOptions = $dayOptions ?? [];
$mode = $mode ?? 'create';
$scheduleId = $scheduleId ?? null;
$currentUser = $currentUser ?? (Session::get('user') ?? []);

$pageScripts = isset($pageScripts) && is_array($pageScripts) ? $pageScripts : [];
$pageScripts[] = asset_url('js/admin-schedules.js');
$pageScripts = array_values(array_unique($pageScripts));

$action = $mode === 'edit' ? url_for('admin/schedules/update') : url_for('admin/schedules');
$submitLabel = $mode === 'edit' ? 'Lưu thay đổi' : 'Tạo lịch học';

$selectedClass = isset($old['class_id']) ? (string)$old['class_id'] : '';
$selectedSubject = isset($old['subject_id']) ? (string)$old['subject_id'] : '';
$selectedTeacher = isset($old['teacher_id']) ? (string)$old['teacher_id'] : '';
$selectedDay = isset($old['day_of_week']) ? (string)$old['day_of_week'] : '';
$startTime = isset($old['start_time']) ? (string)$old['start_time'] : '';
$endTime = isset($old['end_time']) ? (string)$old['end_time'] : '';

ob_start();
?>
<section class="card">
    <div class="card__header">
        <div>
            <h2 class="card__title"><?= htmlspecialchars($mode === 'edit' ? 'Chỉnh sửa lịch học' : 'Thêm lịch học mới') ?></h2>
            <p class="card__meta">
                <?= htmlspecialchars($mode === 'edit' ? 'Cập nhật thông tin lịch để tránh trùng lịch và đảm bảo phân công đúng.' : 'Nhập đầy đủ thông tin để sắp xếp thời khóa biểu hợp lý.') ?>
            </p>
        </div>
        <a class="btn btn-ghost" href="<?= htmlspecialchars(url_for('admin/schedules')) ?>">Quay lại danh sách</a>
    </div>

    <div class="flash-stack">
        <?php include __DIR__ . '/../../components/flash.php'; ?>
    </div>

    <form
        class="admin-form"
        action="<?= htmlspecialchars($action) ?>"
        method="post"
        novalidate
        data-schedule-form="true"
        data-options-endpoint="<?= htmlspecialchars(url_for('admin/schedules/options')) ?>"
    >
        <?php if ($mode === 'edit'): ?>
            <input type="hidden" name="id" value="<?= htmlspecialchars((string)$scheduleId) ?>">
        <?php endif; ?>

        <div class="form-row form-row--two-cols">
            <div class="form-control">
                <label for="class_id">Lớp học</label>
                <select id="class_id" name="class_id" class="form-control" required>
                    <option value="" disabled <?= $selectedClass === '' ? 'selected' : '' ?>>-- Chọn lớp học --</option>
                    <?php foreach ($classOptions as $class): ?>
                        <option value="<?= htmlspecialchars((string)$class['id']) ?>" <?= $selectedClass === (string)$class['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($class['label']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (!empty($errors['class_id'])): ?>
                    <p class="form-helper form-helper--error"><?= htmlspecialchars($errors['class_id']) ?></p>
                <?php endif; ?>
            </div>
            <div class="form-control">
                <label for="subject_id">Môn học</label>
                <select id="subject_id" name="subject_id" class="form-control" required>
                    <option value="" disabled <?= $selectedSubject === '' ? 'selected' : '' ?>>-- Chọn môn học --</option>
                    <?php foreach ($subjectOptions as $subject): ?>
                        <option value="<?= htmlspecialchars((string)$subject['id']) ?>" <?= $selectedSubject === (string)$subject['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($subject['label']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (!empty($errors['subject_id'])): ?>
                    <p class="form-helper form-helper--error"><?= htmlspecialchars($errors['subject_id']) ?></p>
                <?php endif; ?>
            </div>
        </div>

        <div class="form-row form-row--two-cols">
            <div class="form-control">
                <label for="teacher_id">Giáo viên phụ trách</label>
                <select id="teacher_id" name="teacher_id" class="form-control" required>
                    <option value="" disabled <?= $selectedTeacher === '' ? 'selected' : '' ?>>-- Chọn giáo viên --</option>
                    <?php foreach ($teacherOptions as $teacher): ?>
                        <option value="<?= htmlspecialchars((string)$teacher['id']) ?>" <?= $selectedTeacher === (string)$teacher['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($teacher['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (!empty($errors['teacher_id'])): ?>
                    <p class="form-helper form-helper--error"><?= htmlspecialchars($errors['teacher_id']) ?></p>
                <?php else: ?>
                    <p class="form-helper" data-teacher-helper>Danh sách ưu tiên giáo viên đã được phân công cho lớp/môn tương ứng.</p>
                <?php endif; ?>
            </div>
            <div class="form-control">
                <label for="day_of_week">Thứ</label>
                <select id="day_of_week" name="day_of_week" class="form-control" required>
                    <option value="" disabled <?= $selectedDay === '' ? 'selected' : '' ?>>-- Chọn thứ --</option>
                    <?php foreach ($dayOptions as $value => $label): ?>
                        <option value="<?= htmlspecialchars($value) ?>" <?= $selectedDay === (string)$value ? 'selected' : '' ?>>
                            <?= htmlspecialchars($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (!empty($errors['day_of_week'])): ?>
                    <p class="form-helper form-helper--error"><?= htmlspecialchars($errors['day_of_week']) ?></p>
                <?php endif; ?>
            </div>
        </div>

        <div class="form-row form-row--two-cols">
            <div class="form-control">
                <label for="start_time">Giờ bắt đầu</label>
                <input type="time" id="start_time" name="start_time" value="<?= htmlspecialchars($startTime) ?>" required>
                <?php if (!empty($errors['start_time'])): ?>
                    <p class="form-helper form-helper--error"><?= htmlspecialchars($errors['start_time']) ?></p>
                <?php endif; ?>
            </div>
            <div class="form-control">
                <label for="end_time">Giờ kết thúc</label>
                <input type="time" id="end_time" name="end_time" value="<?= htmlspecialchars($endTime) ?>" required>
                <?php if (!empty($errors['end_time'])): ?>
                    <p class="form-helper form-helper--error"><?= htmlspecialchars($errors['end_time']) ?></p>
                <?php endif; ?>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary"><?= htmlspecialchars($submitLabel) ?></button>
            <a class="btn btn-ghost" href="<?= htmlspecialchars(url_for('admin/schedules')) ?>">Hủy</a>
        </div>
    </form>
</section>

<?php
$content = ob_get_clean();
include __DIR__ . '/../../layouts/main.php';
?>
