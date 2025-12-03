<?php
/** @var array $currentUser */
/** @var array $overallStats */
/** @var array $classes */
/** @var array $subjects */
/** @var array $teachers */
/** @var string $currentTab */
/** @var array $filters */
/** @var array $reportData */
/** @var array $errors */
/** @var string|null $success */

$pageTitle = $pageTitle ?? 'Báo cáo & Thống kê';
$currentUser = $currentUser ?? (Session::get('user') ?? []);
$overallStats = $overallStats ?? [];
$classes = $classes ?? [];
$subjects = $subjects ?? [];
$teachers = $teachers ?? [];
$currentTab = $currentTab ?? 'academic';
$filters = $filters ?? [];
$reportData = $reportData ?? [];
$errors = $errors ?? [];
$success = $success ?? null;
$hasFlash = $success !== null || !empty($errors);

$baseUrl = url_for('admin/reports');
$adminName = $currentUser['full_name'] ?? $currentUser['name'] ?? 'Quản trị viên';
$todayLabel = date('d/m/Y H:i');

$tabConfig = [
    'academic' => [
        'label' => 'HỌC TẬP',
        'description' => 'Điểm số & phân loại',
    ],
    'attendance' => [
        'label' => 'CHUYÊN CẦN',
        'description' => 'Tỷ lệ có mặt',
    ],
    'teaching' => [
        'label' => 'GV',
        'description' => 'Chất lượng giảng dạy',
    ],
];

$activeTab = array_key_exists($currentTab, $tabConfig) ? $currentTab : 'academic';
$activeTabMeta = $tabConfig[$activeTab] ?? reset($tabConfig);

$filters = array_merge([
    'academic_year' => '2023-2024',
    'grade_level' => '10',
    'class_id' => null,
    'subject_id' => null,
    'teacher_id' => null,
    'start_date' => null,
    'end_date' => null,
], $filters);

$academicYearOptions = [
    '2024-2025' => 'Năm học 2024-2025',
    '2023-2024' => 'Năm học 2023-2024',
    '2022-2023' => 'Năm học 2022-2023',
];

$gradeOptions = [
    '10' => 'Khối 10',
    '11' => 'Khối 11',
    '12' => 'Khối 12',
];

$formatNumber = static function ($value, int $decimals = 0): string {
    if ($value === null || $value === '') {
        $value = 0;
    }

    return number_format((float) $value, $decimals, ',', '.');
};

$formatPercent = static function ($value, int $decimals = 1): string {
    if ($value === null || $value === '') {
        $value = 0;
    }

    return number_format((float) $value, $decimals, ',', '.') . '%';
};

$calcPercentValue = static function ($part, $total, int $decimals = 1): float {
    $part = is_numeric($part) ? (float) $part : 0.0;
    $total = is_numeric($total) ? (float) $total : 0.0;

    if ($total <= 0.0) {
        return 0.0;
    }

    return round(($part / $total) * 100, $decimals);
};

$reportSummary = is_array($reportData) ? ($reportData['summary'] ?? []) : [];
$reportRows = [];
if (is_array($reportData)) {
    if (array_key_exists('data', $reportData) && is_array($reportData['data'])) {
        $reportRows = $reportData['data'];
    } elseif (array_key_exists('items', $reportData) && is_array($reportData['items'])) {
        $reportRows = $reportData['items'];
    }
}

$buildReportUrl = static function (array $overrides = []) use ($filters, $baseUrl, $activeTab) {
    $params = array_filter([
        'tab' => $overrides['tab'] ?? $activeTab,
        'class_id' => $overrides['class_id'] ?? $filters['class_id'],
        'subject_id' => $overrides['subject_id'] ?? $filters['subject_id'],
        'teacher_id' => $overrides['teacher_id'] ?? $filters['teacher_id'],
        'start_date' => $overrides['start_date'] ?? $filters['start_date'],
        'end_date' => $overrides['end_date'] ?? $filters['end_date'],
        'academic_year' => $overrides['academic_year'] ?? $filters['academic_year'],
        'grade_level' => $overrides['grade_level'] ?? $filters['grade_level'],
    ], static fn ($value) => $value !== null && $value !== '');

    return $baseUrl . (empty($params) ? '' : '?' . http_build_query($params));
};

$findRowByMetric = static function (array $rows, callable $metric, string $mode = 'max'): ?array {
    $selected = null;
    $selectedValue = null;

    foreach ($rows as $row) {
        $value = $metric($row);
        if ($value === null) {
            continue;
        }

        if ($selected === null) {
            $selected = $row;
            $selectedValue = $value;
            continue;
        }

        if ($mode === 'max' && $value > $selectedValue) {
            $selected = $row;
            $selectedValue = $value;
        }

        if ($mode === 'min' && $value < $selectedValue) {
            $selected = $row;
            $selectedValue = $value;
        }
    }

    return $selected;
};

