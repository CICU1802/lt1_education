const initGradeDeletion = () => {
    const buttons = document.querySelectorAll('[data-delete-grade]');
    buttons.forEach((button) => {
        button.addEventListener('click', () => {
            const gradeId = button.getAttribute('data-delete-grade');
            if (!gradeId) {
                return;
            }

            const studentName = button.getAttribute('data-student-name') || '';
            const message = studentName
                ? `Bạn có chắc muốn xóa điểm của ${studentName}?`
                : 'Bạn có chắc muốn xóa điểm này?';

            if (!window.confirm(message)) {
                return;
            }

            const form = document.getElementById(`delete-grade-${gradeId}`);
            if (form) {
                form.submit();
            }
        });
    });
};

const buildCsvForGrades = (rows) => {
    const header = ['Học sinh', 'Email', 'Điểm', 'Ngày chấm'];
    const safeRows = rows && rows.length ? rows : [];
    const lines = [header.join(',')];

    const formatField = (value) => {
        if (value === null || typeof value === 'undefined') {
            return '';
        }
        const stringValue = String(value).trim();
        if (stringValue.includes(',') || stringValue.includes('"') || stringValue.includes('\n')) {
            return `"${stringValue.replace(/"/g, '""')}"`;
        }
        return stringValue;
    };

    safeRows.forEach((row) => {
        const line = [row.student_name, row.email, row.score, row.grade_date]
            .map(formatField)
            .join(',');
        lines.push(line);
    });

    return lines.join('\r\n');
};

const triggerCsvDownload = (content, filename) => {
    const blob = new Blob([content], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.setAttribute('href', url);
    link.setAttribute('download', filename);
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    URL.revokeObjectURL(url);
};

const getFallbackRowsFromTable = () => {
    const tableRows = document.querySelectorAll('.data-table tbody tr');
    return Array.from(tableRows).map((row) => {
        const cells = row.querySelectorAll('td');
        const name = cells[0]?.querySelector('.table-user__name')?.textContent?.trim() || '';
        const email = cells[0]?.querySelector('.table-user__meta')?.textContent?.trim() || '';
        const scoreInput = row.querySelector('input[type="number"]');
        const dateInput = row.querySelector('input[type="date"]');
        return {
            student_name: name,
            email,
            score: scoreInput ? scoreInput.value : '',
            grade_date: dateInput ? dateInput.value : '',
        };
    });
};

const initCsvExport = (analytics) => {
    const exportButton = document.querySelector('[data-export-grades]');
    if (!exportButton) {
        return;
    }

    exportButton.addEventListener('click', () => {
        const rowsFromAnalytics = Array.isArray(analytics?.rows) ? analytics.rows : [];
        const rows = rowsFromAnalytics.length ? rowsFromAnalytics : getFallbackRowsFromTable();
        if (!rows.length) {
            window.alert('Không có dữ liệu để xuất.');
            return;
        }

        const filenameParts = [
            'bang-diem',
            analytics?.className ? analytics.className.replace(/\s+/g, '-').toLowerCase() : null,
            analytics?.columnName ? analytics.columnName.replace(/\s+/g, '-').toLowerCase() : null,
        ].filter(Boolean);

        const csv = buildCsvForGrades(rows);
        const filename = `${filenameParts.join('-') || 'bang-diem'}.csv`;
        triggerCsvDownload(csv, filename);
    });
};

const initGradeChart = (analytics) => {
    if (!window.Chart) {
        return;
    }
    const canvas = document.getElementById('grade-distribution-chart');
    if (!canvas || !Array.isArray(analytics?.distribution) || !analytics.distribution.length) {
        return;
    }

    const labels = analytics.distribution.map((band) => band.label);
    const counts = analytics.distribution.map((band) => Number(band.count || 0));
    const percentages = analytics.distribution.map((band) => Number(band.percentage || 0));

    const dataLabel = analytics.subjectName
        ? `Phân bố điểm môn ${analytics.subjectName}`
        : 'Phân bố điểm';

    new window.Chart(canvas.getContext('2d'), {
        type: 'bar',
        data: {
            labels,
            datasets: [
                {
                    label: dataLabel,
                    data: counts,
                    backgroundColor: '#4f46e5',
                    borderRadius: 6,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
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
                        label: (context) => {
                            const count = context.parsed.y;
                            const pct = percentages[context.dataIndex] ?? 0;
                            return `${count} học sinh · ${pct}%`;
                        },
                    },
                },
            },
        },
    });
};

document.addEventListener('DOMContentLoaded', () => {
    initGradeDeletion();
    const analytics = window.GRADE_ANALYTICS || {};
    initGradeChart(analytics);
    initCsvExport(analytics);
});