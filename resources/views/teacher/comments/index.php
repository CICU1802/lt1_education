<?php
/** @var array $currentUser */
/** @var array $comments */
/** @var array $pagination */
/** @var array $filters */
/** @var array $classes */
/** @var array $subjects */
/** @var array $commentTypes */
/** @var string|null $success */
/** @var array $errors */

$pageTitle = $pageTitle ?? 'Quản lý Nhận xét';

ob_start();
?>
<section class="card">
    <div class="card__header">
        <h2 class="card__title">Quản lý Nhận xét</h2>
        <div class="card__actions">
            <a href="<?= url_for('teacher/comments/create') ?>" class="btn btn-primary">
                <?= get_icon('plus') ?> Tạo Nhận xét Mới
            </a>
        </div>
    </div>

    <?php if ($success): ?>
        <div class="alert alert-success">
            <?= get_icon('check-circle') ?> <span><?= htmlspecialchars($success) ?></span>
        </div>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <?= get_icon('alert-circle') ?>
            <ul><?php foreach ($errors as $error): ?>
                    <li><?= htmlspecialchars($error) ?></li><?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="card__body">
        <form method="GET" action="<?= url_for('teacher/comments') ?>" class="filter-form">
            <div class="filter-form__group">
                <label for="class_id">Lớp học:</label>
                <select name="class_id" id="class_id" class="form-control">
                    <option value="">Tất cả lớp</option>
                    <?php foreach ($classes as $class): ?>
                        <option value="<?= $class['class_id'] ?>" <?= isset($filters['class_id']) && $filters['class_id'] == $class['class_id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($class['class_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-form__group">
                <label for="subject_id">Môn học:</label>
                <select name="subject_id" id="subject_id" class="form-control">
                    <option value="">Tất cả môn</option>
                    <?php foreach ($subjects as $subject): ?>
                        <option value="<?= $subject['subject_id'] ?>" <?= isset($filters['subject_id']) && $filters['subject_id'] == $subject['subject_id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($subject['subject_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-form__group">
                <label for="comment_type">Loại nhận xét:</label>
                <select name="comment_type" id="comment_type" class="form-control">
                    <option value="">Tất cả loại</option>
                    <?php foreach ($commentTypes as $key => $label): ?>
                        <option value="<?= $key ?>" <?= isset($filters['comment_type']) && $filters['comment_type'] == $key ? 'selected' : '' ?>>
                            <?= htmlspecialchars($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-form__group">
                <label for="start_date">Từ ngày:</label>
                <input type="date" name="start_date" id="start_date" class="form-control"
                    value="<?= htmlspecialchars($filters['start_date'] ?? '') ?>">
            </div>
            <div class="filter-form__group">
                <label for="end_date">Đến ngày:</label>
                <input type="date" name="end_date" id="end_date" class="form-control"
                    value="<?= htmlspecialchars($filters['end_date'] ?? '') ?>">
            </div>
            <div class="filter-form__actions">
                <button type="submit" class="btn btn-primary"><?= get_icon('search') ?> Lọc</button>
                <a href="<?= url_for('teacher/comments') ?>" class="btn btn-ghost"><?= get_icon('x') ?> Xóa lọc</a>
            </div>
        </form>

        <?php if (!empty($comments)): ?>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Học sinh</th>
                            <th>Lớp học</th>
                            <th>Môn học</th>
                            <th>Loại</th>
                            <th style="max-width: 300px;">Nội dung</th>
                            <th>Ngày</th>
                            <th style="width: 120px;">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($comments as $comment): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($comment['student_name']) ?></strong></td>
                                <td><?= htmlspecialchars($comment['class_name']) ?></td>
                                <td><?= htmlspecialchars($comment['subject_name'] ?? '—') ?></td>
                                <td><span
                                        class="badge badge-<?= $comment['comment_type'] ?>"><?= htmlspecialchars($commentTypes[$comment['comment_type']] ?? $comment['comment_type']) ?></span>
                                </td>
                                <td style="max-width: 300px; overflow: hidden; text-overflow: ellipsis;">
                                    <?= htmlspecialchars(mb_substr($comment['comment_text'], 0, 80)) ?>
                                    <?php if (mb_strlen($comment['comment_text']) > 80): ?>...<?php endif; ?>
                                </td>
                                <td><small><?= date('d/m/Y', strtotime($comment['comment_date'])) ?></small></td>
                                <td>
                                    <div class="btn-group">
                                        <a href="<?= url_for('teacher/comments/' . $comment['comment_id'] . '/edit') ?>"
                                            class="btn btn-sm btn-ghost" title="Chỉnh sửa">
                                            <?= get_icon('edit') ?>
                                        </a>
                                        <button type="button" class="btn btn-sm btn-ghost btn--danger"
                                            onclick="deleteComment(<?= $comment['comment_id'] ?>, '<?= htmlspecialchars(addslashes($comment['student_name'])) ?>')"
                                            title="Xóa">
                                            <?= get_icon('trash-2') ?>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($pagination['totalPages'] > 1): ?>
                <div class="pagination">
                    <?php $queryParams = $_GET;
                    unset($queryParams['page']); ?>
                    <?php if ($pagination['currentPage'] > 1): ?>
                        <a href="?<?= http_build_query(array_merge($queryParams, ['page' => $pagination['currentPage'] - 1])) ?>"
                            class="btn btn-sm btn-ghost">« Trước</a>
                    <?php endif; ?>

                    <?php for ($i = max(1, $pagination['currentPage'] - 2); $i <= min($pagination['totalPages'], $pagination['currentPage'] + 2); $i++): ?>
                        <?php if ($i == $pagination['currentPage']): ?>
                            <span class="btn btn-sm btn-primary"><?= $i ?></span>
                        <?php else: ?>
                            <a href="?<?= http_build_query(array_merge($queryParams, ['page' => $i])) ?>"
                                class="btn btn-sm btn-ghost"><?= $i ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>

                    <?php if ($pagination['hasMore']): ?>
                        <a href="?<?= http_build_query(array_merge($queryParams, ['page' => $pagination['currentPage'] + 1])) ?>"
                            class="btn btn-sm btn-ghost">Sau »</a>
                    <?php endif; ?>

                    <span class="pagination-info">
                        Trang <?= $pagination['currentPage'] ?>/<?= $pagination['totalPages'] ?> • Tổng
                        <?= $pagination['total'] ?> nhận xét
                    </span>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="empty-state">
                <h3><?= get_icon('inbox') ?> Chưa có nhận xét</h3>
                <p>Hãy tạo nhận xét đầu tiên cho học sinh của bạn!</p>
                <a href="<?= url_for('teacher/comments/create') ?>" class="btn btn-primary"><?= get_icon('plus') ?> Tạo Nhận
                    xét</a>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- Delete Form (Hidden) -->
<form id="deleteForm" method="POST" action="<?= url_for('teacher/comments/delete') ?>" style="display: none;">
    <input type="hidden" name="comment_id" id="deleteCommentId">
</form>

<script>
    function deleteComment(commentId, studentName) {
        if (confirm('Bạn có chắc chắn muốn xóa nhận xét của "' + studentName + '"?\n\nThao tác này không thể hoàn tác.')) {
                        document.getElementById('deleteCommentId').value = commentId;
            document.getElementById('deleteForm').submit();
        }
    }
</script>

<style>
    .filter-form {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
        gap: 1rem;
        margin-bottom: 1.5rem;
    }

    .filter-form__group {
        display: flex;
        flex-direction: column;
    }

    .filter-form__group label {
        font-weight: 600;
        margin-bottom: 0.5rem;
        font-size: 0.9rem;
        color: var(--color-text-secondary);
    }

    .filter-form__actions {
        display: flex;
        align-items: flex-end;
        gap: 0.5rem;
    }

    .table-responsive {
        overflow-x: auto;
        margin-top: 1rem;
    }

    .table {
        width: 100%;
        border-collapse: collapse;
    }

    .table th,
    .table td {
        padding: 0.75rem;
        text-align: left;
        border-bottom: 1px solid var(--color-border);
    }

    .table th {
        font-weight: 600;
        background-color: var(--color-bg-secondary);
        font-size: 0.9rem;
    }

    .table tbody tr:hover {
        background-color: var(--color-bg-hover);
    }

    .btn-group {
        display: flex;
        gap: 0.25rem;
    }

    .badge {
        display: inline-block;
        padding: 0.25rem 0.75rem;
        border-radius: 12px;
        font-size: 0.875rem;
        font-weight: 500;
    }

    .badge-general {
        background: #e3f2fd;
        color: #1976d2;
    }

    .badge-academic {
        background: #f3e5f5;
        color: #7b1fa2;
    }

    .badge-behavior {
        background: #e8f5e9;
        color: #388e3c;
    }

    .badge-attendance {
        background: #fff3e0;
        color: #f57c00;
    }

    /* Dark mode support for badges */
    @media (prefers-color-scheme: dark) {
        .badge-general {
            background: rgba(25, 118, 210, 0.2);
            color: #90caf9;
        }

        .badge-academic {
            background: rgba(123, 31, 162, 0.2);
            color: #ce93d8;
        }

        .badge-behavior {
            background: rgba(56, 142, 60, 0.2);
            color: #a5d6a7;
        }

        .badge-attendance {
            background: rgba(245, 124, 0, 0.2);
            color: #ffb74d;
        }
    }

    .pagination {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
        margin-top: 1.5rem;
        flex-wrap: wrap;
    }

    .pagination-info {
        font-size: 0.9rem;
        color: var(--color-text-secondary);
        margin-left: 1rem;
    }

    .empty-state {
        text-align: center;
        padding: 3rem 1rem;
    }

    .empty-state h3 {
        margin-bottom: 0.5rem;
        color: var(--color-text);
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
    }

    .empty-state p {
        color: var(--color-text-secondary);
        margin-bottom: 1.5rem;
    }

    @media (max-width: 768px) {
        .filter-form {
            grid-template-columns: 1fr;
        }

        .table {
            font-size: 0.875rem;
        }

        .table th,
        .table td {
            padding: 0.5rem;
        }
    }
</style>

<?php
$content = ob_get_clean();
include __DIR__ . '/../../layouts/main.php';
?>