$getClassLink = static function (?int $classId): string {
    if ($classId === null) {
        return url_for('admin/classes');
    }

    return url_for('admin/classes/show') . '?id=' . urlencode((string) $classId);
};

$kpiCards = [];
if ($activeTab === 'academic') {
    $avgGrade = $reportSummary['average_grade'] ?? $overallStats['overall_average_grade'] ?? 0;
    $goodTotal = ($reportSummary['good_count'] ?? 0) + ($reportSummary['excellent_count'] ?? 0);
    $totalStudents = $reportSummary['total_students'] ?? $overallStats['total_students'] ?? 0;
    $kpiCards = [
        [
            'label' => 'Điểm TB môn',
            'value' => $formatNumber($avgGrade, 1),
            'note' => 'Tính trên các lớp đã lọc',
            'icon' => 'book-open',
        ],
        [
            'label' => 'Tỷ lệ Giỏi',
            'value' => $formatPercent($calcPercentValue($goodTotal, $totalStudents, 1), 1),
            'note' => 'Gồm học sinh giỏi và xuất sắc',
            'icon' => 'award',
        ],
        [
            'label' => 'HS cần kèm',
            'value' => $formatNumber($reportSummary['below_average_count'] ?? 0),
            'note' => 'Dưới chuẩn 6.5 điểm',
            'icon' => 'alert-triangle',
        ],
    ];
} elseif ($activeTab === 'attendance') {
    $avgAttendance = $reportSummary['average_attendance_rate'] ?? $overallStats['overall_attendance_rate'] ?? 0;
    $onTimeRate = $calcPercentValue($reportSummary['present_count'] ?? 0, $reportSummary['total_sessions'] ?? 0, 1);
    $attentionCount = ($reportSummary['absent_count'] ?? 0) + ($reportSummary['late_count'] ?? 0);
    $kpiCards = [
        [
            'label' => 'Tỷ lệ có mặt',
            'value' => $formatPercent($avgAttendance, 1),
            'note' => 'Toàn bộ giai đoạn lọc',
            'icon' => 'activity',
        ],
        [
            'label' => 'Đúng giờ',
            'value' => $formatPercent($onTimeRate, 1),
            'note' => 'So với tổng số phiên học',
            'icon' => 'clock',
        ],
        [
            'label' => 'Cần theo dõi',
            'value' => $formatNumber($attentionCount),
            'note' => 'Vắng + đi trễ',
            'icon' => 'alert-octagon',
        ],
    ];
} else {
    $avgTeacherGrade = $reportSummary['average_grade'] ?? $overallStats['overall_average_grade'] ?? 0;
    $engagementRate = $reportSummary['average_attendance_rate'] ?? $overallStats['overall_attendance_rate'] ?? 0;
    $classesAtRisk = max(0, ($reportSummary['total_classes'] ?? 0) - ($reportSummary['total_teachers'] ?? 0));
    $kpiCards = [
        [
            'label' => 'ĐTB theo lớp',
            'value' => $formatNumber($avgTeacherGrade, 1),
            'note' => 'Điểm trung bình học sinh',
            'icon' => 'layers',
        ],
        [
            'label' => 'Mức độ tham gia',
            'value' => $formatPercent($engagementRate, 1),
            'note' => 'Chuyên cần trung bình',
            'icon' => 'users',
        ],
        [
            'label' => 'Lớp thiếu GV',
            'value' => $formatNumber($classesAtRisk),
            'note' => 'Cần tăng cường hỗ trợ',
            'icon' => 'user-minus',
        ],
    ];
}

$chartTitle = 'Biểu đồ phân phối điểm';
$chartSubtitle = 'Học lực theo nhóm Yếu • TB • Khá • Giỏi';
$chartSeries = [];

