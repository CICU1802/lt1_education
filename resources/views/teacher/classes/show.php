<?php
/** @var array $overview */
/** @var array $errors */
/** @var string|null $success */
/** @var array $currentUser */

$pageTitle = $pageTitle ?? 'Chi tiết lớp học';
$overview = $overview ?? [];
$classInfo = $overview['class'] ?? [];
$subjects = $overview['subjects'] ?? [];
$schedule = $overview['schedule'] ?? [];
$students = $overview['students'] ?? [];
$documents = $overview['documents'] ?? [];
$attendance = $overview['attendance'] ?? [];
$flaggedStudents = $attendance['flagged_students'] ?? [];
$errors = $errors ?? [];
$success = $success ?? null;
$hasFlash = $success || !empty($errors);

// Additional CSS for modal
$additionalCSS = [
    asset_url('css/components/modal.css')
];

// Additional JS for modal functionality
$additionalJS = [
    asset_url('js/teacher-class-detail.js')
];

$backUrl = url_for('teacher/classes');
$gradeUrl = url_for('teacher/grades') . '?class_id=' . urlencode((string)($classInfo['id'] ?? 0));
$attendanceUrl = url_for('teacher/attendance') . '?class_id=' . urlencode((string)($classInfo['id'] ?? 0));

ob_start();
?>
<section class="card">
    <div class="card__header">
        <div>
            <h2 class="card__title">Lớp <?= htmlspecialchars($classInfo['name'] ?? '') ?></h2>
            <p class="card__meta">Khối <?= htmlspecialchars($classInfo['grade'] ?? '') ?> · <?= htmlspecialchars((string)($classInfo['student_count'] ?? 0)) ?> học sinh</p>
        </div>
        <div class="card__actions">
            <a class="btn btn-secondary" href="<?= htmlspecialchars($backUrl) ?>">← Quay lại danh sách</a>
            <?php if (!empty($classInfo['id'])): ?>
                <a class="btn btn-primary" href="<?= htmlspecialchars($gradeUrl) ?>">Quản lý điểm</a>
                <a class="btn btn-ghost" href="<?= htmlspecialchars($attendanceUrl) ?>">Điểm danh</a>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($hasFlash): ?>
        <div class="flash-stack">
            <?php include __DIR__ . '/../../components/flash.php'; ?>
        </div>
    <?php endif; ?>

    <div class="class-overview__meta">
        <?php if (!empty($classInfo['homeroom_teacher'])): ?>
            <p class="card__meta">GVCN: <?= htmlspecialchars($classInfo['homeroom_teacher']) ?></p>
        <?php endif; ?>
        <p class="card__meta">Sĩ số hiện tại: <?= htmlspecialchars((string)($classInfo['student_count'] ?? 0)) ?> học sinh</p>
    </div>

    <?php if (!empty($attendance)): ?>
        <div class="class-overview__attendance">
            <p class="card__meta">
                Trạng thái chuyên cần <?= htmlspecialchars($attendance['range']['label'] ?? '') ?>:
                <strong><?= htmlspecialchars($attendance['status_label'] ?? '') ?></strong>
            </p>
            <?php if (!empty($attendance['has_data'])): ?>
                <div class="stat-grid stat-grid--compact">
                    <article class="stat-card">
                        <span class="stat-card__value">
                            <?= $attendance['attendance_rate'] !== null ? htmlspecialchars(number_format((float)$attendance['attendance_rate'], 1)) . '%' : '—' ?>
                        </span>
                        <h3 class="stat-card__title">Tỉ lệ hiện diện</h3>
                        <p class="stat-card__description">Trong <?= htmlspecialchars((string)($attendance['sessions'] ?? 0)) ?> buổi gần nhất</p>
                    </article>
                    <article class="stat-card">
                        <span class="stat-card__value"><?= htmlspecialchars((string)($attendance['absent'] ?? 0)) ?></span>
                        <h3 class="stat-card__title">Số buổi vắng</h3>
                        <p class="stat-card__description">Tổng vắng trong giai đoạn theo dõi</p>
                    </article>
                    <article class="stat-card">
                        <span class="stat-card__value"><?= htmlspecialchars((string)($attendance['late'] ?? 0)) ?></span>
                        <h3 class="stat-card__title">Đi trễ</h3>
                        <p class="stat-card__description">Số lần đi trễ đã ghi nhận</p>
                    </article>
                </div>
            <?php else: ?>
                <p class="card__meta">Chưa có dữ liệu điểm danh trong <?= htmlspecialchars((string)($attendance['range']['days'] ?? 0)) ?> ngày gần nhất.</p>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($subjects)): ?>
        <div class="class-overview__subjects">
            <h3 class="card__title">Môn phụ trách</h3>
            <div class="tag-group">
                <?php foreach ($subjects as $subject): ?>
                    <span class="tag"><?= htmlspecialchars($subject['name']) ?></span>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</section>

