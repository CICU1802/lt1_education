<!-- views/pages/admin/dashboard.php -->
<div class="page-content admin-dashboard-page">
    
    <!-- Page Header -->
    <div class="page-header">
        <div class="page-header-content">
            <div class="page-header-left">
                <h1 class="page-title">
                    <i data-lucide="layout-dashboard"></i>
                    Bảng điều khiển
                </h1>
                <p class="page-subtitle">
                    Tổng quan các chỉ số và hoạt động chính của hệ thống
                </p>
            </div>
        </div>
    </div>
    
    <!-- Statistics Cards -->
    <div class="stats-row">
        <div class="stat-card">
            <div class="stat-icon student-stat">
                <i data-lucide="graduation-cap"></i>
            </div>
            <div class="stat-info">
                <div class="stat-number"><?php echo htmlspecialchars($stats['studentCount']); ?></div>
                <div class="stat-label">Học sinh</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon teacher-stat">
                <i data-lucide="user-check"></i>
            </div>
            <div class="stat-info">
                <div class="stat-number"><?php echo htmlspecialchars($stats['teacherCount']); ?></div>
                <div class="stat-label">Giáo viên</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon class-stat">
                <i data-lucide="school"></i>
            </div>
            <div class="stat-info">
                <div class="stat-number"><?php echo htmlspecialchars($stats['classCount']); ?></div>
                <div class="stat-label">Lớp học</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon subject-stat">
                 <i data-lucide="book-open"></i>
            </div>
            <div class="stat-info">
                <div class="stat-number"><?php echo htmlspecialchars($stats['subjectCount']); ?></div>
                <div class="stat-label">Môn học</div>
            </div>
        </div>
    </div>

    <!-- Main Content Grid (RESTRUCTURED) -->
    <div class="dashboard-grid">
        <!-- Recent Activities Widget -->
        <div class="widget-card activity-widget">
            <div class="widget-header">
                <div class="widget-title">
                    <i data-lucide="history" class="widget-icon"></i>
                    <h3>Hoạt động gần đây</h3>
                </div>
            </div>
            <div class="widget-content">
                <?php if (!empty($recentActivities)): ?>
                    <div class="activity-timeline">
                        <?php foreach ($recentActivities as $activity): ?>
                            <div class="activity-item" data-log-id="<?php echo $activity['log_id']; ?>">
                                <div class="activity-marker"></div>
                                <div class="activity-content">
                                    <div class="activity-text"><?php echo htmlspecialchars($activity['description']); ?></div>
                                    <div class="activity-meta">
                                        <span class="activity-time"><?php echo date('H:i, d/m/Y', strtotime($activity['created_at'] ?? 'now')); ?></span>
                                        <button class="dismiss-activity" data-log-id="<?php echo $activity['log_id']; ?>" title="Xóa hoạt động">
                                            <i data-lucide="x"></i>
                                        </button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                <?php else: ?>
                    <div class="empty-state">
                        <i data-lucide="activity" class="empty-icon"></i>
                        <p>Chưa có hoạt động nào gần đây</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- System Announcements Widget -->
        <div class="widget-card announcements-widget">
            <div class="widget-header">
                <div class="widget-title">
                    <i data-lucide="megaphone" class="widget-icon"></i>
                    <h3>Thông báo hệ thống</h3>
                </div>
            </div>
            <div class="widget-content">
                 <?php if (!empty($activeAnnouncements)): ?>
                    <div class="announcements-list">
                        <?php foreach ($activeAnnouncements as $announcement): ?>
                            <div class="announcement-item">
                                <h4 class="announcement-title">
                                    <i data-lucide="info" class="announcement-icon"></i>
                                    <?php echo htmlspecialchars($announcement['title']); ?>
                                </h4>
                                <p class="announcement-content"><?php echo htmlspecialchars($announcement['content']); ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <i data-lucide="bell-off" class="empty-icon"></i>
                        <p>Hiện không có thông báo nào</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Tải CSS và JS chuyên dụng -->
<link rel="stylesheet" href="/lt1_education/public/css/pages/admin/dashboard.css">
<script src="/lt1_education/public/js/pages/admin/dashboard.js"></script>