if ($activeTab === 'academic') {
    $chartSeries = [
        ['label' => 'Yếu', 'raw' => (float) ($reportSummary['below_average_count'] ?? 0), 'display' => $formatNumber($reportSummary['below_average_count'] ?? 0)],
        ['label' => 'Trung bình', 'raw' => (float) ($reportSummary['average_count'] ?? 0), 'display' => $formatNumber($reportSummary['average_count'] ?? 0)],
        ['label' => 'Khá', 'raw' => (float) ($reportSummary['good_count'] ?? 0), 'display' => $formatNumber($reportSummary['good_count'] ?? 0)],
        ['label' => 'Giỏi', 'raw' => (float) ($reportSummary['excellent_count'] ?? 0), 'display' => $formatNumber($reportSummary['excellent_count'] ?? 0)],
    ];
} elseif ($activeTab === 'attendance') {
    $chartTitle = 'Phân bổ chuyên cần';
    $chartSubtitle = 'Hiện diện - Vắng - Có phép - Đi trễ';
    $chartSeries = [
        ['label' => 'Có mặt', 'raw' => (float) ($reportSummary['present_count'] ?? 0), 'display' => $formatNumber($reportSummary['present_count'] ?? 0)],
        ['label' => 'Vắng', 'raw' => (float) ($reportSummary['absent_count'] ?? 0), 'display' => $formatNumber($reportSummary['absent_count'] ?? 0)],
        ['label' => 'Có phép', 'raw' => (float) ($reportSummary['excused_count'] ?? 0), 'display' => $formatNumber($reportSummary['excused_count'] ?? 0)],
        ['label' => 'Đi trễ', 'raw' => (float) ($reportSummary['late_count'] ?? 0), 'display' => $formatNumber($reportSummary['late_count'] ?? 0)],
    ];
} else {
    $chartTitle = 'Hiệu suất giảng dạy';
    $chartSubtitle = 'Điểm trung bình so với chuyên cần';
    $chartSeries = [
        ['label' => 'ĐTB HS', 'raw' => (float) ($reportSummary['average_grade'] ?? 0), 'display' => $formatNumber($reportSummary['average_grade'] ?? 0, 2)],
        ['label' => 'Chuyên cần', 'raw' => (float) ($reportSummary['average_attendance_rate'] ?? 0), 'display' => $formatPercent($reportSummary['average_attendance_rate'] ?? 0, 1)],
        ['label' => 'Số lớp', 'raw' => (float) ($reportSummary['total_classes'] ?? 0), 'display' => $formatNumber($reportSummary['total_classes'] ?? 0)],
    ];
}

$chartMax = 0.0;
foreach ($chartSeries as $seriesItem) {
    $chartMax = max($chartMax, $seriesItem['raw']);
}

foreach ($chartSeries as $index => $seriesItem) {
    $chartSeries[$index]['percent'] = $chartMax > 0 ? round(($seriesItem['raw'] / $chartMax) * 100, 1) : 0;
}

$topAlerts = [];
if ($activeTab === 'academic') {
    $lowestAvgRow = $findRowByMetric($reportRows, static fn ($row) => isset($row['average_grade']) ? (float) $row['average_grade'] : null, 'min');
    $bestGoodRow = $findRowByMetric(
        $reportRows,
        static function ($row) use ($calcPercentValue) {
            $good = ($row['good_count'] ?? 0) + ($row['excellent_count'] ?? 0);
            $students = $row['total_students'] ?? null;
            if ($students === null || $students <= 0) {
                return null;
            }

            return $calcPercentValue($good, $students, 2);
        },
        'max'
    );

    if ($lowestAvgRow !== null) {
        $topAlerts[] = [
            'title' => ($lowestAvgRow['class_name'] ?? 'Lớp chưa xác định') . ' - Điểm TB thấp nhất',
            'meta' => $formatNumber($lowestAvgRow['average_grade'] ?? 0, 1),
            'description' => 'Ghi nhận trung bình chung thấp nhất',
            'link' => $getClassLink((int) ($lowestAvgRow['class_id'] ?? 0) ?: null),
        ];
    }

    if ($bestGoodRow !== null) {
        $good = ($bestGoodRow['good_count'] ?? 0) + ($bestGoodRow['excellent_count'] ?? 0);
        $students = max(1, (int) ($bestGoodRow['total_students'] ?? 1));
        $rate = $calcPercentValue($good, $students, 1);
        $topAlerts[] = [
            'title' => ($bestGoodRow['class_name'] ?? 'Lớp chưa xác định') . ' - Tỷ lệ giỏi cao nhất',
            'meta' => $formatPercent($rate, 1),
            'description' => 'Tỷ lệ học sinh khá giỏi đạt đỉnh',
            'link' => $getClassLink((int) ($bestGoodRow['class_id'] ?? 0) ?: null),
        ];
    }
} elseif ($activeTab === 'attendance') {
    $lowestAttendance = $findRowByMetric($reportRows, static fn ($row) => isset($row['attendance_rate']) ? (float) $row['attendance_rate'] : null, 'min');
    $bestAttendance = $findRowByMetric($reportRows, static fn ($row) => isset($row['attendance_rate']) ? (float) $row['attendance_rate'] : null, 'max');

    if ($lowestAttendance !== null) {
        $topAlerts[] = [
            'title' => ($lowestAttendance['class_name'] ?? 'Lớp chưa xác định') . ' - Tỷ lệ thấp',
            'meta' => $formatPercent($lowestAttendance['attendance_rate'] ?? 0, 1),
            'description' => 'Cần nhắc nhở phụ huynh',
            'link' => $getClassLink((int) ($lowestAttendance['class_id'] ?? 0) ?: null),
        ];
    }

    if ($bestAttendance !== null) {
        $topAlerts[] = [
            'title' => ($bestAttendance['class_name'] ?? 'Lớp chưa xác định') . ' - Điểm danh tốt',
            'meta' => $formatPercent($bestAttendance['attendance_rate'] ?? 0, 1),
            'description' => 'Mức chuyên cần dẫn đầu khối',
            'link' => $getClassLink((int) ($bestAttendance['class_id'] ?? 0) ?: null),
        ];
    }
} else {
    $lowestTeacher = $findRowByMetric($reportRows, static fn ($row) => isset($row['average_student_grade']) ? (float) $row['average_student_grade'] : null, 'min');
    $bestTeacher = $findRowByMetric($reportRows, static fn ($row) => isset($row['class_attendance_rate']) ? (float) $row['class_attendance_rate'] : null, 'max');

    if ($lowestTeacher !== null) {
        $topAlerts[] = [
            'title' => ($lowestTeacher['teacher_name'] ?? 'Giáo viên chưa xác định') . ' - Điểm HS thấp',
            'meta' => $formatNumber($lowestTeacher['average_student_grade'] ?? 0, 1),
            'description' => 'Cần hỗ trợ thêm tài liệu',
            'link' => url_for('admin/users') . '?role=teacher',
        ];
    }

    if ($bestTeacher !== null) {
        $topAlerts[] = [
            'title' => ($bestTeacher['teacher_name'] ?? 'Giáo viên chưa xác định') . ' - Lớp ổn định',
            'meta' => $formatPercent($bestTeacher['class_attendance_rate'] ?? 0, 1),
            'description' => 'Chuyên cần lớp phụ trách cao',
            'link' => url_for('admin/users') . '?role=teacher',
        ];
    }
}