<?php if (!empty($attendance) && !empty($flaggedStudents)): ?>
    <section class="card">
        <h3 class="card__title">Học sinh cần lưu ý (<?= htmlspecialchars($attendance['range']['label'] ?? '') ?>)</h3>
        <div class="data-table-wrapper">
            <table class="data-table">
                <thead>
                    <tr>
                        <th scope="col">#</th>
                        <th scope="col">Họ và tên</th>
                        <th scope="col">Email</th>
                        <th scope="col">Vắng</th>
                        <th scope="col">Đi trễ</th>
                        <th scope="col">Buổi</th>
                        <th scope="col">Tỉ lệ hiện diện</th>
                        <th scope="col">Trạng thái</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($flaggedStudents as $index => $student): ?>
                        <tr>
                            <td><?= htmlspecialchars((string)($index + 1)) ?></td>
                            <td><?= htmlspecialchars($student['name']) ?></td>
                            <td><?= htmlspecialchars($student['email']) ?></td>
                            <td><?= htmlspecialchars((string)($student['absent_count'] ?? 0)) ?></td>
                            <td><?= htmlspecialchars((string)($student['late_count'] ?? 0)) ?></td>
                            <td><?= htmlspecialchars((string)($student['session_count'] ?? 0)) ?></td>
                            <td>
                                <?= isset($student['attendance_rate']) && $student['attendance_rate'] !== null
                                    ? htmlspecialchars(number_format((float)$student['attendance_rate'], 1)) . '%'
                                    : '—' ?>
                            </td>
                            <td><?= htmlspecialchars($student['status_label'] ?? '') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php elseif (!empty($attendance)): ?>
    <section class="card">
        <h3 class="card__title">Học sinh cần lưu ý</h3>
        <p class="card__meta">Không có học sinh nào cần lưu ý trong giai đoạn theo dõi.</p>
    </section>
<?php endif; ?>

<section class="card">
    <h3 class="card__title">Thời khóa biểu của bạn</h3>
    <?php if (!empty($schedule)): ?>
        <ul class="list-block">
            <?php foreach ($schedule as $item): ?>
                <li>
                    <strong><?= htmlspecialchars($item['subject_name']) ?></strong>
                    · <?= htmlspecialchars($item['day_label']) ?>
                    <?php if (!empty($item['time_range'])): ?>
                        · <?= htmlspecialchars($item['time_range']) ?>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php else: ?>
        <p class="card__meta">Chưa có lịch dạy nào cho lớp này.</p>
    <?php endif; ?>
</section>

<?php if (!empty($documents)): ?>
    <section class="card">
        <h3 class="card__title">Tài liệu gần đây</h3>
        <ul class="list-block">
            <?php foreach ($documents as $document): ?>
                <li>
                    <strong><?= htmlspecialchars($document['title']) ?></strong>
                    <span class="card__meta">Môn <?= htmlspecialchars($document['subject_name']) ?> · <?= htmlspecialchars($document['uploaded_at']) ?></span>
                    <a class="btn btn-ghost" href="<?= htmlspecialchars($document['file_path']) ?>" target="_blank" rel="noopener">Xem tài liệu</a>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
<?php endif; ?>

<section class="card">
    <h3 class="card__title">Danh sách học sinh</h3>
    <?php if (!empty($students)): ?>
        <div class="data-table-wrapper">
            <table class="data-table">
                <thead>
                    <tr>
                        <th scope="col">#</th>
                        <th scope="col">Họ và tên</th>
                        <th scope="col">Email</th>
                        <th scope="col">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($students as $index => $student): ?>
                        <tr>
                            <td><?= htmlspecialchars((string)($index + 1)) ?></td>
                            <td><?= htmlspecialchars($student['name']) ?></td>
                            <td><?= htmlspecialchars($student['email']) ?></td>
                            <td>
                                <button class="btn btn-sm btn-primary" 
                                        onclick="openStudentDetailModal(<?= htmlspecialchars(json_encode($student)) ?>)">
                                    👁️ Xem chi tiết
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <p class="card__meta">Chưa có học sinh nào được ghi danh vào lớp này.</p>
    <?php endif; ?>
</section>

