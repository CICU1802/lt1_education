// public/js/pages/admin/reports.js - Logic cho trang Báo cáo & Thống kê

document.addEventListener('DOMContentLoaded', function() {
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }
    
    // =======================================================
    // === TAB SWITCHING LOGIC ===
    // =======================================================
    const tabs = document.querySelectorAll('.tab-item');
    const tabPanes = document.querySelectorAll('.tab-pane');

    tabs.forEach(tab => {
        tab.addEventListener('click', () => {
            // Deactivate all tabs and panes
            tabs.forEach(t => t.classList.remove('active'));
            tabPanes.forEach(p => p.classList.remove('active'));

            // Activate clicked tab and corresponding pane
            tab.classList.add('active');
            const targetPane = document.getElementById(tab.dataset.tab);
            if (targetPane) {
                targetPane.classList.add('active');
            }
        });
    });

    // =======================================================
    // === CHART INITIALIZATION ===
    // =======================================================
    const gradeDistributionChartEl = document.getElementById('gradeDistributionChart');
    if (!gradeDistributionChartEl) return; 

    const performanceData = window.performanceData || {};
    const textColor = getComputedStyle(document.documentElement).getPropertyValue('--text-primary').trim();
    const gridColor = getComputedStyle(document.documentElement).getPropertyValue('--border-color').trim();

    // Chart 1: Grade Distribution (Pie)
    new Chart(gradeDistributionChartEl.getContext('2d'), {
        type: 'pie',
        data: {
            labels: Object.keys(performanceData.gradeDistribution || {}),
            datasets: [{
                data: Object.values(performanceData.gradeDistribution || {}),
                backgroundColor: ['#22c55e', '#3b82f6', '#facc15', '#f97316', '#ef4444'],
                borderColor: getComputedStyle(document.documentElement).getPropertyValue('--surface-color').trim(),
                borderWidth: 2,
            }]
        },
        options: { 
            responsive: true, 
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom', labels: { color: textColor } }
            }
        }
    });

    // Chart 2: Class Performance (Bar)
    const classPerformanceChartEl = document.getElementById('classPerformanceChart');
    new Chart(classPerformanceChartEl.getContext('2d'), {
        type: 'bar',
        data: {
            labels: (performanceData.classPerformance || []).map(c => c.class_name),
            datasets: [{
                label: 'GPA Trung Bình',
                data: (performanceData.classPerformance || []).map(c => c.average_gpa),
                backgroundColor: getComputedStyle(document.documentElement).getPropertyValue('--primary-color').trim(),
                borderRadius: 4,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: { beginAtZero: true, max: 10, ticks: { color: textColor }, grid: { color: gridColor } },
                x: { ticks: { color: textColor }, grid: { display: false } }
            },
            plugins: { legend: { display: false } }
        }
    });

    // =======================================================
    // === DETAILED REPORT & EXCEL EXPORT LOGIC ===
    // =======================================================
    const classSelector = document.getElementById('class-selector');
    const container = document.getElementById('class-grade-sheet-container');
    const exportBtn = document.getElementById('export-excel-btn');

    if (classSelector) {
        classSelector.addEventListener('change', function() {
            const classId = this.value;
            if (!classId) {
                container.innerHTML = '<div class="empty-state"><i data-lucide="mouse-pointer-square" class="empty-icon"></i><p>Vui lòng chọn một lớp để xem chi tiết.</p></div>';
                if(lucide) lucide.createIcons();
                exportBtn.disabled = true;
                return;
            }

            container.innerHTML = '<p style="text-align:center; padding: 2rem;">Đang tải dữ liệu...</p>';
            fetch(`/lt1_education/admin/reports/class-grade-sheet?class_id=${classId}`)
                .then(response => response.json())
                .then(data => {
                    renderGradeSheet(data);
                    exportBtn.disabled = false;
                })
                .catch(error => {
                    container.innerHTML = '<div class="empty-state"><i data-lucide="wifi-off" class="empty-icon"></i><p>Lỗi khi tải dữ liệu. Vui lòng thử lại.</p></div>';
                    if(lucide) lucide.createIcons();
                    console.error('Fetch error:', error);
                });
        });
    }

    function renderGradeSheet(data) {
        if (!data || !data.subjects || !data.students || Object.keys(data.students).length === 0) {
            container.innerHTML = '<div class="empty-state"><i data-lucide="database-zap" class="empty-icon"></i><p>Không có dữ liệu điểm cho lớp này.</p></div>';
             if(lucide) lucide.createIcons();
            return;
        }
        let tableHTML = '<table class="data-table" id="grade-sheet-table"><thead><tr><th>Họ Tên Học Sinh</th>';
        const subjectIds = Object.keys(data.subjects);
        subjectIds.forEach(id => { tableHTML += `<th>${data.subjects[id]}</th>`; });
        tableHTML += '</tr></thead><tbody>';

        Object.keys(data.students).forEach(studentId => {
            tableHTML += `<tr><td>${data.students[studentId]}</td>`;
            subjectIds.forEach(subjectId => {
                const score = data.grades[studentId]?.[subjectId] ?? '-';
                tableHTML += `<td>${score}</td>`;
            });
            tableHTML += '</tr>';
        });

        tableHTML += '</tbody></table>';
        container.innerHTML = tableHTML;
    }

    if (exportBtn) {
        exportBtn.addEventListener('click', function() {
            const table = document.getElementById('grade-sheet-table');
            if (table) {
                const wb = XLSX.utils.table_to_book(table, {sheet: "BangDiem"});
                const className = classSelector.options[classSelector.selectedIndex].text.replace(/\s/g, '_');
                XLSX.writeFile(wb, `BangDiem_${className}.xlsx`);
            }
        });
    }

    // =======================================================
    // === PAGINATION LOGIC ===
    // =======================================================
    function setupPagination(tableBody, paginationContainer, rowsPerPage = 5) {
        if (!tableBody || !paginationContainer) return;

        const rows = Array.from(tableBody.querySelectorAll('tr'));
        if (rows.length <= rowsPerPage) {
            paginationContainer.style.display = 'none';
            return;
        }

        const totalRows = rows.length;
        const totalPages = Math.ceil(totalRows / rowsPerPage);
        let currentPage = 1;

        const infoEl = paginationContainer.querySelector('.pagination-info');
        const prevBtn = paginationContainer.querySelector('[data-action="prev"]');
        const nextBtn = paginationContainer.querySelector('[data-action="next"]');

        function render() {
            rows.forEach(row => row.style.display = 'none');
            const start = (currentPage - 1) * rowsPerPage;
            const end = start + rowsPerPage;
            rows.slice(start, end).forEach(row => row.style.display = '');
            const endInfo = Math.min(end, totalRows);
            infoEl.textContent = `Hiển thị ${start + 1}-${endInfo} của ${totalRows}`;
            prevBtn.disabled = currentPage === 1;
            nextBtn.disabled = currentPage === totalPages;
        }
        
        prevBtn.addEventListener('click', () => { if (currentPage > 1) { currentPage--; render(); } });
        nextBtn.addEventListener('click', () => { if (currentPage < totalPages) { currentPage++; render(); } });
        
        render();
    }
    
    // Initialize pagination for both tables
    setupPagination(
        document.getElementById('top-students-tbody'), 
        document.getElementById('top-students-pagination'), 
        5
    );
    setupPagination(
        document.getElementById('at-risk-students-tbody'), 
        document.getElementById('at-risk-pagination'), 
        5
    );
});
