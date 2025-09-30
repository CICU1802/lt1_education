<!-- views/pages/admin/manage_users.php -->

<div class="page-content">
    
    <!-- Page Header -->
    <div class="page-header">
        <div class="page-header-content">
            <div class="page-header-left">
                <h1 class="page-title">
                    <i data-lucide="users"></i>
                    Quản lý người dùng
                </h1>
                <p class="page-subtitle">
                    Quản lý tài khoản học sinh, giáo viên và quản trị viên trong hệ thống
                </p>
            </div>
            <div class="page-header-right">
                <button id="add-user-btn" class="btn btn-primary">
                    <i data-lucide="user-plus"></i>
                    Thêm người dùng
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

    <?php if (isset($_SESSION['error_message'])): ?>
        <div class="alert alert-danger">
            <i data-lucide="alert-circle"></i>
            <span><?php echo htmlspecialchars($_SESSION['error_message']); unset($_SESSION['error_message']); ?></span>
        </div>
    <?php endif; ?>

    <!-- Statistics Cards -->
    <div class="stats-row">
        <div class="stat-card">
            <div class="stat-icon admin-stat">
                <i data-lucide="shield"></i>
            </div>
            <div class="stat-info">
                <div class="stat-number"><?php echo count(array_filter($users, fn($user) => $user['role'] === 'admin')); ?></div>
                <div class="stat-label">Quản trị viên</div>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon teacher-stat">
                <i data-lucide="graduation-cap"></i>
            </div>
            <div class="stat-info">
                <div class="stat-number"><?php echo count(array_filter($users, fn($user) => $user['role'] === 'teacher')); ?></div>
                <div class="stat-label">Giáo viên</div>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon student-stat">
                <i data-lucide="user"></i>
            </div>
            <div class="stat-info">
                <div class="stat-number"><?php echo count(array_filter($users, fn($user) => $user['role'] === 'student')); ?></div>
                <div class="stat-label">Học sinh</div>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon total-stat">
                <i data-lucide="users"></i>
            </div>
            <div class="stat-info">
                <div class="stat-number"><?php echo count($users); ?></div>
                <div class="stat-label">Tổng cộng</div>
            </div>
        </div>
    </div>

    <!-- Users Table -->
    <div class="table-card">
        <div class="table-header">
            <h3 class="table-title">
                <i data-lucide="list"></i>
                Danh sách người dùng
            </h3>
            <div class="search-box">
                <i data-lucide="search" class="search-icon"></i>
                <input type="text" id="user-search" class="search-input" placeholder="Tìm kiếm theo tên, mã số...">
            </div>
        </div>
        
        <div class="table-wrapper">
            <table class="data-table">
                <thead>
                    <tr>
                        <th><i data-lucide="user"></i> Người dùng</th>
                        <th><i data-lucide="shield"></i> Vai trò</th>
                        <th><i data-lucide="calendar"></i> Ngày sinh</th>
                        <th><i data-lucide="clock"></i> Tạo lúc</th>
                        <th><i data-lucide="settings"></i> Hành động</th>
                    </tr>
                </thead>
                <tbody id="users-table-body">
                    <?php foreach ($users as $user): ?>
                        <tr class="table-row" id="user-row-<?php echo $user['user_id']; ?>">
                            <td>
                                <div class="user-info">
                                    <div class="user-avatar">
                                        <?php echo strtoupper(substr($user['full_name'] ?? 'U', 0, 1)); ?>
                                    </div>
                                    <div class="user-details">
                                        <span class="username"><?php echo htmlspecialchars($user['full_name'] ?? 'N/A'); ?></span>
                                        <small><?php echo htmlspecialchars($user['username']); ?></small>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <?php
                                    $roleIcons = ['admin' => 'shield', 'teacher' => 'graduation-cap', 'student' => 'user'];
                                    $roleNames = ['admin' => 'Quản trị viên', 'teacher' => 'Giáo viên', 'student' => 'Học sinh'];
                                ?>
                                <span class="badge role-<?php echo $user['role']; ?>">
                                    <i data-lucide="<?php echo $roleIcons[$user['role']] ?? 'user'; ?>"></i>
                                    <?php echo $roleNames[$user['role']] ?? 'Không xác định'; ?>
                                </span>
                            </td>
                            <td>
                                <div class="date-info">
                                    <span class="date-main">
                                        <?php 
                                            if (!empty($user['date_of_birth'])) {
                                                echo date('d/m/Y', strtotime($user['date_of_birth']));
                                            } else {
                                                echo 'Chưa cập nhật';
                                            }
                                        ?>
                                    </span>
                                </div>
                            </td>
                            <td>
                                <div class="date-info">
                                    <span class="date-main"><?php echo date('d/m/Y', strtotime($user['created_at'])); ?></span>
                                    <span class="date-time"><?php echo date('H:i', strtotime($user['created_at'])); ?></span>
                                </div>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <button class="btn-action btn-edit" data-id="<?php echo $user['user_id']; ?>" title="Chỉnh sửa">
                                        <i data-lucide="edit-2"></i>
                                    </button>
                                    <button class="btn-action btn-delete" data-user-id="<?php echo $user['user_id']; ?>" title="Xóa">
                                        <i data-lucide="trash-2"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <div class="pagination-container">
            <span id="pagination-info"></span>
            <div class="pagination-controls">
                <button id="prev-page-btn" disabled>&laquo; Trước</button>
                <button id="next-page-btn" disabled>Sau &raquo;</button>
            </div>
        </div>
    </div>

    <!-- User Modal -->
    <div id="user-modal" class="modal">
        <div class="modal-overlay"></div>
        <div class="modal-content">
             <div class="modal-header">
                <div class="modal-header-icon"><i data-lucide="user-plus"></i></div>
                <h2 class="modal-title" id="modal-title">Thêm người dùng mới</h2>
                <button class="close-btn"><i data-lucide="x"></i></button>
            </div>
            <div class="modal-body">
                <form id="user-form" class="modern-form" method="POST">
                    <input type="hidden" id="user_id" name="user_id">
                    <input type="hidden" id="username_hidden" name="username_hidden">
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="full_name"></i> Họ và tên</label>
                            <input type="text" id="full_name" name="full_name" placeholder="Ví dụ: Nguyễn Văn A" required>
                        </div>
                        <div class="form-group" id="code-group">
                            <label for="code" id="code-label"></i> Mã số</label>
                            <input type="text" id="code" name="code" placeholder="Ví dụ: HS001" required>
                        </div>
                        <div class="form-group">
                            <label for="username"></i> Tên đăng nhập</label>
                            <input type="text" id="username" name="username" placeholder="Tên đăng nhập duy nhất" required>
                        </div>
                        <div class="form-group">
                            <label for="password"></i> Mật khẩu</label>
                            <input type="password" id="password" name="password" placeholder="Nhập mật khẩu mới">
                            <small class="form-text" id="password-help" style="display:none;">Để trống nếu không muốn thay đổi.</small>
                        </div>
                         <div class="form-group">
                            <label for="role"></i> Vai trò</label>
                            <select id="role" name="role" required>
                                <option value="student">Học sinh</option>
                                <option value="teacher">Giáo viên</option>
                                <option value="admin">Quản trị viên</option>
                            </select>
                        </div>
                        <div class="form-group" id="dob-group">
                            <label for="date_of_birth"></i> Ngày sinh</label>
                            <input type="date" id="date_of_birth" name="date_of_birth">
                        </div>
                    </div>
                    
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary cancel-btn">Hủy bỏ</button>
                        <button type="submit" class="btn btn-primary">
                        <span>Lưu thay đổi</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Tải CSS và JS chuyên dụng -->
<link rel="stylesheet" href="/lt1_education/public/css/pages/admin/users-management.css">
<script src="/lt1_education/public/js/pages/admin/users-management.js"></script>
