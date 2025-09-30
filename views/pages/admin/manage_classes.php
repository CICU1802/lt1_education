<!-- views/pages/admin/manage_classes.php -->
<div class="page-content">

    <!-- Page Header -->
    <div class="page-header">
        <div class="page-header-content">
            <div class="page-header-left">
                <h1 class="page-title">
                    <i data-lucide="school"></i>
                    Quản lý Lớp học
                </h1>
                <p class="page-subtitle">
                    Tạo, chỉnh sửa và phân công cho các lớp học trong hệ thống
                </p>
            </div>
            <div class="page-header-right">
                <button id="add-class-btn" class="btn btn-primary">
                    <i data-lucide="plus-circle"></i>
                    Thêm lớp học
                </button>
            </div>
        </div>
    </div>
    
    <!-- Success/Error Messages -->
    <?php if (isset($successMessage)): ?>
        <div class="alert alert-success">
            <i data-lucide="check-circle"></i>
            <span><?php echo htmlspecialchars($successMessage); ?></span>
        </div>
    <?php endif; ?>
    <?php if (isset($errorMessage)): ?>
        <div class="alert alert-danger">
            <i data-lucide="alert-circle"></i>
            <span><?php echo htmlspecialchars($errorMessage); ?></span>
        </div>
    <?php endif; ?>

    <!-- Statistics Cards -->
    <div class="stats-row">
        <div class="stat-card">
            <div class="stat-icon class-stat">
                <i data-lucide="school"></i>
            </div>
            <div class="stat-info">
                <div class="stat-number"><?php echo count($classes); ?></div>
                <div class="stat-label">Tổng số lớp học</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon student-stat">
                <i data-lucide="users"></i>
            </div>
            <div class="stat-info">
                <div class="stat-number"><?php echo array_sum(array_column($classes, 'student_count')); ?></div>
                <div class="stat-label">Tổng số học sinh</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon teacher-stat">
                <i data-lucide="graduation-cap"></i>
            </div>
            <div class="stat-info">
                <div class="stat-number"><?php echo count(array_unique(array_column($classes, 'homeroom_teacher_name'))); ?></div>
                <div class="stat-label">Giáo viên chủ nhiệm</div>
            </div>
        </div>
    </div>

    <!-- Classes Table -->
    <div class="table-card">
        <div class="table-header">
            <h3 class="table-title">
                <i data-lucide="list"></i>
                Danh sách lớp học
            </h3>
            <div class="search-box">
                <i data-lucide="search" class="search-icon"></i>
                <input type="text" id="class-search" class="search-input" placeholder="Tìm kiếm theo tên lớp, giáo viên...">
            </div>
        </div>
        
        <div class="table-wrapper">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Tên lớp</th>
                        <th>GVCN</th>
                        <th>Năm học</th>
                        <th>Sĩ số</th>
                        <th>Hành động</th>
                    </tr>
                </thead>
                <tbody id="classes-table-body">
                    <?php foreach ($classes as $class): ?>
                    <tr id="class-row-<?php echo $class['class_id']; ?>">
                        <td>
                            <a href="/lt1_education/admin/classes/view?id=<?php echo $class['class_id']; ?>" class="class-name-link">
                                <?php echo htmlspecialchars($class['class_name']); ?>
                            </a>
                        </td>
                        <td><?php echo htmlspecialchars($class['homeroom_teacher_name'] ?? 'Chưa phân công'); ?></td>
                        <td><span class="badge year-badge"><?php echo htmlspecialchars($class['academic_year_name']); ?></span></td>
                        <td><?php echo $class['student_count']; ?></td>
                        <td>
                             <div class="action-buttons">
                                <button class="btn-action btn-edit" data-id="<?php echo $class['class_id']; ?>" title="Chỉnh sửa">
                                    <i data-lucide="edit-2"></i>
                                </button>
                                <button class="btn-action btn-delete" data-id="<?php echo $class['class_id']; ?>" data-name="<?php echo htmlspecialchars($class['class_name']); ?>" title="Xóa">
                                    <i data-lucide="trash-2"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add/Edit Class Modal -->
<div id="class-modal" class="modal">
    <div class="modal-overlay"></div>
    <div class="modal-content">
        <div class="modal-header">
            <div class="modal-header-icon"><i data-lucide="school"></i></div>
            <h2 class="modal-title" id="class-modal-title">Thêm lớp học mới</h2>
            <button class="close-btn"><i data-lucide="x"></i></button>
        </div>
        <div class="modal-body">
            <form id="class-form" class="modern-form" method="POST">
                <input type="hidden" id="class_id" name="class_id">
                <div class="form-grid">
                    <div class="form-group full-width">
                        <label for="class_name"></i> Tên lớp học</label>
                        <input type="text" id="class_name" name="class_name" placeholder="Ví dụ: Lớp 10 Chuyên Tin" required>
                    </div>
                    <div class="form-group">
                        <label for="homeroom_teacher_id"></i> Giáo viên chủ nhiệm</label>
                        <select id="homeroom_teacher_id" name="homeroom_teacher_id" required>
                            <option value="">-- Chọn giáo viên --</option>
                            <?php foreach($formData['teachers'] as $teacher): ?>
                                <option value="<?php echo $teacher['teacher_id']; ?>"><?php echo htmlspecialchars($teacher['full_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="academic_year_id"></i> Năm học</label>
                        <select id="academic_year_id" name="academic_year_id" required>
                             <option value="">-- Chọn năm học --</option>
                            <?php foreach($formData['academicYears'] as $year): ?>
                                <option value="<?php echo $year['year_id']; ?>"><?php echo htmlspecialchars($year['year_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                 <div class="modal-footer">
                    <button type="button" class="btn btn-secondary cancel-btn">Hủy bỏ</button>
                    <button type="submit" class="btn btn-primary">
                        <span>Lưu lớp học</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Tải CSS và JS chuyên dụng -->
<link rel="stylesheet" href="/lt1_education/public/css/pages/admin/class-management.css">
<script src="/lt1_education/public/js/pages/admin/class-management.js"></script>

