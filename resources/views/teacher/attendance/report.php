<?php
/** @var array $subjects */
/** @var array|null $classContext */
/** @var array|null $report */
/** @var int $classId */
/** @var int $selectedSubjectId */
/** @var string $exportUrl */
/** @var array $errors */
/** @var string|null $success */

$pageTitle = $pageTitle ?? 'Báo cáo chuyên cần';
$subjects = $subjects ?? [];
$classContext = $classContext ?? null;
$report = $report ?? null;
$classId = $classId ?? 0;
$selectedSubjectId = $selectedSubjectId ?? 0;
$exportUrl = $exportUrl ?? '#';
$errors = $errors ?? [];
$success = $success ?? null;
$hasFlash = $success || !empty($errors);

$range = $report['range'] ?? [
    'start' => date('Y-m-d', strtotime('-13 days')),
    'end' => date('Y-m-d'),
];
$summary = $report['summary'] ?? [
    'Present' => 0,
    'Absent' => 0,
    'Late' => 0,
    'Total' => 0,
];
$timeline = $report['timeline'] ?? [];
$students = $report['students'] ?? [];
$totalSessions = $report['total_sessions'] ?? 0;
$hasData = !empty($timeline) || !empty($students);

$subjectOptions = array_map(function ($subject) use ($selectedSubjectId) {
    return [
        'id' => (int)$subject['subject_id'],
        'name' => $subject['subject_name'],
        'selected' => $selectedSubjectId === (int)$subject['subject_id'],
    ];
}, $subjects);

$backUrl = url_for('teacher/attendance') . '?class_id=' . urlencode((string)$classId);

