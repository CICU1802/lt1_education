<?php
/** @var array $column */
/** @var array $errors */
/** @var string|null $success */
/** @var array $currentUser */

$pageTitle = $pageTitle ?? 'Nhập điểm';
$column = $column ?? [];
$rows = $column['rows'] ?? [];
$errors = $errors ?? [];
$success = $success ?? null;
$hasFlash = $success || !empty($errors);

$stats = $column['stats'] ?? [
    'graded_count' => 0,
    'pending_count' => count($rows),
    'total_students' => count($rows),
    'average' => null,
    'highest' => null,
    'lowest' => null,
];
$distribution = $column['distribution'] ?? [];
$deleteForms = [];

$backUrl = url_for('teacher/grades') . '?class_id=' . urlencode((string) ($column['class_id'] ?? 0));

ob_start();
?>
<section class="card">
    <div class="card__header">
        <div>
            <h2 class="card__title">Nhập điểm - <?= htmlspecialchars($column['name'] ?? '') ?></h2>
            <p class="card__meta">
                Môn: <?= htmlspecialchars($column['subject_name'] ?? '') ?> · Lớp
                <?= htmlspecialchars($column['class_name'] ?? '') ?> · Trọng số
                <?= htmlspecialchars(number_format((float) ($column['weight'] ?? 0), 2)) ?>
            </p>
        </div>
        <div class="card__actions">
            <button class="btn btn-secondary" type="button" data-export-grades>Xuất CSV</button>
            <a class="btn btn-ghost" href="<?= htmlspecialchars($backUrl) ?>">← Quay lại</a>
        </div>
    </div>

    <?php if ($hasFlash): ?>
        <div class="flash-stack">
            <?php include __DIR__ . '/../../components/flash.php'; ?>
        </div>
    <?php endif; ?>

    <div class="stat-grid stat-grid--compact">
        <article class="stat-card">
            <span class="stat-card__value"><?= htmlspecialchars((string) ($stats['graded_count'] ?? 0)) ?> /
                <?= htmlspecialchars((string) ($stats['total_students'] ?? count($rows))) ?></span>
            <h3 class="stat-card__title">Đã chấm</h3>
            <p class="stat-card__description">Còn <?= htmlspecialchars((string) ($stats['pending_count'] ?? 0)) ?> học
                sinh</p>
        </article>
        <article class="stat-card">
            <span class="stat-card__value">
                <?= $stats['average'] !== null ? htmlspecialchars(number_format((float) $stats['average'], 2)) : '—' ?>
            </span>
            <h3 class="stat-card__title">Điểm trung bình</h3>
            <p class="stat-card__description">Cập nhật theo lần lưu gần nhất</p>
        </article>
        <article class="stat-card">
            <span class="stat-card__value">
                <?= $stats['highest'] !== null ? htmlspecialchars(number_format((float) $stats['highest'], 2)) : '—' ?>
            </span>
            <h3 class="stat-card__title">Điểm cao nhất</h3>
            <p class="stat-card__description">Tham chiếu toàn bộ lớp</p>
        </article>
        <article class="stat-card">
            <span class="stat-card__value">
                <?= $stats['lowest'] !== null ? htmlspecialchars(number_format((float) $stats['lowest'], 2)) : '—' ?>
            </span>
            <h3 class="stat-card__title">Điểm thấp nhất</h3>
            <p class="stat-card__description">Hỗ trợ rà soát học sinh yếu</p>
        </article>
    </div>

    <?php if (!empty($distribution)): ?>
        <section class="grade-distribution">
            <h3 class="grade-distribution__title">Phân bố điểm</h3>
            <div class="grade-distribution__grid">
                <?php foreach ($distribution as $band): ?>
                    <div class="grade-distribution__item">
                        <div class="grade-distribution__label"><?= htmlspecialchars($band['label']) ?></div>
                        <div class="grade-distribution__bar">
                            <span class="grade-distribution__fill"
                                style="--fill: <?= htmlspecialchars((string) $band['percentage']) ?>%;"></span>
                        </div>
                        <div class="grade-distribution__meta"><?= htmlspecialchars((string) $band['count']) ?> HS ·
                            <?= htmlspecialchars((string) $band['percentage']) ?>%</div>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="grade-distribution__chart">
                <canvas id="grade-distribution-chart" height="180" aria-label="Biểu đồ phân bố điểm" role="img"></canvas>
            </div>
        </section>
    <?php endif; ?>

    <!-- Spreadsheet-style grade table with inline editing -->
    <div class="grade-table-container">
        <div class="grade-toolbar">
            <div class="grade-toolbar-left">
                <div class="grade-stats-bar">
                    <div class="grade-stat">
                        <span class="grade-stat-label">Đã chấm:</span>
                        <span
                            class="grade-stat-value"><?= htmlspecialchars((string) ($stats['graded_count'] ?? 0)) ?>/<?= htmlspecialchars((string) ($stats['total_students'] ?? count($rows))) ?></span>
                    </div>
                    <div class="grade-stat">
                        <span class="grade-stat-label">Trung bình:</span>
                        <span
                            class="grade-stat-value"><?= $stats['average'] !== null ? htmlspecialchars(number_format((float) $stats['average'], 2)) : '—' ?></span>
                    </div>
                </div>
            </div>
            <div class="grade-toolbar-right">
                <button class="btn btn-secondary" type="button" onclick="showHelp()">
                    <span>💡</span> Hướng dẫn
                </button>
                <button class="btn btn-secondary" type="button" data-export-grades>
                    <span>📊</span> Xuất CSV
                </button>
            </div>
        </div>

        <table data-grade-table class="data-table">
            <thead>
                <tr>
                    <th scope="col">Học sinh</th>
                    <th scope="col">Email</th>
                    <th scope="col">Điểm</th>
                    <th scope="col">Ngày chấm</th>
                    <th scope="col" class="text-right">Trạng thái</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $index => $row): ?>
                    <tr>
                        <td>
                            <strong><?= htmlspecialchars($row['student_name']) ?></strong>
                        </td>
                        <td>
                            <span style="color: #6b7280; font-size: 13px;"><?= htmlspecialchars($row['email']) ?></span>
                        </td>
                        <td data-grade-cell data-student-id="<?= htmlspecialchars((string) $row['student_id']) ?>"
                            data-column-id="<?= htmlspecialchars((string) ($column['id'] ?? 0)) ?>"
                            data-grade-id="<?= htmlspecialchars((string) ($row['grade_id'] ?? '')) ?>"
                            data-grade-date="<?= htmlspecialchars($row['grade_date']) ?>">
                            <?= htmlspecialchars($row['score'] !== null ? (string) $row['score'] : '') ?>
                        </td>
                        <td>
                            <span style="color: #6b7280; font-size: 13px;">
                                <?= $row['grade_date'] ? htmlspecialchars($row['grade_date']) : '—' ?>
                            </span>
                        </td>
                        <td class="table-actions">
                            <?php if (!empty($row['grade_id'])): ?>
                                <?php $deleteForms[] = ['grade_id' => $row['grade_id'], 'student_name' => $row['student_name'], 'column_id' => $column['id'] ?? 0]; ?>
                                <button class="btn btn-danger btn-sm" type="button"
                                    data-delete-grade="<?= htmlspecialchars((string) $row['grade_id']) ?>"
                                    data-student-name="<?= htmlspecialchars($row['student_name']) ?>">
                                    Xóa
                                </button>
                            <?php else: ?>
                                <span class="badge badge--muted">Chưa có</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <p style="margin-top: 16px; color: #6b7280; font-size: 14px; text-align: center;">
        <strong>💡 Mẹo:</strong> Click vào ô điểm để chỉnh sửa. Dùng <kbd>↑</kbd> <kbd>↓</kbd> <kbd>←</kbd> <kbd>→</kbd>
        để di chuyển.
        <kbd>Enter</kbd> hoặc <kbd>Tab</kbd> chuyển ô. <kbd>Ctrl+Z</kbd> hoàn tác. Điểm được tự động lưu!
    </p>
