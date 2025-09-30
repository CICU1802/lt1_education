<!-- views/pages/admin/manage_subjects.php -->

<div class="page-content">
    
    <!-- Page Header -->
    <div class="page-header">
        <div class="page-header-content">
            <div class="page-header-left">
                <h1 class="page-title">
                    <i data-lucide="book-open"></i>
                    Quản lý Môn học
                </h1>
                <p class="page-subtitle">
                    Thêm, sửa, và xóa các môn học trong hệ thống
                </p>
            </div>
            <div class="page-header-right">
                <button id="add-subject-btn" class="btn btn-primary">
                    <i data-lucide="plus-circle"></i>
                    Thêm môn học
                </button>
            </div>
        </div>
    </div>

    <!-- Stats Row -->
    <div class="stats-row">
        <div class="stat-card">
            <div class="stat-icon subject-stat">
                <i data-lucide="book-open-check"></i>
            </div>
            <div class="stat-info">
                <div class="stat-number"><?php echo count($subjects); ?></div>
                <div class="stat-label">Tổng số môn học</div>
            </div>
        </div>
    </div>

    <!-- Subjects Table -->
    <div class="table-card">
        <div class="table-header">
            <h3 class="table-title">
                <i data-lucide="list"></i>
                Danh sách môn học
            </h3>
        </div>
        
        <div class="table-wrapper">
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width: 80px;">ID</th>
                        <th>Tên Môn Học</th>
                        <th style="width: 150px;">Hành động</th>
                    </tr>
                </thead>
                <tbody id="subjects-table-body">
                    <?php foreach ($subjects as $subject): ?>
                        <tr id="subject-row-<?php echo $subject['subject_id']; ?>">
                            <td><span class="badge id-badge">#<?php echo $subject['subject_id']; ?></span></td>
                            <td><?php echo htmlspecialchars($subject['subject_name']); ?></td>
                            <td>
                                <div class="action-buttons">
                                    <button class="btn-action btn-edit-subject" data-id="<?php echo $subject['subject_id']; ?>" title="Chỉnh sửa">
                                        <i data-lucide="edit-2"></i>
                                    </button>
                                    <button class="btn-action btn-delete-subject" data-id="<?php echo $subject['subject_id']; ?>" data-name="<?php echo htmlspecialchars($subject['subject_name']); ?>" title="Xóa">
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

<!-- Add/Edit Subject Modal -->
<div id="subject-modal" class="modal">
    <div class="modal-overlay"></div>
    <div class="modal-content">
        <div class="modal-header">
            <div class="modal-header-icon"><i data-lucide="book-open"></i></div>
            <h2 class="modal-title" id="subject-modal-title">Thêm môn học mới</h2>
            <button class="close-btn"><i data-lucide="x"></i></button>
        </div>
        <div class="modal-body">
            <form id="subject-form" class="modern-form" method="POST">
                <input type="hidden" id="subject_id" name="subject_id">
                <div class="form-grid">
                    <div class="form-group full-width">
                        <label for="subject_name"></i> Tên môn học</label>
                        <input type="text" id="subject_name" name="subject_name" placeholder="Ví dụ: Toán" required>
                    </div>
                </div>
                 <div class="modal-footer">
                    <button type="button" class="btn btn-secondary cancel-btn">Hủy bỏ</button>
                    <button type="submit" class="btn btn-primary">
                        <span>Lưu môn học</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>


<!-- Tải CSS và JS chuyên dụng -->
<link rel="stylesheet" href="/lt1_education/public/css/pages/admin/manage-subjects.css">
<script src="/lt1_education/public/js/pages/admin/manage-subjects.js"></script>
