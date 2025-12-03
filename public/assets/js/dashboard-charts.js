/**
 * Dashboard - Interactive Widgets with Chart.js
 * Phase 2: Dashboard Enhancement
 */

// Initialize Chart.js defaults
if (typeof Chart !== 'undefined') {
    Chart.defaults.font.family = "'Be Vietnam Pro', sans-serif";
    Chart.defaults.color = 'rgb(156, 163, 175)';
    Chart.defaults.plugins.legend.display = false;
}

/**
 * Create a gradient for charts
 */
function createGradient(ctx, color1, color2) {
    const gradient = ctx.createLinearGradient(0, 0, 0, 400);
    gradient.addColorStop(0, color1);
    gradient.addColorStop(1, color2);
    return gradient;
}

/**
 * Line Chart - User Growth / Grade Progress
 */
function initLineChart(canvasId, data, label) {
    const canvas = document.getElementById(canvasId);
    if (!canvas) return;
    
    const ctx = canvas.getContext('2d');
    const gradient = createGradient(ctx, 'rgba(102, 126, 234, 0.2)', 'rgba(102, 126, 234, 0)');
    
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: data.labels || [],
            datasets: [{
                label: label,
                data: data.values || [],
                borderColor: '#667eea',
                backgroundColor: gradient,
                borderWidth: 3,
                tension: 0.4,
                fill: true,
                pointRadius: 4,
                pointHoverRadius: 6,
                pointBackgroundColor: '#667eea',
                pointBorderColor: '#fff',
                pointBorderWidth: 2
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                tooltip: {
                    backgroundColor: 'rgba(0, 0, 0, 0.8)',
                    padding: 12,
                    borderRadius: 8,
                    titleFont: {
                        size: 14,
                        weight: 'bold'
                    },
                    bodyFont: {
                        size: 13
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: {
                        color: 'rgba(0, 0, 0, 0.05)',
                        drawBorder: false
                    },
                    ticks: {
                        padding: 10
                    }
                },
                x: {
                    grid: {
                        display: false,
                        drawBorder: false
                    },
                    ticks: {
                        padding: 10
                    }
                }
            },
            interaction: {
                intersect: false,
                mode: 'index'
            }
        }
    });
}

/**
 * Doughnut Chart - Grade Distribution
 */
function initDoughnutChart(canvasId, data) {
    const canvas = document.getElementById(canvasId);
    if (!canvas) return;
    
    const ctx = canvas.getContext('2d');
    
    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: data.labels || ['Giỏi', 'Khá', 'Trung bình', 'Yếu'],
            datasets: [{
                data: data.values || [0, 0, 0, 0],
                backgroundColor: [
                    '#10b981',
                    '#667eea',
                    '#fbbf24',
                    '#ef4444'
                ],
                borderWidth: 0,
                hoverOffset: 10
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '70%',
            plugins: {
                legend: {
                    display: true,
                    position: 'bottom',
                    labels: {
                        padding: 15,
                        usePointStyle: true,
                        font: {
                            size: 12,
                            weight: '600'
                        }
                    }
                },
                tooltip: {
                    backgroundColor: 'rgba(0, 0, 0, 0.8)',
                    padding: 12,
                    borderRadius: 8,
                    callbacks: {
                        label: function(context) {
                            const label = context.label || '';
                            const value = context.parsed || 0;
                            const total = context.dataset.data.reduce((a, b) => a + b, 0);
                            const percentage = ((value / total) * 100).toFixed(1);
                            return `${label}: ${value} học sinh (${percentage}%)`;
                        }
                    }
                }
            }
        }
    });
}

/**
 * Bar Chart - Subject Performance
 */
function initBarChart(canvasId, data) {
    const canvas = document.getElementById(canvasId);
    if (!canvas) return;
    
    const ctx = canvas.getContext('2d');
    
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: data.labels || [],
            datasets: [{
                label: 'Điểm trung bình',
                data: data.values || [],
                backgroundColor: [
                    'rgba(102, 126, 234, 0.8)',
                    'rgba(118, 75, 162, 0.8)',
                    'rgba(240, 147, 251, 0.8)',
                    'rgba(79, 172, 254, 0.8)',
                    'rgba(0, 242, 254, 0.8)'
                ],
                borderRadius: 8,
                borderSkipped: false
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                tooltip: {
                    backgroundColor: 'rgba(0, 0, 0, 0.8)',
                    padding: 12,
                    borderRadius: 8
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    max: 10,
                    grid: {
                        color: 'rgba(0, 0, 0, 0.05)',
                        drawBorder: false
                    },
                    ticks: {
                        padding: 10,
                        stepSize: 2
                    }
                },
                x: {
                    grid: {
                        display: false,
                        drawBorder: false
                    },
                    ticks: {
                        padding: 10
                    }
                }
            }
        }
    });
}

