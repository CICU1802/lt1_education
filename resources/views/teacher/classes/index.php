<?php
/** @var array $classes */
/** @var array $errors */
/** @var string|null $success */
/** @var array $currentUser */

$pageTitle = $pageTitle ?? 'Lớp học của tôi';
$classes = $classes ?? [];
$errors = $errors ?? [];
$success = $success ?? null;
$hasFlash = $success || !empty($errors);

$detailUrl = function (int $classId): string {
    return url_for('teacher/classes/show') . '?id=' . urlencode((string)$classId);
};
$gradeUrl = function (int $classId): string {
    return url_for('teacher/grades') . '?class_id=' . urlencode((string)$classId);
};
$attendanceUrl = function (int $classId): string {
    return url_for('teacher/attendance') . '?class_id=' . urlencode((string)$classId);
};

ob_start();
?>
<section class="card">
    <div class="card__header">
        <div>
            <h2 class="card__title">Danh sách lớp phụ trách</h2>
            <p class="card__meta">Xem tổng quan sĩ số, môn giảng dạy và nhanh chóng điều hướng đến trang chi tiết.</p>
        </div>
        <div class="card__actions">
            <a class="btn btn-secondary" href="<?= htmlspecialchars(route_for_role($currentUser['role_name'] ?? 'teacher')) ?>">Về trang tổng quan</a>
        </div>
    </div>

    <?php if ($hasFlash): ?>
        <div class="flash-stack">
            <?php include __DIR__ . '/../../components/flash.php'; ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($classes)): ?>
        <ul class="list-block">
            <?php foreach ($classes as $class): ?>
                <li>
                    <div class="class-summary">
                        <div class="class-summary__info">
                            <strong><?= htmlspecialchars($class['name']) ?></strong>
                            <p class="card__meta">Khối <?= htmlspecialchars($class['grade']) ?> · <?= htmlspecialchars((string)$class['student_count']) ?> học sinh</p>
                            <p class="card__meta">Số môn phụ trách: <?= htmlspecialchars((string)$class['subject_count']) ?></p>
                            <?php if (!empty($class['subjects'])): ?>
                                <p class="card__meta">Môn học: <?= htmlspecialchars($class['subjects']) ?></p>
                            <?php endif; ?>
                            <?php if (!empty($class['next_session'])): ?>
                                <p class="card__meta">Buổi tiếp theo: <?= htmlspecialchars($class['next_session']['subject_name']) ?> · <?= htmlspecialchars($class['next_session']['day_label']) ?> · <?= htmlspecialchars($class['next_session']['time_range']) ?> (<?= htmlspecialchars($class['next_session']['relative_date']) ?>)</p>
                            <?php else: ?>
                                <p class="card__meta">Chưa có lịch dạy sắp tới.</p>
                            <?php endif; ?>
                            <?php $attendance = $class['attendance'] ?? null; ?>
                            <?php if (!empty($attendance)): ?>
                                <?php if (!empty($attendance['has_data'])): ?>
                                    <p class="card__meta">
                                        Chuyên cần <?= htmlspecialchars($attendance['range']['label'] ?? '') ?>:
                                        <?= htmlspecialchars($attendance['attendance_rate'] !== null ? number_format((float)$attendance['attendance_rate'], 1) . '% hiện diện' : '—') ?> ·
                                        <?= htmlspecialchars((string)($attendance['sessions'] ?? 0)) ?> buổi ·
                                        <?= htmlspecialchars((string)($attendance['absent'] ?? 0)) ?> vắng ·
                                        <?= htmlspecialchars((string)($attendance['late'] ?? 0)) ?> trễ ·
                                        <?= htmlspecialchars($attendance['status_label'] ?? '') ?>
                                    </p>
                                <?php else: ?>
                                    <p class="card__meta">Chưa có dữ liệu điểm danh trong <?= htmlspecialchars((string)($attendance['range']['days'] ?? 0)) ?> ngày gần nhất.</p>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                        <div class="class-summary__actions">
                            <a class="btn btn-primary" href="<?= htmlspecialchars($detailUrl((int)$class['id'])) ?>">Xem chi tiết</a>
                            <a class="btn btn-secondary" href="<?= htmlspecialchars($gradeUrl((int)$class['id'])) ?>">Quản lý điểm</a>
                            <a class="btn btn-ghost" href="<?= htmlspecialchars($attendanceUrl((int)$class['id'])) ?>">Điểm danh</a>
                        </div>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php else: ?>
        <div class="empty-state">
            <h3>Bạn chưa được phân công lớp học nào</h3>
            <p>Khi được phân lớp, chúng sẽ hiển thị tại đây để bạn dễ dàng quản lý.</p>
        </div>
    <?php endif; ?>
</section>

<?php
$content = ob_get_clean();
include __DIR__ . '/../../layouts/main.php';
?>
