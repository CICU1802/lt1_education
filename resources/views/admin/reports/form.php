<?php
/** @var array $currentUser */
/** @var array $errors */
/** @var array $old */

$pageTitle = $pageTitle ?? 'Thiết lập báo cáo';
$currentUser = $currentUser ?? (Session::get('user') ?? []);
$errors = $errors ?? [];
$old = $old ?? [];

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

$action = url_for('admin/reports');

ob_start();
?>
<section class="card">
    <div class="card__header">
        <div>
            <h2 class="card__title">Cấu hình mặc định cho báo cáo</h2>
            <p class="card__meta">Xác định bộ lọc và ngưỡng cảnh báo mặc định áp dụng cho trang Báo cáo & Thống kê.</p>
        </div>
        <a class="btn btn-ghost" href="<?= htmlspecialchars(url_for('admin/reports')) ?>">← Quay lại báo cáo</a>
    </div>

    <div class="flash-stack">
        <?php include __DIR__ . '/../../components/flash.php'; ?>
    </div>

    <form class="admin-form" action="<?= htmlspecialchars($action) ?>" method="post" novalidate>
        <div class="form-row form-row--two-cols">
            <div class="form-control">
                <label for="default_academic_year">Năm học mặc định</label>
                <select id="default_academic_year" name="default_academic_year" class="form-control">
                    <?php foreach ($academicYearOptions as $value => $label):
                        $selected = ($old['default_academic_year'] ?? '2023-2024') === $value;
                    ?>
                        <option value="<?= htmlspecialchars($value) ?>"<?= $selected ? ' selected' : '' ?>>
                            <?= htmlspecialchars($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-control">
                <label for="default_grade_level">Khối ưu tiên</label>
                <select id="default_grade_level" name="default_grade_level" class="form-control">
                    <?php foreach ($gradeOptions as $value => $label):
                        $selected = ($old['default_grade_level'] ?? '10') === $value;
                    ?>
                        <option value="<?= htmlspecialchars($value) ?>"<?= $selected ? ' selected' : '' ?>>
                            <?= htmlspecialchars($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="form-control">
            <label for="alert_threshold">Ngưỡng cảnh báo học lực</label>
            <input
                type="number"
                id="alert_threshold"
                name="alert_threshold"
                step="0.1"
                min="0"
                max="10"
                value="<?= htmlspecialchars((string) ($old['alert_threshold'] ?? '6.5')) ?>"
            >
            <p class="form-helper">Các lớp có điểm trung bình thấp hơn ngưỡng này sẽ xuất hiện trong danh sách cần lưu ý.</p>
        </div>

        <div class="form-control">
            <label class="checkbox">
                <input type="checkbox" name="show_teacher_compare" value="1" <?= !empty($old['show_teacher_compare']) ? 'checked' : '' ?>>
                <span>Hiển thị so sánh giáo viên trong tab Học tập</span>
            </label>
            <p class="form-helper">Nếu bật, báo cáo sẽ bổ sung thêm cột so sánh GV phụ trách.</p>
        </div>

        <div class="form-actions">
            <button class="btn btn-primary" type="submit">Lưu cấu hình</button>
            <a class="btn btn-ghost" href="<?= htmlspecialchars(url_for('admin/reports')) ?>">Hủy</a>
        </div>
    </form>
</section>

<?php
$content = ob_get_clean();
include __DIR__ . '/../../layouts/main.php';
?>
