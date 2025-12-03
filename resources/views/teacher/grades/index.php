<?php
/** @var array $columns */
/** @var array $subjectOptions */
/** @var int $classId */
/** @var array $errors */
/** @var string|null $success */
/** @var array $currentUser */
/** @var array|null $classContext */
/** @var array $oldInput */

$pageTitle = $pageTitle ?? 'Quản lý điểm số';
$columns = $columns ?? [];
$subjectOptions = $subjectOptions ?? [];
$classId = $classId ?? 0;
$errors = $errors ?? [];
$success = $success ?? null;
$oldInput = $oldInput ?? [];
$hasFlash = $success || !empty($errors);
$classContext = $classContext ?? null;

// Modal state
$modalErrors = !empty($oldInput) && !empty($errors) ? $errors : [];
$modalOld = !empty($oldInput) ? $oldInput : [];

$columnEditUrl = function (int $columnId): string {
    return url_for('teacher/grades/edit') . '?column_id=' . urlencode((string)$columnId);
};

$gradeModalContext = [
    'shouldOpen' => !empty($errors),
    'old' => $oldInput,
    'errors' => $errors,
];

ob_start();
?>
<section class="card">
    <div class="card__header">
        <div>
            <h2 class="card__title">Cột điểm của lớp</h2>
            <p class="card__meta">Tạo mới, chỉnh sửa trọng số và quản lý điểm số nhanh chóng.</p>
            <?php if (!empty($classContext)): ?>
                <p class="card__meta">Lớp <?= htmlspecialchars($classContext['name']) ?> · Khối <?= htmlspecialchars($classContext['grade_level'] ?? '') ?> · <?= htmlspecialchars((string)($classContext['student_count'] ?? 0)) ?> học sinh</p>
            <?php endif; ?>
        </div>
        <div class="card__actions">
            <button class="btn btn-primary" type="button" data-modal-target="grade-column-modal">+ Thêm cột điểm</button>
        </div>
    </div>

    <?php if ($hasFlash): ?>
        <div class="flash-stack">
            <?php include __DIR__ . '/../../components/flash.php'; ?>
        </div>
    <?php endif; ?>

    <?php if (empty($subjectOptions)): ?>
        <div class="alert alert--info" role="alert">
            <p class="alert__message">Bạn chưa được phân công môn học cho lớp này, nên chỉ có thể xem các cột điểm đã có.</p>
        </div>
    <?php endif; ?>

    <?php if (!empty($columns)): ?>
        <div class="data-table-wrapper">
            <table class="data-table">
                <thead>
                    <tr>
                        <th scope="col">Tên cột</th>
                        <th scope="col">Môn học</th>
                        <th scope="col">Trọng số</th>
                        <th scope="col">Điểm TB</th>
                        <th scope="col">Đã chấm</th>
                        <th scope="col">Tiến độ</th>
                        <th scope="col" class="text-right">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($columns as $column): ?>
                        <tr>
                            <td><?= htmlspecialchars($column['name']) ?></td>
                            <td><?= htmlspecialchars($column['subject_name']) ?></td>
                            <td><?= htmlspecialchars(number_format($column['weight'], 2)) ?></td>
                            <td>
                                <?php if ($column['average_score'] !== null): ?>
                                    <strong><?= htmlspecialchars(number_format($column['average_score'], 2)) ?></strong>
                                <?php else: ?>
                                    <span class="badge badge--muted">Chưa có</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?= htmlspecialchars((string)$column['graded_count']) ?> / <?= htmlspecialchars((string)$column['student_count']) ?>
                            </td>
                            <td>
                                <div class="grade-progress">
                                    <div class="grade-progress__bar">
                                        <span class="grade-progress__fill" style="--progress: <?= htmlspecialchars((string)$column['progress_percent']) ?>%;"></span>
                                    </div>
                                    <span class="grade-progress__meta">Hoàn thành <?= htmlspecialchars((string)$column['progress_percent']) ?>% · Còn <?= htmlspecialchars((string)$column['pending_count']) ?> HS</span>
                                </div>
                            </td>
                            <td class="table-actions">
                                <a class="btn btn-secondary btn-sm" href="<?= htmlspecialchars($columnEditUrl((int)$column['id'])) ?>">Nhập điểm</a>
                                <button class="btn btn-ghost btn-sm" type="button" data-modal-target="grade-column-modal" data-column='<?= htmlspecialchars(json_encode($column, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP)) ?>'>Chỉnh sửa</button>
                                <form class="inline-form" method="post" action="<?= htmlspecialchars(url_for('teacher/grades/delete-column')) ?>" onsubmit="return confirm('Bạn có chắc muốn xóa cột điểm này? Điểm của học sinh cũng sẽ bị xóa.');">
                                    <input type="hidden" name="column_id" value="<?= htmlspecialchars((string)$column['id']) ?>">
                                    <input type="hidden" name="class_id" value="<?= htmlspecialchars((string)$classId) ?>">
                                    <button class="btn btn-danger btn-sm" type="submit">Xóa</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <h3>Chưa có cột điểm nào</h3>
            <p>Hãy thêm cột điểm đầu tiên để bắt đầu nhập điểm.</p>
            <button class="btn btn-primary" type="button" data-modal-target="grade-column-modal">+ Thêm cột điểm</button>
        </div>
    <?php endif; ?>
</section>

<?php include __DIR__ . '/partials/grade-column-modal.php'; ?>

<script>
    window.GRADE_COLUMN_MODAL_CONTEXT = <?= json_encode($gradeModalContext, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
</script>

<?php
$content = ob_get_clean();
$pageScripts = $pageScripts ?? [];
$pageScripts[] = asset_url('js/teacher-grades.js');
include __DIR__ . '/../../layouts/main.php';
?>
