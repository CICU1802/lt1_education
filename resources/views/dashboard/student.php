<?php
/** @var array $highlights */
/** @var array $profile */
/** @var array $todaySchedule */
/** @var array $upcomingSessions */
/** @var array $recentGrades */
/** @var array $documents */
/** @var array $announcements */
/** @var array $attendance */
/** @var string|null $success */
/** @var array $currentUser */
/** @var array $errors */

$pageTitle = $pageTitle ?? 'Bảng điều khiển Học sinh';
$success = $success ?? null;
$errors = $errors ?? [];
$highlights = $highlights ?? [];
$profile = $profile ?? [];
$todaySchedule = $todaySchedule ?? [];
$upcomingSessions = $upcomingSessions ?? [];
$recentGrades = $recentGrades ?? [];
$documents = $documents ?? [];
$announcements = $announcements ?? [];
$attendance = $attendance ?? [];

$studentName = $profile['name'] ?? $currentUser['name'] ?? $currentUser['full_name'] ?? 'Học sinh';
$className = $profile['class'] ?? null;
$gradeLevel = $profile['grade_level'] ?? null;
$homeroomTeacher = $profile['homeroom_teacher'] ?? null;

$attendanceSnapshot = $attendance['snapshot'] ?? [];
$attendanceTimeline = $attendance['timeline'] ?? [];
$hasAttendanceData = !empty($attendanceSnapshot['has_data']);

$formatDate = static function (?string $date): string {
    if (!$date) {
        return '—';
    }
    $timestamp = strtotime($date);
    return $timestamp ? date('d/m/Y', $timestamp) : '—';
};

$timelinePreview = array_slice($attendanceTimeline, -5);
$hasFlash = $success || !empty($errors);

