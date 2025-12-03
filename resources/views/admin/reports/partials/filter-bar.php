<?php
$resetUrl = $buildReportUrl([
    'academic_year' => '2023-2024',
    'grade_level' => '10',
    'class_id' => null,
    'subject_id' => null,
    'teacher_id' => null,
    'start_date' => null,
    'end_date' => null,
]);
?>
<div class="reports-board__filters">
    <form id="reports-filter-form" class="reports-filter-form" method="get" action="<?= htmlspecialchars($baseUrl) ?>">
        <input type="hidden" name="tab" value="<?= htmlspecialchars($activeTab) ?>">

        <label class="reports-filter-field">
            <span class="form-label">Năm học</span>
            <select class="form-control" name="academic_year">
            <?php foreach ($academicYearOptions as $value => $label):
                $selected = (string) ($filters['academic_year'] ?? '') === (string) $value;
            ?>
                <option value="<?= htmlspecialchars($value) ?>"<?= $selected ? ' selected' : '' ?>><?= htmlspecialchars($label) ?></option>
            <?php endforeach; ?>
            </select>
        </label>

        <label class="reports-filter-field">
            <span class="form-label">Khối</span>
            <select class="form-control" name="grade_level">
            <?php foreach ($gradeOptions as $value => $label):
                $selected = (string) ($filters['grade_level'] ?? '') === (string) $value;
            ?>
                <option value="<?= htmlspecialchars($value) ?>"<?= $selected ? ' selected' : '' ?>><?= htmlspecialchars($label) ?></option>
            <?php endforeach; ?>
            </select>
        </label>

    <?php if ($activeTab === 'academic'): ?>
        <label class="reports-filter-field">
            <span class="form-label">Lớp học</span>
            <select class="form-control" name="class_id">
                <option value="">Tất cả lớp</option>
                <?php foreach ($classes as $class):
                    $value = (string) ($class['class_id'] ?? '');
                    $selected = (string) ($filters['class_id'] ?? '') === $value;
                ?>
                    <option value="<?= htmlspecialchars($value) ?>"<?= $selected ? ' selected' : '' ?>>
                        <?= htmlspecialchars($class['class_name'] ?? 'Lớp') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label class="reports-filter-field">
            <span class="form-label">Môn học</span>
            <select class="form-control" name="subject_id">
                <option value="">Tất cả môn</option>
                <?php foreach ($subjects as $subject):
                    $value = (string) ($subject['subject_id'] ?? '');
                    $selected = (string) ($filters['subject_id'] ?? '') === $value;
                ?>
                    <option value="<?= htmlspecialchars($value) ?>"<?= $selected ? ' selected' : '' ?>>
                        <?= htmlspecialchars($subject['subject_name'] ?? 'Môn') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
    <?php elseif ($activeTab === 'attendance'): ?>
        <label class="reports-filter-field">
            <span class="form-label">Lớp học</span>
            <select class="form-control" name="class_id">
                <option value="">Tất cả lớp</option>
                <?php foreach ($classes as $class):
                    $value = (string) ($class['class_id'] ?? '');
                    $selected = (string) ($filters['class_id'] ?? '') === $value;
                ?>
                    <option value="<?= htmlspecialchars($value) ?>"<?= $selected ? ' selected' : '' ?>>
                        <?= htmlspecialchars($class['class_name'] ?? 'Lớp') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label class="reports-filter-field">
            <span class="form-label">Từ ngày</span>
            <input class="form-control" type="date" name="start_date" value="<?= htmlspecialchars($filters['start_date'] ?? '') ?>">
        </label>
        <label class="reports-filter-field">
            <span class="form-label">Đến ngày</span>
            <input class="form-control" type="date" name="end_date" value="<?= htmlspecialchars($filters['end_date'] ?? '') ?>">
        </label>
    <?php else: ?>
        <label class="reports-filter-field">
            <span class="form-label">Giáo viên</span>
            <select class="form-control" name="teacher_id">
                <option value="">Tất cả giáo viên</option>
                <?php foreach ($teachers as $teacher):
                    $value = (string) ($teacher['user_id'] ?? '');
                    $selected = (string) ($filters['teacher_id'] ?? '') === $value;
                ?>
                    <option value="<?= htmlspecialchars($value) ?>"<?= $selected ? ' selected' : '' ?>>
                        <?= htmlspecialchars($teacher['full_name'] ?? 'Giáo viên') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
    <?php endif; ?>

        <div class="reports-filter-field reports-filter-field--actions">
            <span class="form-label sr-only">Thao tác</span>
            <div class="filter-form__actions">
                <button class="btn btn-primary" type="submit">Áp dụng bộ lọc</button>
                <a class="btn btn-ghost" href="<?= htmlspecialchars($resetUrl) ?>">Đặt lại</a>
            </div>
        </div>
    </form>
</div>
