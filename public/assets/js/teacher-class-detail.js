/**
 * Teacher Class Detail - Student Modal Management
 * LT1 Education
 */

let currentStudent = null;

/**
 * Open student detail modal with student data
 */
function openStudentDetailModal(student) {
    currentStudent = student;
    
    // Populate student info
    document.getElementById('modalStudentName').textContent = 'Chi tiết: ' + student.name;
    document.getElementById('modalStudentFullName').textContent = student.name;
    document.getElementById('modalStudentEmail').textContent = student.email;
    document.getElementById('modalStudentId').textContent = student.id || student.user_id;
    document.getElementById('commentStudentId').value = student.id || student.user_id;
    
    // Get class_id from URL or hidden input
    const classId = getClassIdFromContext();
    
    // Reset to overview tab (without creating fake events to avoid conflicts)
    resetToOverviewTab();
    
    // Show modal with proper class
    const modalBackdrop = document.getElementById('studentDetailModal');
    if (modalBackdrop) {
        modalBackdrop.classList.add('is-visible');
        document.body.style.overflow = 'hidden';
    }
    
    // Load data for tabs
    loadStudentOverview(student.id || student.user_id, classId);
    loadStudentComments(student.id || student.user_id);
}

/**
 * Get class ID from URL or context
 */
function getClassIdFromContext() {
    // Try to get from URL query parameter
    const urlParams = new URLSearchParams(window.location.search);
    const classId = urlParams.get('id') || urlParams.get('class_id');
    
    if (classId) {
        return parseInt(classId);
    }
    
    // Try to get from hidden input or data attribute
    const classInput = document.querySelector('[name="class_id"]');
    if (classInput) {
        return parseInt(classInput.value);
    }
    
    return 0;
}

/**
 * Close student detail modal
 */
function closeStudentDetailModal() {
    const modalBackdrop = document.getElementById('studentDetailModal');
    if (modalBackdrop) {
        modalBackdrop.classList.remove('is-visible');
    }
    document.body.style.overflow = '';
    currentStudent = null;
}

/**
 * Reset modal to overview tab (direct DOM manipulation, no events)
 */
function resetToOverviewTab() {
    // Remove active class from all tabs
    document.querySelectorAll('.tabs__tab').forEach(tab => {
        tab.classList.remove('tabs__tab--active');
    });
    
    // Hide all panels
    document.querySelectorAll('.tabs__panel').forEach(panel => {
        panel.style.display = 'none';
    });
    
    // Show overview tab and panel
    const overviewTab = document.querySelector('.tabs__tab:first-child');
    if (overviewTab) {
        overviewTab.classList.add('tabs__tab--active');
    }
    
    const overviewPanel = document.getElementById('overview');
    if (overviewPanel) {
        overviewPanel.style.display = 'block';
    }
}

/**
 * Switch between tabs
 */
function switchTab(event, tabId) {
    // Remove active class from all tabs and panels
    document.querySelectorAll('.tabs__tab').forEach(tab => {
        tab.classList.remove('tabs__tab--active');
    });
    document.querySelectorAll('.tabs__panel').forEach(panel => {
        panel.style.display = 'none';
    });
    
    // Add active class to clicked tab and show corresponding panel
    event.target.classList.add('tabs__tab--active');
    const targetPanel = document.getElementById(tabId);
    if (targetPanel) {
        targetPanel.style.display = 'block';
    }
    
    // Load data for specific tabs when switching
    if (!currentStudent) return;
    
    const classId = getClassIdFromContext();
    const studentId = currentStudent.id || currentStudent.user_id;
    
    if (tabId === 'grades') {
        loadStudentGrades(studentId, classId);
    } else if (tabId === 'attendance') {
        loadStudentAttendance(studentId, classId);
    }
}

/**
 * Get base URL for API calls
 */
function getBaseUrl() {
    // Extract base path from current URL
    const path = window.location.pathname;
    const publicIndex = path.indexOf('/public');
    if (publicIndex !== -1) {
        return path.substring(0, publicIndex) + '/public';
    }
    return '';
}

/**
 * Load student overview statistics
 */
