<?php
require_once __DIR__ . '/TeacherGradeServiceTest.php';
require_once __DIR__ . '/TeacherAttendanceServiceTest.php';
require_once __DIR__ . '/TeacherDashboardServiceTest.php';

$suites = [
    new TeacherGradeServiceTest(),
    new TeacherAttendanceServiceTest(),
    new TeacherDashboardServiceTest(),
];

$allResults = [];

foreach ($suites as $suite) {
    $results = $suite->run();
    $allResults = array_merge($allResults, $results);
}

$total = count($allResults);
$failed = array_filter($allResults, fn ($result) => empty($result['passed']));

foreach ($allResults as $result) {
    if (!empty($result['passed'])) {
        echo "[PASS] {$result['name']}" . PHP_EOL;
    } else {
        $message = $result['message'] ?? 'No details provided';
        echo "[FAIL] {$result['name']} :: {$message}" . PHP_EOL;
    }
}

echo str_repeat('-', 40) . PHP_EOL;
echo sprintf('Kết quả: %d/%d bài kiểm tra vượt qua.', $total - count($failed), $total) . PHP_EOL;

exit($failed ? 1 : 0);