ob_start();
?>
<section class="card">
    <div class="card__header">
        <div>
            <h2 class="card__title">Báo cáo chuyên cần</h2>
            <p class="card__meta">Theo dõi xu hướng điểm danh trong khoảng thời gian linh hoạt.</p>
            <?php if (!empty($classContext)): ?>
                <p class="card__meta">Lớp <?= htmlspecialchars($classContext['class_name'] ?? '') ?> · Khối <?= htmlspecialchars($classContext['grade_level'] ?? '') ?> · <?= htmlspecialchars((string)($classContext['student_count'] ?? 0)) ?> học sinh</p>
            <?php endif; ?>
        </div>
        <div class="card__actions">
            <a class="btn btn-ghost" href="<?= htmlspecialchars($backUrl) ?>">← Quản lý theo ngày</a>
        </div>
    </div>

    <?php if ($hasFlash): ?>
        <div class="flash-stack">
            <?php include __DIR__ . '/../../components/flash.php'; ?>
        </div>
    <?php endif; ?>

    <form class="horizontal-form" method="get" action="<?= htmlspecialchars(url_for('teacher/attendance/report')) ?>">
        <input type="hidden" name="class_id" value="<?= htmlspecialchars((string)$classId) ?>">
        <label class="form-control">
            <span class="form-control__label">Môn học</span>
            <select name="subject_id" required>
                <?php foreach ($subjectOptions as $option): ?>
                    <option value="<?= htmlspecialchars((string)$option['id']) ?>" <?= $option['selected'] ? 'selected' : '' ?>><?= htmlspecialchars($option['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label class="form-control">
            <span class="form-control__label">Từ ngày</span>
            <input type="date" name="start_date" value="<?= htmlspecialchars($range['start']) ?>" required>
        </label>
        <label class="form-control">
            <span class="form-control__label">Đến ngày</span>
            <input type="date" name="end_date" value="<?= htmlspecialchars($range['end']) ?>" required>
        </label>
        <button class="btn btn-secondary" type="submit">Cập nhật</button>
    </form>

    <?php if (empty($subjects)): ?>
        <div class="empty-state">
            <h3>Chưa có môn học để thống kê</h3>
            <p>Liên hệ quản trị viên để được phân công môn học cho lớp này.</p>
        </div>
    <?php elseif (!$hasData): ?>
        <div class="empty-state">
            <h3>Chưa có dữ liệu chuyên cần trong khoảng thời gian chọn</h3>
            <p>Hãy ghi nhận điểm danh trước hoặc mở rộng mốc thời gian để xem báo cáo.</p>
        </div>
    <?php else: ?>
        <section class="stat-grid">
            <article class="stat-card">
                <span class="stat-card__value"><?= htmlspecialchars((string)($summary['Present'] ?? 0)) ?></span>
                <h3 class="stat-card__title">Có mặt</h3>
                <p class="stat-card__description">Tổng số lượt chuyên cần</p>
            </article>
            <article class="stat-card stat-card--warning">
                <span class="stat-card__value"><?= htmlspecialchars((string)($summary['Absent'] ?? 0)) ?></span>
                <h3 class="stat-card__title">Vắng mặt</h3>
                <p class="stat-card__description">Ưu tiên xử lý sớm</p>
            </article>
            <article class="stat-card stat-card--muted">
                <span class="stat-card__value"><?= htmlspecialchars((string)($summary['Late'] ?? 0)) ?></span>
                <h3 class="stat-card__title">Đi trễ</h3>
                <p class="stat-card__description">Theo dõi thói quen đi học</p>
            </article>
            <article class="stat-card">
                <span class="stat-card__value"><?= htmlspecialchars((string)($totalSessions ?? ($summary['Total'] ?? 0))) ?></span>
                <h3 class="stat-card__title">Số lượt ghi nhận</h3>
                <p class="stat-card__description">Tổng số bản ghi trong kỳ</p>
            </article>
        </section>

        <section class="card card--sunken">
            <div class="card__header">
                <div>
                    <h3 class="card__title">Xu hướng chuyên cần theo ngày</h3>
                    <p class="card__meta">Khoảng thời gian: <?= htmlspecialchars($range['start']) ?> → <?= htmlspecialchars($range['end']) ?></p>
                </div>
                <div class="card__actions">
                    <a class="btn btn-secondary" href="<?= htmlspecialchars($exportUrl) ?>">Tải CSV</a>
                </div>
            </div>
            <div class="chart-container">
                <canvas id="attendance-trend-chart"></canvas>
            </div>
        </section>

        <section class="card card--bordered">
            <div class="card__header">
                <h3 class="card__title">Học sinh cần quan tâm</h3>
                <p class="card__meta">Sắp xếp theo số lần vắng mặt, sau đó đến đi trễ</p>
            </div>
            <div class="data-table-wrapper">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">Học sinh</th>
                            <th scope="col">Email</th>
                            <th scope="col">Có mặt</th>
                            <th scope="col">Vắng</th>
                            <th scope="col">Đi trễ</th>
                            <th scope="col">Tổng</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($students as $student): ?>
                            <tr>
                                <td>
                                    <div class="table-user">
                                        <span class="table-user__name"><?= htmlspecialchars($student['full_name']) ?></span>
                                        <span class="table-user__meta">Mã số: <?= htmlspecialchars((string)$student['student_id']) ?></span>
                                    </div>
                                </td>
                                <td><?= htmlspecialchars($student['email']) ?></td>
                                <td><?= htmlspecialchars((string)$student['present_count']) ?></td>
                                <td><?= htmlspecialchars((string)$student['absent_count']) ?></td>
                                <td><?= htmlspecialchars((string)$student['late_count']) ?></td>
                                <td><?= htmlspecialchars((string)$student['session_count']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php endif; ?>
</section>

<script>
    window.ATTENDANCE_REPORT_BOOTSTRAP = <?= json_encode([
        'timeline' => array_map(function (array $day) {
            return [
                'date' => $day['date'],
                'present' => (int)$day['present'],
                'absent' => (int)$day['absent'],
                'late' => (int)$day['late'],
                'sessions' => (int)$day['sessions'],
            ];
        }, $timeline),
        'summary' => $summary,
        'range' => $range,
    ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
</script>

<?php
$content = ob_get_clean();
$pageScripts = $pageScripts ?? [];
$pageScripts[] = 'https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js';
$pageScripts[] = asset_url('js/teacher-attendance-report.js');
include __DIR__ . '/../../layouts/main.php';
?>
