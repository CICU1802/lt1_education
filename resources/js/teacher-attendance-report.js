(function () {
    const bootstrap = window.ATTENDANCE_REPORT_BOOTSTRAP || {};
    const timeline = Array.isArray(bootstrap.timeline) ? bootstrap.timeline : [];
    if (!window.Chart || !timeline.length) {
        return;
    }

    const canvas = document.getElementById('attendance-trend-chart');
    if (!canvas) {
        return;
    }

    const labels = timeline.map((item) => item.date);
    const presentSeries = timeline.map((item) => Number(item.present || 0));
    const absentSeries = timeline.map((item) => Number(item.absent || 0));
    const lateSeries = timeline.map((item) => Number(item.late || 0));

    new window.Chart(canvas.getContext('2d'), {
        type: 'line',
        data: {
            labels,
            datasets: [
                {
                    label: 'Có mặt',
                    data: presentSeries,
                    borderColor: '#22c55e',
                    backgroundColor: 'rgba(34, 197, 94, 0.15)',
                    tension: 0.3,
                    fill: true,
                },
                {
                    label: 'Vắng',
                    data: absentSeries,
                    borderColor: '#ef4444',
                    backgroundColor: 'rgba(239, 68, 68, 0.15)',
                    tension: 0.3,
                    fill: true,
                },
                {
                    label: 'Đi trễ',
                    data: lateSeries,
                    borderColor: '#f97316',
                    backgroundColor: 'rgba(249, 115, 22, 0.15)',
                    tension: 0.3,
                    fill: true,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: {
                mode: 'index',
                intersect: false,
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        precision: 0,
                    },
                },
            },
            plugins: {
                tooltip: {
                    callbacks: {
                        title: (items) => {
                            if (!items || !items.length) {
                                return '';
                            }
                            return items[0].label;
                        },
                    },
                },
                legend: {
                    position: 'bottom',
                },
            },
        },
    });
})();
