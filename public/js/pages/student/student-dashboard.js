document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('gradeTrendChart');
    if (!ctx) return;

    // Lấy dữ liệu từ biến global window.chartData (được truyền từ PHP)
    const chartData = window.chartData || { labels: [], scores: [] };

    // Lấy màu từ biến CSS để đồng bộ với theme
    const primaryColor = getComputedStyle(document.documentElement).getPropertyValue('--primary-color').trim();

    new Chart(ctx, {
        type: 'line',
        data: {
            labels: chartData.labels,
            datasets: [{
                label: 'Điểm trung bình',
                data: chartData.scores,
                borderColor: primaryColor,
                tension: 0.4,
                fill: true,
                backgroundColor: 'rgba(74, 76, 230, 0.1)', // Màu này có thể cần điều chỉnh cho dark mode
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: { 
                y: { 
                    beginAtZero: true, 
                    max: 10 
                } 
            },
            plugins: {
                legend: {
                    display: false
                }
            }
        }
    });
});
