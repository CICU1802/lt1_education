<!-- views/pages/student/dashboard.php -->
<div class="page-content student-dashboard-page">

    <!-- Welcome Card -->
    <div class="welcome-card">
        <div class="welcome-text">
            <h1 class="welcome-title">Chào mừng trở lại, <?php echo htmlspecialchars($studentName ?? 'bạn'); ?>!</h1>
            <p class="welcome-subtitle">Chúc bạn một ngày học tập hiệu quả và tràn đầy năng lượng.</p>
        </div>
    </div>

    <!-- Stats Grid -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon-wrapper gpa"><i data-lucide="graduation-cap" class="stat-icon"></i></div>
            <div class="stat-info">
                <span class="stat-value"><?php echo htmlspecialchars($gpa ?? 'N/A'); ?></span>
                <span class="stat-label">Điểm GPA HK1</span>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon-wrapper attendance"><i data-lucide="check-circle" class="stat-icon"></i></div>
            <div class="stat-info">
                <span class="stat-value"><?php echo htmlspecialchars($attendanceRate ?? 'N/A'); ?>%</span>
                <span class="stat-label">Chuyên cần</span>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon-wrapper rank"><i data-lucide="bar-chart-2" class="stat-icon"></i></div>
            <div class="stat-info">
                <span class="stat-value">#<?php echo htmlspecialchars($classRank ?? 'N/A'); ?></span>
                <span class="stat-label">Xếp hạng</span>
            </div>
        </div>
    </div>

    <!-- Main Dashboard Grid -->
    <div class="main-dashboard-grid">
        <!-- Grade Trend Chart -->
        <div class="content-card chart-card">
            <div class="card-header">
                <h3 class="card-title"><i data-lucide="trending-up"></i> Tiến độ học tập</h3>
            </div>
            <div class="card-body">
                <canvas id="gradeTrendChart"></canvas>
            </div>
        </div>
        
        <!-- Today's Schedule -->
        <div class="content-card schedule-card">
            <div class="card-header">
                <h3 class="card-title"><i data-lucide="calendar"></i> Lịch học hôm nay</h3>
            </div>
            <div class="card-body">
                <ul class="schedule-list">
                    <?php foreach ($todaySchedule ?? [] as $item): ?>
                        <li>
                            <div class="schedule-time"><?php echo htmlspecialchars($item['time']); ?></div>
                            <div class="schedule-subject"><?php echo htmlspecialchars($item['subject']); ?></div>
                            <div class="schedule-teacher"><?php echo htmlspecialchars($item['teacher']); ?></div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>

        <!-- Detailed Grades Table -->
        <div class="content-card grades-card">
            <div class="card-header">
                <h3 class="card-title"><i data-lucide="book-marked"></i> Bảng điểm tổng kết HK1</h3>
            </div>
            <div class="card-body table-wrapper">
                <table class="modern-table">
                    <thead>
                        <tr>
                            <th>Môn học</th>
                            <th>Điểm TB</th>
                            <th>Giáo viên</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($gradeData ?? [] as $grade): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($grade['subject']); ?></td>
                                <td><span class="grade-badge"><?php echo htmlspecialchars($grade['score']); ?></span></td>
                                <td><?php echo htmlspecialchars($grade['teacher']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Tải thư viện Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<!-- Tải CSS và JS riêng của trang -->
<link rel="stylesheet" href="/lt1_education/public/css/pages/student/student-dashboard.css">
<script src="/lt1_education/public/js/pages/student/student-dashboard.js"></script>

<!-- Truyền dữ liệu từ PHP sang JavaScript -->
<script>
    window.chartData = <?php echo json_encode($chartData ?? []); ?>;
</script>

