<!-- views/pages/admin/reports.php -->

<div class="page-content">

    <!-- Page Header -->
    <div class="page-header">
        <div class="page-header-content">
            <div class="page-header-left">
                <h1 class="page-title">
                    <i data-lucide="bar-chart-3"></i>
                    Báo cáo & Thống kê
                </h1>
                <p class="page-subtitle">
                    Phân tích và trực quan hóa dữ liệu học tập toàn hệ thống
                </p>
            </div>
        </div>
    </div>

    <!-- Stats Row -->
    <div class="stats-row">
        <div class="stat-card">
            <div class="stat-icon gpa-stat">
                <i data-lucide="graduation-cap"></i>
            </div>
            <div class="stat-info">
                <div class="stat-number"><?php echo number_format($summaryStats['overallGpa'] ?? 0, 2); ?></div>
                <div class="stat-label">GPA Toàn trường</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon excellent-stat">
                <i data-lucide="award"></i>
            </div>
            <div class="stat-info">
                <div class="stat-number"><?php echo htmlspecialchars($summaryStats['excellentStudents'] ?? 0); ?></div>
                <div class="stat-label">Học sinh Giỏi</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon risk-stat">
                <i data-lucide="alert-triangle"></i>
            </div>
            <div class="stat-info">
                <div class="stat-number"><?php echo htmlspecialchars($summaryStats['atRiskStudents'] ?? 0); ?></div>
                <div class="stat-label">Cần cảnh báo</div>
            </div>
        </div>
    </div>

    <!-- Tab Navigation -->
    <div class="tabs-nav">
        <button class="tab-item active" data-tab="visual-reports">
            <i data-lucide="pie-chart"></i>
            Báo cáo Trực quan
        </button>
        <button class="tab-item" data-tab="detailed-stats">
            <i data-lucide="list-ordered"></i>
            Thống kê Chi tiết
        </button>
    </div>

    <!-- Tab Content -->
    <div class="tab-content">
        <!-- Tab 1: Visual Reports -->
        <div class="tab-pane active" id="visual-reports">
            <div class="reports-grid">
                <div class="widget-card chart-card">
                    <div class="widget-header"><div class="widget-title"><h3>Phổ Điểm GPA Toàn Trường</h3></div></div>
                    <div class="widget-content"><canvas id="gradeDistributionChart"></canvas></div>
                </div>
                <div class="widget-card chart-card">
                    <div class="widget-header"><div class="widget-title"><h3>So Sánh GPA Giữa Các Lớp</h3></div></div>
                    <div class="widget-content"><canvas id="classPerformanceChart"></canvas></div>
                </div>
            </div>
        </div>

        <!-- Tab 2: Detailed Statistics -->
        <div class="tab-pane" id="detailed-stats">
            <div class="table-card full-width-card">
                <div class="table-header">
                    <h3 class="table-title"><i data-lucide="file-spreadsheet"></i> Bảng Điểm Tổng Hợp Của Lớp</h3>
                    <div class="report-controls">
                        <select id="class-selector" class="control-select">
                            <option value="">-- Chọn một lớp --</option>
                            <?php foreach ($detailedData['allClasses'] as $class): ?>
                                <option value="<?php echo $class['class_id']; ?>"><?php echo htmlspecialchars($class['class_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button id="export-excel-btn" class="btn btn-primary btn-sm" disabled>
                            <i data-lucide="download"></i> Xuất Excel
                        </button>
                    </div>
                </div>
                <div id="class-grade-sheet-container" class="table-wrapper">
                    <div class="empty-state"><i data-lucide="mouse-pointer-square" class="empty-icon"></i><p>Vui lòng chọn một lớp để xem chi tiết.</p></div>
                </div>
            </div>

            <div class="reports-grid" style="margin-top: 2rem;">
                 <div class="table-card">
                    <div class="table-header"><h3 class="table-title"><i data-lucide="award"></i> Top 10 Học Sinh Xuất Sắc</h3></div>
                    <div class="table-wrapper">
                        <table class="data-table">
                            <thead><tr><th>Họ Tên</th><th>GPA</th></tr></thead>
                            <tbody id="top-students-tbody">
                            <?php foreach($detailedData['topStudents'] as $s): ?>
                                <tr><td><?php echo htmlspecialchars($s['full_name']); ?></td><td><span class="badge gpa-badge"><?php echo number_format($s['gpa'], 2); ?></span></td></tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="pagination-container" id="top-students-pagination">
                        <span class="pagination-info"></span>
                        <div class="pagination-controls"><button data-action="prev" disabled>&laquo; Trước</button><button data-action="next" disabled>Sau &raquo;</button></div>
                    </div>
                </div>
                <div class="table-card">
                    <div class="table-header"><h3 class="table-title"><i data-lucide="alert-triangle"></i> Học Sinh Cần Cảnh Báo</h3></div>
                    <div class="table-wrapper">
                        <table class="data-table">
                            <thead><tr><th>Họ Tên</th><th>Số môn yếu</th></tr></thead>
                            <tbody id="at-risk-students-tbody">
                            <?php foreach($detailedData['atRiskStudents'] as $s): ?>
                                <tr><td><?php echo htmlspecialchars($s['full_name']); ?></td><td><span class="badge risk-badge"><?php echo $s['low_grade_count']; ?></span></td></tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="pagination-container" id="at-risk-pagination">
                        <span class="pagination-info"></span>
                        <div class="pagination-controls"><button data-action="prev" disabled>&laquo; Trước</button><button data-action="next" disabled>Sau &raquo;</button></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Tải các thư viện bên ngoài -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdn.sheetjs.com/xlsx-latest/package/dist/xlsx.full.min.js"></script>
<script>
    window.performanceData = <?php echo json_encode($performanceData ?? []); ?>;
</script>
<link rel="stylesheet" href="/lt1_education/public/css/pages/admin/manage-reports.css">
<script src="/lt1_education/public/js/pages/admin/reports.js"></script>