ob_start();
?>
<section class="card">
    <div class="card__header">
        <div>
            <h2 class="card__title">Chào mừng <?= htmlspecialchars($studentName) ?>!</h2>
            <p class="card__meta">Theo dõi tiến độ học tập, lịch học và tài liệu mới nhất của bạn.</p>
            <p class="card__meta">
                <?php if ($className): ?><?= htmlspecialchars($className) ?><?php endif; ?>
                <?php if ($gradeLevel): ?> · Khối <?= htmlspecialchars($gradeLevel) ?><?php endif; ?>
                <?php if ($homeroomTeacher): ?> · GVCN: <?= htmlspecialchars($homeroomTeacher) ?><?php endif; ?>
            </p>
        </div>
        <div class="card__actions">
            <a class="btn btn-primary" href="#recent-grades">Xem điểm mới nhất</a>
            <a class="btn btn-secondary" href="#study-corner">Góc học tập</a>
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
        <section class="card" id="today-schedule">
            <div class="card__header">
                <div>
                    <h3 class="card__title">Thời khóa biểu hôm nay</h3>
                    <p class="card__meta">Chuẩn bị đầy đủ cho từng tiết học.</p>
                </div>
            </div>
            <?php if (!empty($todaySchedule)): ?>
                <ul class="list-block">
                    <?php foreach ($todaySchedule as $session): ?>
                        <li>
                            <strong><?= htmlspecialchars($session['subject_name']) ?></strong>
                            · <?= htmlspecialchars($session['time_range']) ?>
                            <?php if (!empty($session['teacher_name'])): ?>· <?= htmlspecialchars($session['teacher_name']) ?><?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p class="card__meta">Hôm nay bạn không có buổi học nào.</p>
            <?php endif; ?>
        </section>

        <section class="card" id="upcoming-sessions">
            <div class="card__header">
                <div>
                    <h3 class="card__title">Buổi học sắp tới</h3>
                    <p class="card__meta">Nắm trước lịch học những ngày tới.</p>
                </div>
            </div>
            <?php if (!empty($upcomingSessions)): ?>
                <ul class="list-block">
                    <?php foreach ($upcomingSessions as $session): ?>
                        <li>
                            <strong><?= htmlspecialchars($session['subject_name']) ?></strong>
                            · <?= htmlspecialchars($session['day_label']) ?>
                            · <?= htmlspecialchars($session['time_range']) ?>
                            <span class="card__meta"><?= htmlspecialchars($session['relative_date']) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p class="card__meta">Chưa có lịch học nào trong thời gian tới.</p>
            <?php endif; ?>
        </section>

        <section class="card" id="recent-grades">
            <div class="card__header">
                <div>
                    <h3 class="card__title">Điểm số gần đây</h3>
                    <p class="card__meta">Theo dõi những đầu điểm vừa được cập nhật.</p>
                </div>
            </div>
            <?php if (!empty($recentGrades)): ?>
                <div class="data-table-wrapper">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th scope="col">Môn học</th>
                                <th scope="col">Cột điểm</th>
                                <th scope="col">Điểm</th>
                                <th scope="col">Ngày chấm</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentGrades as $grade): ?>
                                <tr>
                                    <td><?= htmlspecialchars($grade['subject_name']) ?></td>
                                    <td><?= htmlspecialchars($grade['column_name']) ?></td>
                                    <td>
                                        <?php if ($grade['score'] !== null): ?>
                                            <?= htmlspecialchars(number_format((float)$grade['score'], 1)) ?>
                                        <?php else: ?>
                                            <span class="card__meta">Chưa có</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars($formatDate($grade['grade_date'] ?? null)) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="card__meta">Chưa có cột điểm nào được cập nhật gần đây.</p>
            <?php endif; ?>
        </section>
    </div>

    <div class="panel-stack">
        <section class="card" id="attendance-overview">
            <div class="card__header">
                <div>
                    <h3 class="card__title">Chuyên cần <?= htmlspecialchars($attendanceSnapshot['range']['label'] ?? '') ?></h3>
                    <p class="card__meta">Theo dõi tỷ lệ đi học và số buổi vắng, trễ.</p>
                </div>
            </div>
            <?php if ($hasAttendanceData): ?>
                <div class="stat-grid">
                    <article class="card stat-card">
                        <span class="stat-card__value">
                            <?= $attendanceSnapshot['attendance_rate'] !== null
                                ? htmlspecialchars(number_format((float)$attendanceSnapshot['attendance_rate'], 1)) . '%'
                                : '—' ?>
                        </span>
                        <h4 class="stat-card__title">Tỷ lệ chuyên cần</h4>
                        <p class="stat-card__description"><?= htmlspecialchars($attendanceSnapshot['status_label'] ?? '') ?></p>
                    </article>
                    <article class="card stat-card">
                        <span class="stat-card__value"><?= htmlspecialchars((string)($attendanceSnapshot['present'] ?? 0)) ?></span>
                        <h4 class="stat-card__title">Có mặt</h4>
                        <p class="stat-card__description">Trong tổng <?= htmlspecialchars((string)($attendanceSnapshot['sessions'] ?? 0)) ?> buổi</p>
                    </article>
                    <article class="card stat-card">
                        <span class="stat-card__value"><?= htmlspecialchars((string)($attendanceSnapshot['absent'] ?? 0)) ?></span>
                        <h4 class="stat-card__title">Vắng</h4>
                        <p class="stat-card__description">Cần bổ sung lý do chính đáng</p>
                    </article>
                    <article class="card stat-card">
                        <span class="stat-card__value"><?= htmlspecialchars((string)($attendanceSnapshot['late'] ?? 0)) ?></span>
                        <h4 class="stat-card__title">Đi trễ</h4>
                        <p class="stat-card__description">Nhắc nhở giữ đúng giờ</p>
                    </article>
                </div>

                <?php if (!empty($timelinePreview)): ?>
                    <h4 class="card__subtitle">Nhật ký 5 buổi gần nhất</h4>
                    <ul class="list-block">
                        <?php foreach ($timelinePreview as $entry): ?>
                            <li>
                                <strong><?= htmlspecialchars($formatDate($entry['date'] ?? null)) ?></strong>
                                · <?= htmlspecialchars((string)($entry['present'] ?? 0)) ?> có mặt ·
                                <?= htmlspecialchars((string)($entry['absent'] ?? 0)) ?> vắng ·
                                <?= htmlspecialchars((string)($entry['late'] ?? 0)) ?> trễ
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            <?php else: ?>
                <p class="card__meta">Chưa có dữ liệu điểm danh trong khoảng thời gian này.</p>
            <?php endif; ?>
        </section>

        <section class="card" id="study-corner">
            <div class="card__header">
                <div>
                    <h3 class="card__title">Tài liệu & Góc học tập</h3>
                    <p class="card__meta">Những tài liệu mới giáo viên gửi cho lớp bạn.</p>
                </div>
            </div>
            <?php if (!empty($documents)): ?>
                <ul class="list-block">
                    <?php foreach ($documents as $document): ?>
                        <li>
                            <strong><?= htmlspecialchars($document['title']) ?></strong>
                            <span class="card__meta">
                                <?= htmlspecialchars($document['subject_name']) ?> · <?= htmlspecialchars($formatDate($document['uploaded_at'] ?? null)) ?>
                                <?php if (!empty($document['author'])): ?> · <?= htmlspecialchars($document['author']) ?><?php endif; ?>
                            </span>
                            <?php if (!empty($document['file_path'])): ?>
                                <div class="card__actions">
                                    <a class="btn btn-ghost" href="<?= htmlspecialchars($document['file_path']) ?>" target="_blank" rel="noopener">Tải xuống</a>
                                </div>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p class="card__meta">Chưa có tài liệu mới.</p>
            <?php endif; ?>
        </section>

        <section class="card" id="announcements">
            <div class="card__header">
                <div>
                    <h3 class="card__title">Thông báo mới</h3>
                    <p class="card__meta">Nắm bắt thông tin từ nhà trường và giáo viên.</p>
                </div>
            </div>
            <?php if (!empty($announcements)): ?>
                <ul class="list-block">
                    <?php foreach ($announcements as $announcement): ?>
                        <li>
                            <strong><?= htmlspecialchars($announcement['title'] ?? '') ?></strong>
                            <span class="card__meta">
                                <?= htmlspecialchars($formatDate($announcement['created_at'] ?? null)) ?>
                                <?php if (!empty($announcement['author'])): ?> · <?= htmlspecialchars($announcement['author']) ?><?php endif; ?>
                            </span>
                            <p class="card__meta"><?= nl2br(htmlspecialchars($announcement['content'] ?? '')) ?></p>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p class="card__meta">Hiện chưa có thông báo mới.</p>
            <?php endif; ?>
        </section>

        <section class="card" id="profile-basic">
            <div class="card__header">
                <div>
                    <h3 class="card__title">Thông tin cá nhân</h3>
                    <p class="card__meta">Kiểm tra lại các thông tin liên lạc quan trọng.</p>
                </div>
            </div>
            <ul class="list-block">
                <li><strong>Email:</strong> <?= htmlspecialchars($profile['email'] ?? ($currentUser['email'] ?? '—')) ?></li>
                <li><strong>Số điện thoại:</strong> <?= htmlspecialchars($profile['phone'] ?? '—') ?></li>
                <li><strong>Ngày sinh:</strong> <?= htmlspecialchars($formatDate($profile['date_of_birth'] ?? null)) ?></li>
                <li><strong>Địa chỉ:</strong> <?= htmlspecialchars($profile['address'] ?? '—') ?></li>
            </ul>
        </section>
    </div>
</div>

<?php
$content = ob_get_clean();
include __DIR__ . '/../layouts/main.php';
?>
