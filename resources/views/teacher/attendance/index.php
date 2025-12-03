<?php
/** @var array $subjects */
/** @var array $statuses */
/** @var array|null $sheet */
/** @var array|null $classContext */
/** @var string $date */
/** @var int $classId */
/** @var int $selectedSubjectId */
/** @var array $errors */
/** @var string|null $success */
/** @var array $currentUser */

$pageTitle = $pageTitle ?? 'Điểm danh lớp học';
$subjects = $subjects ?? [];
$statuses = $statuses ?? [];
$sheet = $sheet ?? null;
$errors = $errors ?? [];
$success = $success ?? null;
$classContext = $classContext ?? null;
$selectedSubjectId = $selectedSubjectId ?? 0;
$date = $date ?? date('Y-m-d');
$records = $sheet['records'] ?? [];
$summary = $sheet['summary'] ?? array_fill_keys($statuses, 0);
$hasFlash = $success || !empty($errors);

$subjectOptions = array_map(function ($subject) use ($selectedSubjectId) {
    return [
        'id' => (int)$subject['subject_id'],
        'name' => $subject['subject_name'],
        'selected' => $selectedSubjectId === (int)$subject['subject_id'],
    ];
}, $subjects);

$reportUrl = url_for('teacher/attendance/report') . '?class_id=' . urlencode((string)$classId);
if ($selectedSubjectId > 0) {
    $reportUrl .= '&subject_id=' . urlencode((string)$selectedSubjectId);
}

ob_start();
?>
<section class="card">
    <div class="card__header">
        <div>
            <h2 class="card__title">Điểm danh lớp học</h2>
            <p class="card__meta">Theo dõi trạng thái chuyên cần của từng học sinh theo ngày.</p>
            <?php if (!empty($classContext)): ?>
                <p class="card__meta">Lớp <?= htmlspecialchars($classContext['class_name'] ?? '') ?> · Khối <?= htmlspecialchars($classContext['grade_level'] ?? '') ?> · <?= htmlspecialchars((string)($classContext['student_count'] ?? 0)) ?> học sinh</p>
            <?php endif; ?>
        </div>
        <div class="card__actions">
            <form class="horizontal-form" method="get" action="<?= htmlspecialchars(url_for('teacher/attendance')) ?>">
                <input type="hidden" name="class_id" value="<?= htmlspecialchars((string)$classId) ?>">
                <label class="form-control">
                    <span class="form-control__label">Ngày</span>
                    <input type="date" name="date" value="<?= htmlspecialchars($date) ?>" required>
                </label>
                <label class="form-control">
                    <span class="form-control__label">Môn học</span>
                    <select name="subject_id" required>
                        <?php foreach ($subjectOptions as $option): ?>
                            <option value="<?= htmlspecialchars((string)$option['id']) ?>" <?= $option['selected'] ? 'selected' : '' ?>><?= htmlspecialchars($option['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <button class="btn btn-secondary" type="submit">Xem</button>
            </form>
            <a class="btn btn-ghost" href="<?= htmlspecialchars($reportUrl) ?>">Báo cáo chuyên cần</a>
        </div>
    </div>

    <div id="attendance-flash" class="flash-stack">
        <?php if ($hasFlash): ?>
            <?php include __DIR__ . '/../../components/flash.php'; ?>
        <?php endif; ?>
    </div>

    <?php if (empty($subjects)): ?>
        <div class="empty-state">
            <h3>Bạn chưa được phân công môn học tại lớp này</h3>
            <p>Vui lòng liên hệ với ban quản trị để được cấp quyền điểm danh.</p>
        </div>
    <?php elseif (empty($records)): ?>
        <div class="empty-state">
            <h3>Chưa có dữ liệu điểm danh</h3>
            <p>Hãy chọn môn học và ngày, sau đó lưu trạng thái cho học sinh.</p>
        </div>
    <?php else: ?>
        <form id="attendance-form" class="attendance-form" method="post" action="<?= htmlspecialchars(url_for('teacher/attendance/save')) ?>">
            <input type="hidden" name="class_id" value="<?= htmlspecialchars((string)$classId) ?>">
            <input type="hidden" name="subject_id" value="<?= htmlspecialchars((string)$selectedSubjectId) ?>">
            <input type="hidden" name="date" value="<?= htmlspecialchars($date) ?>">

            <div class="attendance-summary" data-summary>
                <?php foreach ($summary as $status => $count): ?>
                    <div class="attendance-summary__item" data-status="<?= htmlspecialchars($status) ?>">
                        <span class="attendance-summary__label"><?= htmlspecialchars($status) ?></span>
                        <strong class="attendance-summary__value"><?= htmlspecialchars((string)$count) ?></strong>
                    </div>
                <?php endforeach; ?>
                <div class="attendance-summary__item attendance-summary__item--muted" data-unsaved-off>
                    <span class="attendance-summary__label">Trạng thái</span>
                    <strong class="attendance-summary__value">Đã lưu</strong>
                </div>
                <div class="attendance-summary__item attendance-summary__item--warning" data-unsaved-on hidden>
                    <span class="attendance-summary__label">Có thay đổi</span>
                    <strong class="attendance-summary__value">Chưa lưu</strong>
                </div>
            </div>

            <div class="data-table-wrapper">
                <table class="data-table attendance-table">
                    <thead>
                        <tr>
                            <th scope="col">Học sinh</th>
                            <th scope="col">Email</th>
                            <th scope="col" class="text-right">Trạng thái</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($records as $record): ?>
                            <tr data-student-row="<?= htmlspecialchars((string)$record['student_id']) ?>">
                                <td>
                                    <div class="student-cell">
                                        <strong><?= htmlspecialchars($record['full_name']) ?></strong>
                                        <span class="student-cell__meta">Mã số: <?= htmlspecialchars((string)$record['student_id']) ?></span>
                                    </div>
                                </td>
                                <td><?= htmlspecialchars($record['email']) ?></td>
                                <td class="text-right">
                                    <select
                                        class="attendance-select"
                                        name="records[<?= htmlspecialchars((string)$record['student_id']) ?>]"
                                        data-status-select
                                        data-default-value="<?= htmlspecialchars($record['status']) ?>"
                                    >
                                        <?php foreach ($statuses as $status): ?>
                                            <option value="<?= htmlspecialchars($status) ?>" <?= $record['status'] === $status ? 'selected' : '' ?>><?= htmlspecialchars($status) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="form-actions">
                <button class="btn btn-primary" type="submit">Lưu điểm danh</button>
            </div>
        </form>
    <?php endif; ?>
</section>

<script>
    window.ATTENDANCE_BOOTSTRAP = <?= json_encode([
        'classId' => $classId,
        'subjectId' => $selectedSubjectId,
        'date' => $date,
        'statuses' => $statuses,
        'saveUrl' => url_for('teacher/attendance/save'),
    ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
</script>

<?php
$content = ob_get_clean();
$pageScripts = $pageScripts ?? [];
$pageScripts[] = asset_url('js/teacher-attendance.js');
include __DIR__ . '/../../layouts/main.php';
?>