function loadStudentOverview(studentId, classId) {
    const baseUrl = getBaseUrl();
    fetch(`${baseUrl}/teacher/student/overview?student_id=${studentId}&class_id=${classId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const overview = data.data;
                
                // Update overview stats
                document.getElementById('modalAttendanceRate').textContent = 
                    overview.attendance_rate ? overview.attendance_rate + '%' : '—';
                
                document.getElementById('modalAvgGrade').textContent = 
                    overview.average_grade !== null ? overview.average_grade.toFixed(2) : '—';
                
                document.getElementById('modalCommentCount').textContent = 
                    overview.recent_comments || 0;
            } else {
                console.error('Failed to load overview:', data.message);
            }
        })
        .catch(error => {
            console.error('Error loading overview:', error);
        });
}

/**
 * Load student grades
 */
function loadStudentGrades(studentId, classId) {
    const gradesContainer = document.getElementById('gradesContent');
    if (!gradesContainer) return;
    
    gradesContainer.innerHTML = '<p class="card__meta">Đang tải điểm số...</p>';
    
    const baseUrl = getBaseUrl();
    const url = `${baseUrl}/teacher/student/grades?student_id=${studentId}&class_id=${classId}`;
    console.log('Fetching grades from:', url);
    
    fetch(url)
        .then(response => {
            console.log('Grades response status:', response.status);
            return response.json();
        })
        .then(data => {
            console.log('Grades data:', data);
            if (data.success) {
                const { grades, average, total_columns, graded_columns } = data.data;
                
                if (grades.length === 0) {
                    gradesContainer.innerHTML = '<p class="card__meta">Chưa có cột điểm nào cho lớp này.</p>';
                    return;
                }
                
                let html = `
                    <div class="grades-summary">
                        <div class="stat-grid stat-grid--compact">
                            <article class="stat-card">
                                <span class="stat-card__value">${average !== null ? average.toFixed(2) : '—'}</span>
                                <h4 class="stat-card__title">Điểm TB</h4>
                            </article>
                            <article class="stat-card">
                                <span class="stat-card__value">${graded_columns}/${total_columns}</span>
                                <h4 class="stat-card__title">Đã chấm điểm</h4>
                            </article>
                        </div>
                    </div>
                    
                    <div class="data-table-wrapper">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Cột điểm</th>
                                    <th>Môn học</th>
                                    <th>Hệ số</th>
                                    <th>Điểm</th>
                                </tr>
                            </thead>
                            <tbody>
                `;
                
                grades.forEach(grade => {
                    html += `
                        <tr>
                            <td>${escapeHtml(grade.column_name)}</td>
                            <td>${escapeHtml(grade.subject_name)}</td>
                            <td>${grade.weight}</td>
                            <td><strong>${grade.score !== null ? grade.score : '—'}</strong></td>
                        </tr>
                    `;
                });
                
                html += `
                            </tbody>
                        </table>
                    </div>
                `;
                
                gradesContainer.innerHTML = html;
            } else {
                gradesContainer.innerHTML = '<p class="card__meta text-danger">Không thể tải điểm số.</p>';
            }
        })
        .catch(error => {
            console.error('Error loading grades:', error);
            gradesContainer.innerHTML = '<p class="card__meta text-danger">Lỗi khi tải điểm số.</p>';
        });
}

/**
 * Load student attendance records
 */
function loadStudentAttendance(studentId, classId) {
    const attendanceContainer = document.getElementById('attendanceContent');
    if (!attendanceContainer) return;
    
    attendanceContainer.innerHTML = '<p class="card__meta">Đang tải dữ liệu chuyên cần...</p>';
    
    const baseUrl = getBaseUrl();
    const url = `${baseUrl}/teacher/student/attendance?student_id=${studentId}&class_id=${classId}`;
    console.log('Fetching attendance from:', url);
    
    fetch(url)
        .then(response => {
            console.log('Attendance response status:', response.status);
            return response.json();
        })
        .then(data => {
            console.log('Attendance data:', data);
            if (data.success) {
                const { records, statistics } = data.data;
                
                if (records.length === 0) {
                    attendanceContainer.innerHTML = '<p class="card__meta">Chưa có dữ liệu điểm danh.</p>';
                    return;
                }
                
                const statusLabels = {
                    'present': 'Có mặt',
                    'absent': 'Vắng',
                    'late': 'Đi trễ',
                    'excused': 'Có phép'
                };
                
                const statusClasses = {
                    'present': 'badge-success',
                    'absent': 'badge-danger',
                    'late': 'badge-warning',
                    'excused': 'badge-info'
                };
                
                let html = `
                    <div class="attendance-summary">
                        <div class="stat-grid stat-grid--compact">
                            <article class="stat-card">
                                <span class="stat-card__value">${statistics.attendance_rate}%</span>
                                <h4 class="stat-card__title">Tỉ lệ hiện diện</h4>
                            </article>
                            <article class="stat-card">
                                <span class="stat-card__value">${statistics.present}</span>
                                <h4 class="stat-card__title">Có mặt</h4>
                            </article>
                            <article class="stat-card">
                                <span class="stat-card__value">${statistics.absent}</span>
                                <h4 class="stat-card__title">Vắng</h4>
                            </article>
                            <article class="stat-card">
                                <span class="stat-card__value">${statistics.late}</span>
                                <h4 class="stat-card__title">Đi trễ</h4>
                            </article>
                        </div>
                    </div>
                    
                    <h4>Lịch sử điểm danh (30 buổi gần nhất)</h4>
                    <div class="data-table-wrapper">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Ngày</th>
                                    <th>Môn học</th>
                                    <th>Trạng thái</th>
                                </tr>
                            </thead>
                            <tbody>
                `;
                
                records.forEach(record => {
                    const statusClass = statusClasses[record.status] || 'badge-secondary';
                    const statusLabel = statusLabels[record.status] || record.status;
                    
                    html += `
                        <tr>
                            <td>${escapeHtml(record.formatted_date)}</td>
                            <td>${escapeHtml(record.subject_name)}</td>
                            <td><span class="badge ${statusClass}">${statusLabel}</span></td>
                        </tr>
                    `;
                });
                
                html += `
                            </tbody>
                        </table>
                    </div>
                `;
                
                attendanceContainer.innerHTML = html;
            } else {
                attendanceContainer.innerHTML = '<p class="card__meta text-danger">Không thể tải dữ liệu chuyên cần.</p>';
            }
        })
        .catch(error => {
            console.error('Error loading attendance:', error);
            attendanceContainer.innerHTML = '<p class="card__meta text-danger">Lỗi khi tải dữ liệu chuyên cần.</p>';
        });
}

/**
 * Escape HTML to prevent XSS
 */
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

/**
 * Load student comments from server
 */
function loadStudentComments(studentId) {
    const commentsList = document.getElementById('commentsList');
    commentsList.innerHTML = '<p class="card__meta">Đang tải...</p>';
    
    // TODO: Fetch comments via AJAX from backend
    // Example endpoint: /api/teacher/comments?student_id=${studentId}
    
    // For now, show placeholder
    setTimeout(() => {
        commentsList.innerHTML = '<p class="card__meta">Chưa có nhận xét nào cho học sinh này.</p>';
    }, 500);
}

/**
 * Submit comment form
 */
function submitComment(event) {
    event.preventDefault();
    
    const form = event.target;
    const formData = new FormData(form);
    
    // TODO: Submit via AJAX to /teacher/comments/store
    // Example implementation:
    /*
    fetch('/teacher/comments/store', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Nhận xét đã được gửi thành công!');
            form.reset();
            loadStudentComments(currentStudent.id);
        } else {
            alert('Có lỗi xảy ra: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Không thể gửi nhận xét. Vui lòng thử lại.');
    });
    */
    
    // Temporary placeholder
    alert('Chức năng gửi nhận xét sẽ được tích hợp với backend trong phiên bản tiếp theo.');
    form.reset();
}

/**
 * Initialize event listeners
 */
document.addEventListener('DOMContentLoaded', () => {
    // Close modal on Escape key
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            const modalBackdrop = document.getElementById('studentDetailModal');
            if (modalBackdrop && modalBackdrop.classList.contains('is-visible')) {
                closeStudentDetailModal();
            }
        }
    });
    
    console.log('Teacher class detail module loaded');
});
