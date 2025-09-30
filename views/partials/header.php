<header class="header modern-header">
    <div class="header-content">
        <div class="header-left">
            <!-- Nút thu gọn sidebar cho Desktop -->
            <button id="sidebar-collapse-btn" class="sidebar-toggle-btn desktop-only modern-btn">
                <i data-lucide="menu" class="btn-icon"></i>
                <span class="btn-ripple"></span>
            </button>
            <!-- Nút hamburger cho Mobile -->
            <button id="sidebar-toggle-btn-mobile" class="sidebar-toggle-btn mobile-only modern-btn">
                <i data-lucide="menu" class="btn-icon"></i>
                <span class="btn-ripple"></span>
            </button>
            <div class="page-title-wrapper">
                <h1 class="page-title"><?php echo $pageTitle ?? 'Bảng điều khiển'; ?></h1>
                <div class="title-underline"></div>
            </div>
        </div>
        <div class="header-right">
            <!-- NÚT CHUYỂN ĐỔI THEME -->
            <button id="theme-toggle-btn" class="header-btn modern-btn theme-btn" title="Chuyển đổi Dark/Light Mode">
                <i data-lucide="moon" class="btn-icon theme-icon"></i>
                <span class="btn-ripple"></span>
            </button>

            <?php if (isset($currentUser) && $currentUser): ?>
                <!-- ===== USER DROPDOWN (CẤU TRÚC MỚI) ===== -->
                <div class="user-dropdown-container">
                    <button id="user-dropdown-toggle" class="user-info modern-user-info">
                        <div class="user-avatar">
                            <span class="avatar-text"><?php echo strtoupper(substr($currentUser['username'], 0, 1)); ?></span>
                        </div>
                        <div class="user-details">
                            <span class="user-name"><?php echo htmlspecialchars($currentUser['username']); ?></span>
                            <span class="user-role"><?php echo ucfirst(htmlspecialchars($currentUser['role'])); ?></span>
                        </div>
                        <i data-lucide="chevron-down" class="dropdown-arrow"></i>
                    </button>
                    
                    <div id="user-dropdown-menu" class="user-dropdown-menu">
                        <div class="dropdown-header">
                            <span class="dropdown-username"><?php echo htmlspecialchars($currentUser['username']); ?></span>
                            <span class="dropdown-role">Quyền: <?php echo ucfirst(htmlspecialchars($currentUser['role'])); ?></span>
                        </div>
                        <a href="#" class="dropdown-item">
                            <i data-lucide="user-cog"></i>
                            <span>Hồ sơ của tôi</span>
                        </a>
                        <a href="/lt1_education/logout" id="logout-link" class="dropdown-item logout-item">
                            <i data-lucide="log-out"></i>
                            <span>Đăng xuất</span>
                        </a>
                    </div>
                </div>
                <!-- ===== KẾT THÚC USER DROPDOWN ===== -->
            <?php endif; ?>
        </div>
    </div>
    <div class="header-glow"></div>
</header>
