<?php
/** @var array $profileData */
/** @var array $formData */
/** @var array $formErrors */
/** @var array $errors */
/** @var string|null $success */
/** @var array $currentUser */

$pageTitle = $pageTitle ?? 'Hồ sơ của tôi';
$success = $success ?? null;
$errors = $errors ?? [];
$formData = $formData ?? [];
$formErrors = $formErrors ?? [];
$profileData = $profileData ?? [];

$student = $profileData['student'] ?? [];
$classInfo = $profileData['class'] ?? [];
$stats = $profileData['stats'] ?? [];
$schedule = $profileData['schedule'] ?? [];
$classmates = $profileData['classmates'] ?? [];
$documents = $profileData['documents'] ?? [];

$gradeStats = $stats['grades'] ?? [];
$attendanceStats = $stats['attendance'] ?? [];

$values = [
    'full_name' => $formData['full_name'] ?? ($student['name'] ?? ''),
    'email' => $formData['email'] ?? ($student['email'] ?? ''),
    'phone_number' => $formData['phone_number'] ?? ($student['phone'] ?? ''),
    'date_of_birth' => $formData['date_of_birth'] ?? ($student['date_of_birth_iso'] ?? ''),
    'address' => $formData['address'] ?? ($student['address'] ?? ''),
];

$hasFlash = $success || !empty($errors);

$formatDate = static function (?string $date): string {
    if (!$date) {
        return '—';
    }

    $timestamp = strtotime($date);
    return $timestamp ? date('d/m/Y', $timestamp) : $date;
};

ob_start();
?>

<section class="card">
    <div class="card__header">
        <div>
            <h2 class="card__title">Hồ sơ học sinh</h2>
            <p class="card__meta">Quản lý thông tin cá nhân, xem thời khóa biểu và cập nhật kênh liên lạc.</p>
        </div>
        <div class="card__meta">
            <?php if (!empty($classInfo['name'])): ?>
                Lớp <?= htmlspecialchars($classInfo['name']) ?>
            <?php endif; ?>
            <?php if (!empty($classInfo['grade_level'])): ?> · Khối <?= htmlspecialchars($classInfo['grade_level']) ?><?php endif; ?>
            <?php if (!empty($classInfo['homeroom_teacher'])): ?> · GVCN: <?= htmlspecialchars($classInfo['homeroom_teacher']) ?><?php endif; ?>
        </div>
    </div>
</section>

<?php if ($hasFlash): ?>
    <div class="flash-stack">
        <?php include __DIR__ . '/../components/flash.php'; ?>
    </div>
<?php endif; ?>

