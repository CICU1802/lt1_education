<?php
// views/pages/auth/login.php (Cấu trúc HTML được tinh chỉnh để hoàn hảo)
?>
<div class="login-container">
        <!-- ===== CỘT TRÁI - BRANDING PANEL (chỉ hiển thị trên desktop) ===== -->
        <div class="login-panel brand-panel">
            <div class="brand-content">
                <div class="logo">
                    <div class="logo-text-container">
                        <span class="logo-text">LT1 EDUCATION</span>
                        <span class="logo-slogan">LEARN TO BE THE BEST</span>
                    </div>
                </div>
                <div class="brand-description">
                    <p>Giải pháp toàn diện cho việc quản lý điểm số và theo dõi học sinh một cách hiệu quả.</p>
                    <ul class="features-list">
                        <li class="feature-item"><i data-lucide="users" class="feature-icon"></i><span>Quản lý đa vai trò</span></li>
                        <li class="feature-item"><i data-lucide="trending-up" class="feature-icon"></i><span>Báo cáo thông minh</span></li>
                        <li class="feature-item"><i data-lucide="shield-check" class="feature-icon"></i><span>Bảo mật cao</span></li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- ===== CỘT PHẢI - FORM PANEL ===== -->
        <div class="login-panel form-panel">
            <button id="theme-toggle-btn" class="auth-theme-toggle" title="Chuyển đổi Dark/Light Mode">
                <i data-lucide="moon"></i>
            </button>
            <div class="form-container">
                <div class="form-header">
                    <h2 class="form-title">Chào mừng trở lại!</h2>
                    <p class="form-subtitle">Vui lòng đăng nhập để tiếp tục.</p>
                </div>

                <!-- Success/Error Messages -->
                <?php if (isset($_GET['logout']) && $_GET['logout'] === 'success'): ?>
                    <div class="alert alert-success" role="alert">
                        <i data-lucide="check-circle"></i> 
                        Đăng xuất thành công! Cảm ơn bạn đã sử dụng LT1 Education.
                    </div>
                <?php endif; ?>

                <?php if (isset($_SESSION['error_message'])): ?>
                    <div class="alert alert-danger" role="alert">
                        <i data-lucide="alert-circle"></i> 
                        <?php echo htmlspecialchars($_SESSION['error_message']); unset($_SESSION['error_message']); ?>
                    </div>
                <?php endif; ?>

                <form class="login-form" method="POST" action="/lt1_education/login">
                    <div class="form-group">
                        <label for="username" class="form-label">
                            <i data-lucide="user" class="label-icon"></i>
                            <span>Tên đăng nhập</span>
                        </label>
                        <div class="input-wrapper">
                            <input type="text" id="username" name="username" class="form-input" placeholder="Nhập tên đăng nhập" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="password" class="form-label">
                            <i data-lucide="lock" class="label-icon"></i>
                            <span>Mật khẩu</span>
                        </label>
                        <div class="input-wrapper">
                            <input type="password" id="password" name="password" class="form-input" placeholder="Nhập mật khẩu" required>
                            <button type="button" class="password-toggle" id="passwordToggle" aria-label="Hiện mật khẩu">
                                <i data-lucide="eye" class="toggle-icon show-icon"></i>
                                <i data-lucide="eye-off" class="toggle-icon hide-icon"></i>
                            </button>
                        </div>
                    </div>
                    <div class="form-options">
                        <label class="checkbox-label">
                            <input type="checkbox" name="remember_me" class="checkbox-input">
                            <span class="checkbox-custom"><i data-lucide="check" class="checkbox-icon"></i></span>
                            <span class="checkbox-text">Ghi nhớ tôi</span>
                        </label>
                        <a href="#" class="forgot-link">Quên mật khẩu?</a>
                    </div>
                    <button type="submit" class="login-btn">
                        <span>Đăng nhập</span>
                        <i data-lucide="arrow-right"></i>
                    </button>
                </form>
                 <div class="form-footer">
                    <p>&copy; 2025 LT1 Education. All rights reserved.</p>
                </div>
            </div>
        </div>
    </div>

