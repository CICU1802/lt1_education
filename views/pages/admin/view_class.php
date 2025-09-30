<!-- views/pages/admin/view_class.php -->
<div class="page-content">
    <!-- Page Header -->
    <div class="page-header">
        <div class="page-header-content">
            <div class="page-header-left">
                <h1 class="page-title">
                    <i data-lucide="school"></i>
                    <?php echo htmlspecialchars($classInfo['class_name']); ?>
                </h1>
                <p class="page-subtitle">
                    Chi tiết thông tin, danh sách và phân công giảng dạy của lớp
                </p>
            </div>
            <div class="page-header-right">
                <a href="/lt1_education/admin/classes" class="btn btn-secondary">
                    <i data-lucide="arrow-left"></i>
                    Quay lại
                </a>
            </div>
        </div>
    </div>

    <!-- Stats Row -->
    <div class="stats-row">
        <div class="stat-card">
            <div class="stat-icon teacher-stat"><i data-lucide="user-check"></i></div>
            <div class="stat-info">
                <div class="stat-number-small"><?php echo htmlspecialchars($classInfo['homeroom_teacher_name'] ?? 'Chưa có'); ?></div>
                <div class="stat-label">GV chủ nhiệm</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon class-stat"><i data-lucide="calendar-days"></i></div>
            <div class="stat-info">
                <div class="stat-number-small"><?php echo htmlspecialchars($classInfo['year_name']); ?></div>
                <div class="stat-label">Năm học</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon student-stat"><i data-lucide="users"></i></div>
            <div class="stat-info">
                <div class="stat-number-small" id="student-count"><?php echo count($students); ?></div>
                <div class="stat-label">Sĩ số</div>
            </div>
        </div>
    </div>

    <!-- Details Grid -->
    <div class="details-grid">
        <!-- Student List Card -->
        <div class="table-card">
            <div class="table-header">
                <h3 class="table-title"><i data-lucide="list-checks"></i> Danh sách học sinh</h3>
            </div>
            <div class="table-wrapper">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Mã HS</th>
                            <th>Họ và Tên</th>
                            <th style="width: 50px;">Hành động</th>
                        </tr>
                    </thead>
                    <tbody id="student-list-tbody">
                        <?php if (empty($students)): ?>
                            <tr><td colspan="3" class="text-center text-muted">Chưa có học sinh nào trong lớp.</td></tr>
                        <?php else: ?>
                            <?php foreach($students as $student): ?>
                                <tr id="student-row-<?php echo $student['student_id']; ?>">
                                    <td><?php echo htmlspecialchars($student['student_code']); ?></td>
                                    <td><?php echo htmlspecialchars($student['full_name']); ?></td>
                                    <td>
                                        <button class="btn-action btn-delete btn-remove-student" 
                                                data-student-id="<?php echo $student['student_id']; ?>" 
                                                data-class-id="<?php echo $classInfo['class_id']; ?>"
                                                data-student-name="<?php echo htmlspecialchars($student['full_name']); ?>"
                                                title="Xóa khỏi lớp">
                                            <i data-lucide="user-minus"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="card-footer-form">
                <form class="add-form" method="POST" action="/lt1_education/admin/classes/add-student">
                    <input type="hidden" name="class_id" value="<?php echo $classInfo['class_id']; ?>">
                    <select name="student_id" required>
                        <option value="">-- Chọn học sinh để thêm vào lớp --</option>
                        <?php foreach($availableStudents as $s) echo "<option value='{$s['student_id']}'>{$s['full_name']} ({$s['student_code']})</option>"; ?>
                    </select>
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i data-lucide="plus"></i> Thêm
                    </button>
                </form>
            </div>
        </div>

        <!-- Teacher Assignment Card -->
        <div class="table-card">
            <div class="table-header">
                <h3 class="table-title"><i data-lucide="book-user"></i> Phân công giảng dạy</h3>
            </div>
            <div class="table-wrapper">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Môn học</th>
                            <th>Giáo viên phụ trách</th>
                        </tr>
                    </thead>
                    <tbody>
                         <?php if (empty($assignedTeachers)): ?>
                            <tr><td colspan="2" class="text-center text-muted">Chưa có phân công giảng dạy nào.</td></tr>
                        <?php else: ?>
                            <?php foreach($assignedTeachers as $assignment): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($assignment['subject_name']); ?></td>
                                    <td><?php echo htmlspecialchars($assignment['teacher_name']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="card-footer-form">
                <form class="add-form" method="POST" action="/lt1_education/admin/classes/assign-teacher">
                    <input type="hidden" name="class_id" value="<?php echo $classInfo['class_id']; ?>">
                    <input type="hidden" name="academic_year_id" value="<?php echo $classInfo['academic_year_id']; ?>">
                    <select name="subject_id" required>
                        <option value="">-- Chọn môn học --</option>
                        <?php foreach($subjects as $s) echo "<option value='{$s['subject_id']}'>{$s['subject_name']}</option>"; ?>
                    </select>
                    <select name="teacher_id" required>
                        <option value="">-- Chọn giáo viên --</option>
                        <?php foreach($availableTeachers as $t) echo "<option value='{$t['teacher_id']}'>{$t['full_name']}</option>"; ?>
                    </select>
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i data-lucide="plus"></i> Phân công
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Tải CSS và JS chuyên dụng -->
<link rel="stylesheet" href="/lt1_education/public/css/pages/admin/view-class.css">
<script src="/lt1_education/public/js/pages/admin/view-class.js"></script>