if (empty($topAlerts)) {
    $topAlerts = [
        [
            'title' => 'Chưa có dữ liệu nổi bật',
            'meta' => '—',
            'description' => 'Thay đổi bộ lọc để xem thêm dữ liệu.',
            'link' => $baseUrl,
        ],
    ];
}

$exportTypeMap = [
    'academic' => 'academic',
    'attendance' => 'attendance',
    'teaching' => 'teaching',
];
$exportType = $exportTypeMap[$activeTab] ?? 'academic';
$exportFilters = array_filter([
    'class_id' => $filters['class_id'],
    'subject_id' => $filters['subject_id'],
    'teacher_id' => $filters['teacher_id'],
    'start_date' => $filters['start_date'],
    'end_date' => $filters['end_date'],
]);
$exportQuery = array_merge(['type' => $exportType], $exportFilters);
$exportUrl = url_for('admin/reports/export') . '?' . http_build_query($exportQuery);
$showExportButton = in_array($activeTab, array_keys($exportTypeMap), true);

$topListTitle = 'Danh sách cần lưu ý';

ob_start();
include __DIR__ . '/partials/hero.php';

if ($hasFlash) {
    echo '<div class="flash-stack">';
    include __DIR__ . '/../../components/flash.php';
    echo '</div>';
}

echo '<section class="reports-board card">';
echo '    <header class="reports-board__header">';
echo '        <div class="reports-board__heading">';
echo '            <span class="reports-board__eyebrow">Đang xem tab</span>';
echo '            <div class="reports-board__title">';
echo '                <h2>' . htmlspecialchars($activeTabMeta['label'] ?? 'HỌC TẬP') . '</h2>';
echo '                <span class="reports-board__subtitle">' . htmlspecialchars($activeTabMeta['description'] ?? '') . '</span>';
echo '            </div>';
echo '        </div>';
echo '        <div class="reports-board__tabs">';
include __DIR__ . '/partials/tab-menu.php';
echo '        </div>';
echo '    </header>';

include __DIR__ . '/partials/filter-bar.php';
include __DIR__ . '/partials/kpi-grid.php';

echo '    <div class="reports-board__split">';
echo '        <div class="reports-board__main">';
include __DIR__ . '/partials/chart-card.php';
echo '        </div>';
echo '        <aside class="reports-board__side">';
include __DIR__ . '/partials/toplist.php';
include __DIR__ . '/partials/footer-actions.php';
echo '        </aside>';
echo '    </div>';
echo '</section>';

include __DIR__ . '/modals/focus-modal.php';

$content = ob_get_clean();
include __DIR__ . '/../../layouts/main.php';