<div class="dashboard-panels">
    <div class="panel-stack">
        <section class="card">
            <div class="card__header">
                <div>
                    <h3 class="card__title">Thông tin liên lạc</h3>
                    <p class="card__meta">Cập nhật thông tin để giáo viên và nhà trường liên hệ kịp thời.</p>
                </div>
            </div>
            <form method="post" action="<?= htmlspecialchars(url_for('student/profile')) ?>" novalidate>
                <div class="form-control">
                    <label for="full_name" class="form-control__label">Họ và tên</label>
                    <input
                        type="text"
                        id="full_name"
                        name="full_name"
                        maxlength="100"
                        required
                        value="<?= htmlspecialchars($values['full_name']) ?>"
                        placeholder="Nhập họ và tên"
                    >
                    <?php if (isset($formErrors['full_name'])): ?>
                        <p class="form-control__error"><?= htmlspecialchars($formErrors['full_name']) ?></p>
                    <?php endif; ?>
                </div>

                <div class="form-control">
                    <label for="email" class="form-control__label">Email</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        required
                        maxlength="100"
                        value="<?= htmlspecialchars($values['email']) ?>"
                        placeholder="vd: student@lt1.edu.vn"
                    >
                    <?php if (isset($formErrors['email'])): ?>
                        <p class="form-control__error"><?= htmlspecialchars($formErrors['email']) ?></p>
                    <?php endif; ?>
                </div>

                <div class="form-control">
                    <label for="phone_number" class="form-control__label">Số điện thoại</label>
                    <input
                        type="tel"
                        id="phone_number"
                        name="phone_number"
                        inputmode="tel"
                        value="<?= htmlspecialchars($values['phone_number']) ?>"
                        placeholder="Nhập số điện thoại di động"
                    >
                    <?php if (isset($formErrors['phone_number'])): ?>
                        <p class="form-control__error"><?= htmlspecialchars($formErrors['phone_number']) ?></p>
                    <?php endif; ?>
                </div>

                <div class="form-control">
                    <label for="date_of_birth" class="form-control__label">Ngày sinh</label>
                    <input
                        type="date"
                        id="date_of_birth"
                        name="date_of_birth"
                        value="<?= htmlspecialchars($values['date_of_birth']) ?>"
                    >
                    <?php if (isset($formErrors['date_of_birth'])): ?>
                        <p class="form-control__error"><?= htmlspecialchars($formErrors['date_of_birth']) ?></p>
                    <?php endif; ?>
                </div>

                <div class="form-control">
                    <label for="address" class="form-control__label">Địa chỉ</label>
                    <textarea
                        id="address"
                        name="address"
                        rows="3"
                        maxlength="255"
                        placeholder="Địa chỉ liên lạc hiện tại"
                    ><?= htmlspecialchars($values['address']) ?></textarea>
                    <?php if (isset($formErrors['address'])): ?>
                        <p class="form-control__error"><?= htmlspecialchars($formErrors['address']) ?></p>
                    <?php endif; ?>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Lưu thay đổi</button>
                    <a class="btn btn-ghost" href="<?= htmlspecialchars(url_for('dashboard/student')) ?>">Về bảng điều khiển</a>
                </div>
            </form>
        </section>

        <section class="card">
            <div class="card__header">
                <div>
                    <h3 class="card__title">Bạn cùng lớp</h3>
                    <p class="card__meta">Kết nối với các bạn trong lớp để học nhóm hiệu quả.</p>
                </div>
            </div>
            <?php if (!empty($classmates)): ?>
                <ul class="list-block">
                    <?php foreach ($classmates as $classmate): ?>
                        <li>
                            <strong><?= htmlspecialchars($classmate['name']) ?></strong>
                            <span class="card__meta">Email: <?= htmlspecialchars($classmate['email'] ?? '—') ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p class="card__meta">Danh sách bạn cùng lớp sẽ hiển thị tại đây khi có dữ liệu.</p>
            <?php endif; ?>
        </section>
    </div>

    <div class="panel-stack">
        <section class="card">
            <div class="card__header">
                <div>
                    <h3 class="card__title">Thống kê học tập</h3>
                    <p class="card__meta">Tổng quan về điểm số và chuyên cần gần đây.</p>
                </div>
            </div>
            <section class="stat-grid">
                <article class="card stat-card">
                    <span class="stat-card__value">
                        <?= isset($gradeStats['average_score']) && $gradeStats['average_score'] !== null
                            ? htmlspecialchars(number_format((float)$gradeStats['average_score'], 1))
                            : '—' ?>
                    </span>
                    <h4 class="stat-card__title">Điểm trung bình</h4>
                    <p class="stat-card__description">
                        <?= htmlspecialchars(sprintf('%d/%d cột điểm đã chấm', (int)($gradeStats['graded_count'] ?? 0), (int)($gradeStats['total_columns'] ?? 0))) ?>
                    </p>
                </article>
                <article class="card stat-card">
                    <span class="stat-card__value">
                        <?= isset($attendanceStats['attendance_rate']) && $attendanceStats['attendance_rate'] !== null
                            ? htmlspecialchars(number_format((float)$attendanceStats['attendance_rate'], 1)) . '%'
                            : '—' ?>
                    </span>
                    <h4 class="stat-card__title">Tỷ lệ chuyên cần</h4>
                    <p class="stat-card__description"><?= htmlspecialchars($attendanceStats['status_label'] ?? 'Chưa có dữ liệu') ?></p>
                </article>
                <article class="card stat-card">
                    <span class="stat-card__value"><?= htmlspecialchars((string)($attendanceStats['present'] ?? 0)) ?></span>
                    <h4 class="stat-card__title">Có mặt</h4>
                    <p class="stat-card__description">Tổng số buổi trong kỳ xem gần nhất.</p>
                </article>
                <article class="card stat-card">
                    <span class="stat-card__value"><?= htmlspecialchars((string)($attendanceStats['absent'] ?? 0)) ?></span>
                    <h4 class="stat-card__title">Vắng mặt</h4>
                    <p class="stat-card__description"><?= htmlspecialchars((string)($attendanceStats['late'] ?? 0)) ?> lần đi trễ.</p>
                </article>
            </section>
        </section>

        <section class="card">
            <div class="card__header">
                <div>
                    <h3 class="card__title">Thời khóa biểu</h3>
                    <p class="card__meta">Sắp xếp theo thứ tự trong tuần.</p>
                </div>
            </div>
            <?php if (!empty($schedule)): ?>
                <ul class="list-block">
                    <?php foreach ($schedule as $entry): ?>
                        <li>
                            <strong><?= htmlspecialchars($entry['subject_name'] ?? '') ?></strong>
                            <span class="card__meta">
                                <?= htmlspecialchars($entry['day_label'] ?? '') ?> · <?= htmlspecialchars($entry['time_range'] ?? '') ?>
                                <?php if (!empty($entry['teacher_name'])): ?> · <?= htmlspecialchars($entry['teacher_name']) ?><?php endif; ?>
                            </span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p class="card__meta">Chưa có thời khóa biểu nào được phân công.</p>
            <?php endif; ?>
        </section>

        <section class="card" id="study-corner">
            <div class="card__header">
                <div>
                    <h3 class="card__title">Tài liệu học tập</h3>
                    <p class="card__meta">Các tài liệu mới nhất do giáo viên cung cấp.</p>
                </div>
            </div>
            <?php if (!empty($documents)): ?>
                <ul class="list-block">
                    <?php foreach ($documents as $document): ?>
                        <li>
                            <strong><?= htmlspecialchars($document['title']) ?></strong>
                            <span class="card__meta">
                                <?= htmlspecialchars($document['subject_name'] ?? '') ?> · <?= htmlspecialchars($document['uploaded_at'] ?? '') ?>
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
                <p class="card__meta">Tài liệu mới sẽ xuất hiện tại đây ngay khi giáo viên cập nhật.</p>
            <?php endif; ?>
        </section>
    </div>
</div>

<?php
$content = ob_get_clean();
include __DIR__ . '/../layouts/main.php';
?>