<!-- Modal chi tiết học sinh -->
<div id="studentDetailModal" class="modal-backdrop" onclick="closeStudentDetailModal()">
    <div class="modal modal__content--large" onclick="event.stopPropagation()">
        <div class="modal__header">
            <h2 class="modal__title" id="modalStudentName">Chi tiết học sinh</h2>
            <button class="modal__close" onclick="closeStudentDetailModal()" aria-label="Đóng">
                <span aria-hidden="true">×</span>
            </button>
        </div>
        
        <div class="modal__body">
            <!-- Thông tin cơ bản -->
            <div class="student-info-card">
                <div class="info-grid">
                    <div class="info-item">
                        <span class="info-label">Họ và tên:</span>
                        <span class="info-value" id="modalStudentFullName">—</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Email:</span>
                        <span class="info-value" id="modalStudentEmail">—</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Lớp:</span>
                        <span class="info-value"><?= htmlspecialchars($classInfo['name'] ?? '') ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Mã học sinh:</span>
                        <span class="info-value" id="modalStudentId">—</span>
                    </div>
                </div>
            </div>

            <!-- Tabs -->
            <div class="tabs">
                <div class="tabs__nav">
                    <button class="tabs__tab tabs__tab--active" onclick="switchTab(event, 'overview')">
                        📊 Tổng quan
                    </button>
                    <button class="tabs__tab" onclick="switchTab(event, 'comments')">
                        💬 Nhận xét
                    </button>
                    <button class="tabs__tab" onclick="switchTab(event, 'grades')">
                        📝 Điểm số
                    </button>
                    <button class="tabs__tab" onclick="switchTab(event, 'attendance')">
                        📅 Chuyên cần
                    </button>
                </div>

                <div class="tabs__content">
                    <!-- Tab Tổng quan -->
                    <div id="overview" class="tabs__panel tabs__panel--active">
                        <div class="stat-grid">
                            <article class="stat-card">
                                <span class="stat-card__value" id="modalAttendanceRate">—</span>
                                <h3 class="stat-card__title">Tỉ lệ chuyên cần</h3>
                            </article>
                            <article class="stat-card">
                                <span class="stat-card__value" id="modalAvgGrade">—</span>
                                <h3 class="stat-card__title">Điểm trung bình</h3>
                            </article>
                            <article class="stat-card">
                                <span class="stat-card__value" id="modalCommentCount">—</span>
                                <h3 class="stat-card__title">Nhận xét gần đây</h3>
                            </article>
                        </div>
                        <p class="card__meta">Dữ liệu thống kê sẽ được cập nhật trong phiên bản tiếp theo.</p>
                    </div>

                    <!-- Tab Nhận xét -->
                    <div id="comments" class="tabs__panel" style="display: none;">
                        <div class="comment-section">
                            <h4>Viết nhận xét mới</h4>
                            <form id="commentForm" class="form" onsubmit="submitComment(event)">
                                <input type="hidden" id="commentStudentId" name="student_id">
                                <input type="hidden" name="class_id" value="<?= htmlspecialchars((string)($classInfo['id'] ?? 0)) ?>">
                                
                                <div class="form-group">
                                    <label class="form-label">Tiêu đề</label>
                                    <input type="text" name="title" class="form-control" required 
                                           placeholder="VD: Nhận xét tuần 10">
                                </div>

                                <div class="form-group">
                                    <label class="form-label">Nội dung nhận xét</label>
                                    <textarea name="content" class="form-control" rows="5" required
                                              placeholder="Viết nhận xét chi tiết về học sinh..."></textarea>
                                </div>

                                <div class="form-actions">
                                    <button type="submit" class="btn btn-primary">💬 Gửi nhận xét</button>
                                </div>
                            </form>

                            <hr class="divider">

                            <h4>Nhận xét đã gửi</h4>
                            <div id="commentsList" class="comments-list">
                                <p class="card__meta">Đang tải danh sách nhận xét...</p>
                            </div>
                        </div>
                    </div>

                    <!-- Tab Điểm số -->
                    <div id="grades" class="tabs__panel" style="display: none;">
                        <div id="gradesContent">
                            <p class="card__meta">Click để tải dữ liệu điểm số...</p>
                        </div>
                    </div>

                    <!-- Tab Chuyên cần -->
                    <div id="attendance" class="tabs__panel" style="display: none;">
                        <div id="attendanceContent">
                            <p class="card__meta">Click để tải dữ liệu chuyên cần...</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();
include __DIR__ . '/../../layouts/main.php';
?>
