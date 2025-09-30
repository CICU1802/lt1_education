<!-- views/partials/sidebar_student.php -->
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
                <a href="/lt1_education/student/dashboard" class="nav-link">
                    <i data-lucide="layout-dashboard" class="nav-icon"></i>
                    <span class="nav-text">Bảng điều khiển</span>
                </a>
            </li>
            <li class="nav-item <?php echo ($activePage === 'grades') ? 'active' : ''; ?>">
                <a href="/lt1_education/student/grades" class="nav-link">
                    <i data-lucide="graduation-cap" class="nav-icon"></i>
                    <span class="nav-text">Bảng điểm</span>
                </a>
            </li>
            <li class="nav-item <?php echo ($activePage === 'learning-hub') ? 'active' : ''; ?>">
                <a href="/lt1_education/student/learning-hub" class="nav-link">
                    <i data-lucide="flask-conical" class="nav-icon"></i>
                    <span class="nav-text">Trung tâm Học tập</span>
                </a>
            </li>
             <li class="nav-item <?php echo ($activePage === 'schedule') ? 'active' : ''; ?>">
                <a href="/lt1_education/student/schedule" class="nav-link">
                    <i data-lucide="calendar" class="nav-icon"></i>
                    <span class="nav-text">Lịch học</span>
                </a>
            </li>
        </ul>
    </nav>
</aside>
