<!-- views/partials/sidebar_admin.php -->
<aside class="sidebar modern-sidebar">
    <div class="sidebar-header modern-sidebar-header">
        <div class="logo-container">
            <img src="/lt1_education/public/assets/images/logo.jpg" alt="Logo" class="sidebar-logo modern-logo">
            <div class="logo-glow"></div>
        </div>
        <div class="brand-info">
            <h2 class="sidebar-title modern-title">LT1 Education</h2>
            <span class="brand-tagline">Learn to be the best</span>
        </div>
    </div>
    
    <nav class="sidebar-nav modern-nav">
        <ul class="nav-list">
            <li class="nav-item <?php echo ($activePage === 'dashboard') ? 'active' : ''; ?>">
                <a href="/lt1_education/admin/dashboard" class="nav-link">
                    <i data-lucide="layout-dashboard" class="nav-icon"></i>
                    <span class="nav-text">Bảng điều khiển</span>
                </a>
            </li>
            <li class="nav-item <?php echo ($activePage === 'users') ? 'active' : ''; ?>">
                <a href="/lt1_education/admin/users" class="nav-link">
                    <i data-lucide="users" class="nav-icon"></i>
                    <span class="nav-text">Quản lý Người dùng</span>
                </a>
            </li>
            <li class="nav-item <?php echo ($activePage === 'classes') ? 'active' : ''; ?>">
                <a href="/lt1_education/admin/classes" class="nav-link">
                    <i data-lucide="school" class="nav-icon"></i>
                    <span class="nav-text">Quản lý Lớp học</span>
                </a>
            </li>
            <li class="nav-item <?php echo ($activePage === 'subjects') ? 'active' : ''; ?>">
                <a href="/lt1_education/admin/subjects" class="nav-link">
                    <i data-lucide="book" class="nav-icon"></i>
                    <span class="nav-text">Quản lý Môn học</span>
                </a>
            </li>
             <li class="nav-item <?php echo ($activePage === 'reports') ? 'active' : ''; ?>">
                <a href="/lt1_education/admin/reports" class="nav-link">
                    <i data-lucide="bar-chart-3" class="nav-icon"></i>
                    <span class="nav-text">Báo cáo & Thống kê</span>
                </a>
            </li>
        </ul>
    </nav>
</aside>
