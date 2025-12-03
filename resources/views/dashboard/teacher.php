<?php
/** @var array $highlights */
/** @var array $upcomingSessions */
/** @var array $classSummaries */
/** @var array $announcements */
/** @var array|null $attendanceRange */
/** @var string|null $success */
/** @var array $currentUser */
/** @var array $errors */

$pageTitle = $pageTitle ?? 'Bảng điều khiển Giáo viên';
$success = $success ?? null;
$errors = $errors ?? [];
$highlights = $highlights ?? [];
$upcomingSessions = $upcomingSessions ?? [];
$classSummaries = $classSummaries ?? [];
$announcements = $announcements ?? [];
$attendanceRange = $attendanceRange ?? null;
$teacherName = $currentUser['name'] ?? $currentUser['full_name'] ?? 'Giáo viên';
$hasFlash = $success || !empty($errors);
$classDetailUrl = function (int $classId): string {
    return url_for('teacher/classes/show') . '?id=' . urlencode((string)$classId);
};
$gradeUrl = function (int $classId): string {
    return url_for('teacher/grades') . '?class_id=' . urlencode((string)$classId);
};

ob_start();
?>
<section class="card">
    <div class="card__header">
        <div>
            <h2 class="card__title">Chào mừng <?= htmlspecialchars($teacherName) ?>!</h2>
            <p class="card__meta">Theo dõi lịch dạy, lớp học và các thông báo quan trọng trong ngày hôm nay.</p>
        </div>
        <div class="card__actions">
            <a class="btn btn-primary" href="<?= htmlspecialchars(url_for('teacher/classes')) ?>">Lớp học của tôi</a>
            <a class="btn btn-secondary" href="#upcoming-sessions">Xem lịch dạy</a>
        </div>
    </div>
</section>

<?php if ($hasFlash): ?>
    <div class="flash-stack">
        <?php include __DIR__ . '/../components/flash.php'; ?>
    </div>
<?php endif; ?>

<?php if (!empty($highlights)): ?>
    <section class="stat-grid">
        <?php foreach ($highlights as $highlight): ?>
            <article class="card stat-card">
                <span class="stat-card__value"><?= htmlspecialchars($highlight['value']) ?></span>
                <h3 class="stat-card__title"><?= htmlspecialchars($highlight['title']) ?></h3>
                <p class="stat-card__description"><?= htmlspecialchars($highlight['description']) ?></p>
            </article>
        <?php endforeach; ?>
    </section>
<?php endif; ?>

<div class="dashboard-panels">
    <div class="panel-stack">
        <section class="card" id="upcoming-sessions">
            <div class="card__header">
                <div>
                    <h3 class="card__title">Lịch dạy sắp tới</h3>
                    <p class="card__meta">Tối ưu thời gian chuẩn bị trước từng buổi học.</p>
                </div>
            </div>
            <?php if (!empty($upcomingSessions)): ?>
                <ul class="list-block">
                    <?php foreach ($upcomingSessions as $session): ?>
                        <li>
                            <strong><?= htmlspecialchars($session['class_name']) ?></strong>
                            · <?= htmlspecialchars($session['subject_name']) ?>
                            · <?= htmlspecialchars($session['time_range']) ?>
                            <span class="card__meta"><?= htmlspecialchars($session['day_label']) ?> · <?= htmlspecialchars($session['relative_date']) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p class="card__meta">Bạn chưa có lịch dạy nào trong tuần này.</p>
            <?php endif; ?>
        </section>

        <section class="card">
            <div class="card__header">
                <div>
                    <h3 class="card__title">Lớp học phụ trách</h3>
                    <p class="card__meta">Nắm bắt nhanh sĩ số, môn học và buổi học kế tiếp.</p>
                </div>
                <div class="card__actions">
                    <a class="btn btn-secondary" href="<?= htmlspecialchars(url_for('teacher/classes')) ?>">Xem tất cả</a>
                </div>
            </div>
            <?php if (!empty($classSummaries)): ?>
                <ul class="list-block">
                    <?php foreach ($classSummaries as $class): ?>
                        <li>
                            <div class="class-summary">
                                <div class="class-summary__info">
                                    <strong><?= htmlspecialchars($class['name']) ?></strong>
                                    <p class="card__meta">Khối <?= htmlspecialchars($class['grade']) ?> · <?= htmlspecialchars((string)$class['student_count']) ?> học sinh</p>
                                    <?php if (!empty($class['subjects'])): ?>
                                        <p class="card__meta">Môn phụ trách: <?= htmlspecialchars($class['subjects']) ?></p>
                                    <?php endif; ?>
                                    <?php if (!empty($class['next_session'])): ?>
                                        <p class="card__meta">Buổi kế: <?= htmlspecialchars($class['next_session']['subject_name']) ?> · <?= htmlspecialchars($class['next_session']['day_label']) ?> · <?= htmlspecialchars($class['next_session']['time_range']) ?> (<?= htmlspecialchars($class['next_session']['relative_date']) ?>)</p>
                                    <?php endif; ?>
                                    <?php $attendance = $class['attendance'] ?? null; ?>
                                    <?php if (!empty($attendance)): ?>
                                        <?php if (!empty($attendance['has_data'])): ?>
                                            <p class="card__meta">
                                                Chuyên cần <?= htmlspecialchars($attendance['range']['label'] ?? ($attendanceRange['label'] ?? '')) ?>:
                                                <?= htmlspecialchars($attendance['attendance_rate'] !== null ? number_format((float)$attendance['attendance_rate'], 1) . '%' : '—') ?> hiện diện ·
                                                <?= htmlspecialchars((string)($attendance['absent'] ?? 0)) ?> vắng ·
                                                <?= htmlspecialchars((string)($attendance['late'] ?? 0)) ?> trễ ·
                                                <?= htmlspecialchars($attendance['status_label'] ?? '') ?>
                                            </p>
                                        <?php else: ?>
                                            <p class="card__meta">Chưa có dữ liệu điểm danh gần đây.</p>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                                <div class="class-summary__actions">
                                    <a class="btn btn-ghost" href="<?= htmlspecialchars($classDetailUrl((int)$class['id'])) ?>">Chi tiết lớp</a>
                                    <a class="btn btn-secondary" href="<?= htmlspecialchars($gradeUrl((int)$class['id'])) ?>">Quản lý điểm</a>
                                </div>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p class="card__meta">Bạn chưa được phân công lớp học nào.</p>
            <?php endif; ?>
        </section>
    </div>

    <div class="panel-stack">
        <section class="card">
            <div class="card__header">
                <div>
                    <h3 class="card__title">Thông báo mới</h3>
                    <p class="card__meta">Các cập nhật mới nhất dành cho giáo viên.</p>
                </div>
            </div>
            <?php if (!empty($announcements)): ?>
                <ul class="list-block">
                    <?php foreach ($announcements as $announcement): ?>
                        <li>
                            <strong><?= htmlspecialchars($announcement['title']) ?></strong>
                            <span class="card__meta"><?= htmlspecialchars($announcement['created_at_label']) ?> · <?= htmlspecialchars($announcement['author']) ?></span>
                            <p class="card__meta"><?= nl2br(htmlspecialchars($announcement['content'])) ?></p>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p class="card__meta">Hiện chưa có thông báo mới.</p>
            <?php endif; ?>
        </section>
    </div>
</div>

<?php
$content = ob_get_clean();
include __DIR__ . '/../layouts/main.php';
?>