/**
 * Circular Progress Animation
 */
function animateProgress(elementId, targetPercent) {
    const element = document.getElementById(elementId);
    if (!element) return;
    
    const circle = element.querySelector('.progress-circle__fill');
    const text = element.querySelector('.progress-circle__text');
    if (!circle || !text) return;
    
    const radius = circle.r.baseVal.value;
    const circumference = radius * 2 * Math.PI;
    
    circle.style.strokeDasharray = `${circumference} ${circumference}`;
    circle.style.strokeDashoffset = circumference;
    
    let currentPercent = 0;
    const duration = 1500;
    const increment = targetPercent / (duration / 16);
    
    function updateProgress() {
        currentPercent += increment;
        if (currentPercent >= targetPercent) {
            currentPercent = targetPercent;
        }
        
        const offset = circumference - (currentPercent / 100) * circumference;
        circle.style.strokeDashoffset = offset;
        text.textContent = `${Math.round(currentPercent)}%`;
        
        if (currentPercent < targetPercent) {
            requestAnimationFrame(updateProgress);
        }
    }
    
    requestAnimationFrame(updateProgress);
}

/**
 * Load dashboard data via AJAX
 */
async function loadDashboardData(endpoint) {
    try {
        const response = await fetch(endpoint);
        if (!response.ok) throw new Error('Network response was not ok');
        return await response.json();
    } catch (error) {
        console.error('Error loading dashboard data:', error);
        return null;
    }
}

/**
 * Update widget with loading state
 */
function setWidgetLoading(widgetElement, isLoading) {
    if (isLoading) {
        widgetElement.classList.add('dashboard-widget--loading');
    } else {
        widgetElement.classList.remove('dashboard-widget--loading');
    }
}

/**
 * Initialize Dashboard
 */
document.addEventListener('DOMContentLoaded', async function() {
    // Check if we're on a dashboard page
    if (!document.querySelector('.dashboard-grid')) return;
    
    const role = document.body.dataset.userRole || 'student';
    
    // Initialize charts based on available canvases
    
    // Admin Dashboard
    if (document.getElementById('userGrowthChart')) {
        const data = await loadDashboardData('/api/dashboard/user-growth');
        if (data) {
            initLineChart('userGrowthChart', data, 'Người dùng mới');
        }
    }
    
    // Teacher Dashboard
    if (document.getElementById('classGradeChart')) {
        const data = await loadDashboardData('/api/dashboard/class-grades');
        if (data) {
            initDoughnutChart('classGradeChart', data);
        }
    }
    
    if (document.getElementById('subjectPerformanceChart')) {
        const data = await loadDashboardData('/api/dashboard/subject-performance');
        if (data) {
            initBarChart('subjectPerformanceChart', data);
        }
    }
    
    // Student Dashboard
    if (document.getElementById('studentProgressChart')) {
        const data = await loadDashboardData('/api/dashboard/student-progress');
        if (data) {
            initLineChart('studentProgressChart', data, 'Điểm số');
        }
    }
    
    // Animate progress circles
    document.querySelectorAll('.progress-circle').forEach(element => {
        const percent = parseInt(element.dataset.percent || 0);
        animateProgress(element.id, percent);
    });
    
    // Animate stat numbers
    document.querySelectorAll('.stat-widget__value').forEach(element => {
        const target = parseInt(element.textContent.replace(/,/g, ''));
        if (isNaN(target)) return;
        
        let current = 0;
        const increment = target / 50;
        const timer = setInterval(() => {
            current += increment;
            if (current >= target) {
                current = target;
                clearInterval(timer);
            }
            element.textContent = Math.round(current).toLocaleString('vi-VN');
        }, 30);
    });
    
    // Save widget layout to localStorage
    function saveLayout() {
        const layout = [];
        document.querySelectorAll('.dashboard-widget').forEach(widget => {
            layout.push({
                id: widget.id,
                order: Array.from(widget.parentElement.children).indexOf(widget)
            });
        });
        localStorage.setItem(`dashboard_layout_${role}`, JSON.stringify(layout));
    }
    
    // Initialize GridStack (if available)
    if (typeof GridStack !== 'undefined') {
        const grid = GridStack.init({
            cellHeight: 80,
            margin: 12,
            float: true,
            handle: '.dashboard-widget__handle',
            animate: true
        });
        
        grid.on('change', saveLayout);
    }
    
    // Real-time updates (if WebSocket available)
    if (typeof io !== 'undefined') {
        const socket = io();
        socket.on('dashboard:update', (data) => {
            // Update specific widget based on data.widgetId
            console.log('Dashboard update received:', data);
        });
    }
});

/**
 * Export functions for use in specific dashboard pages
 */
window.DashboardCharts = {
    initLineChart,
    initDoughnutChart,
    initBarChart,
    animateProgress,
    loadDashboardData,
    setWidgetLoading
};