</section>

<?php if (!empty($deleteForms)): ?>
    <?php foreach ($deleteForms as $deleteForm): ?>
        <form id="delete-grade-<?= htmlspecialchars((string) $deleteForm['grade_id']) ?>" class="sr-only" method="post"
            action="<?= htmlspecialchars(url_for('teacher/grades/delete-grade')) ?>">
            <input type="hidden" name="grade_id" value="<?= htmlspecialchars((string) $deleteForm['grade_id']) ?>">
            <input type="hidden" name="column_id" value="<?= htmlspecialchars((string) $deleteForm['column_id']) ?>">
        </form>
    <?php endforeach; ?>
<?php endif; ?>

<script>
    window.GRADE_ANALYTICS = <?= json_encode([
        'columnName' => $column['name'] ?? '',
        'className' => $column['class_name'] ?? '',
        'subjectName' => $column['subject_name'] ?? '',
        'columnId' => $column['id'] ?? 0,
        'apiEndpoint' => url_for('teacher/grades/save-grade'),
        'distribution' => $distribution,
        'rows' => array_map(function (array $row) {
                return [
                    'student_id' => $row['student_id'],
                    'student_name' => $row['student_name'],
                    'email' => $row['email'],
                    'score' => $row['score'],
                    'grade_id' => $row['grade_id'] ?? null,
                    'grade_date' => $row['grade_date'],
                ];
            }, $rows),
    ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
</script>

<?php
$content = ob_get_clean();
$pageScripts = $pageScripts ?? [];
$pageStyles = $pageStyles ?? [];

// Add Phase 3 components
$pageStyles[] = asset_url('css/components/grade-table-editor.css');
$pageStyles[] = asset_url('css/components/ajax-components.css');

$pageScripts[] = 'https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js';
$pageScripts[] = asset_url('js/toast.js');
$pageScripts[] = asset_url('js/ajax-handler.js');

$pageScripts[] = asset_url('js/teacher-grade-edit.js');

include __DIR__ . '/../../layouts/main.php';
?>