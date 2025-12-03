<?php
/** @var array $currentUser */
/** @var array $comments */
/** @var array $pagination */
/** @var array $filters */
/** @var array $commentTypes */

$pageTitle = $pageTitle ?? 'Nhận xét từ Giáo viên';

ob_start();
?>
<section class="card">
    <div class="card__header">
        <h2 class="card__title"><?= get_icon('message-square') ?> Nhận xét của Giáo viên</h2>
    </div>

    <div class="card__body">
        <!-- Filter Form -->
        <form method="GET" action="<?= url_for('student/comments') ?>" class="filter-form">
            <div class="filter-form__group">
                <label for="comment_type">Loại nhận xét:</label>
                <select name="comment_type" id="comment_type" class="form-control">
                    <option value="">Tất cả loại</option>
                    <?php foreach ($commentTypes as $key => $label): ?>
                        <option value="<?= $key ?>" <?= ($filters['comment_type'] ?? '') == $key ? 'selected' : '' ?>>
                            <?= htmlspecialchars($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="filter-form__group">
                <label for="start_date">Từ ngày:</label>
                <input type="date" name="start_date" id="start_date" class="form-control" value="<?= htmlspecialchars($filters['start_date'] ?? '') ?>">
            </div>

            <div class="filter-form__group">
                <label for="end_date">Đến ngày:</label>
                <input type="date" name="end_date" id="end_date" class="form-control" value="<?= htmlspecialchars($filters['end_date'] ?? '') ?>">
            </div>

            <div class="filter-form__actions">
                <button type="submit" class="btn btn-primary"><?= get_icon('search') ?> Lọc</button>
                <a href="<?= url_for('student/comments') ?>" class="btn btn-ghost"><?= get_icon('x') ?> Xóa lọc</a>
            </div>
        </form>
    </div>

    <?php if (!empty($comments)): ?>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Giáo viên</th>
                        <th>Lớp học</th>
                        <th>Môn học</th>
                        <th>Loại</th>
                        <th style="max-width: 300px;">Nội dung</th>
                        <th>Ngày</th>
                        <th style="width: 80px;">Chi tiết</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($comments as $comment): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($comment['teacher_name']) ?></strong></td>
                            <td><?= htmlspecialchars($comment['class_name']) ?></td>
                            <td><?= $comment['subject_name'] ? htmlspecialchars($comment['subject_name']) : '—' ?></td>
                            <td>
                                <span class="badge badge-<?= $comment['comment_type'] ?>">
                                    <?= htmlspecialchars($commentTypes[$comment['comment_type']] ?? $comment['comment_type']) ?>
                                </span>
                            </td>
                            <td style="max-width: 300px; overflow: hidden; text-overflow: ellipsis;">
                                <?= htmlspecialchars(mb_substr($comment['comment_text'], 0, 80)) . (mb_strlen($comment['comment_text']) > 80 ? '...' : '') ?>
                            </td>
                            <td><small><?= date('d/m/Y', strtotime($comment['comment_date'])) ?></small></td>
                            <td>
                                <a href="<?= url_for('student/comments/' . $comment['comment_id']) ?>" class="btn btn-sm btn-ghost" title="Xem chi tiết">
                                    <?= get_icon('eye') ?>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if (($pagination['total_pages'] ?? 0) > 1): ?>
            <div class="pagination">
                <?php $queryParams = $_GET; unset($queryParams['page']); ?>
                <?php if (($pagination['current_page'] ?? 1) > 1): ?>
                    <a href="?<?= http_build_query(array_merge($queryParams, ['page' => $pagination['current_page'] - 1])) ?>" class="btn btn-sm btn-ghost">« Trước</a>
                <?php endif; ?>
                
                <?php for ($i = max(1, ($pagination['current_page'] ?? 1) - 2); $i <= min(($pagination['total_pages'] ?? 1), ($pagination['current_page'] ?? 1) + 2); $i++): ?>
                    <?php if ($i == ($pagination['current_page'] ?? 1)): ?>
                        <span class="btn btn-sm btn-primary"><?= $i ?></span>
                    <?php else: ?>
                        <a href="?<?= http_build_query(array_merge($queryParams, ['page' => $i])) ?>" class="btn btn-sm btn-ghost"><?= $i ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
                
                <?php if (($pagination['current_page'] ?? 1) < ($pagination['total_pages'] ?? 1)): ?>
                    <a href="?<?= http_build_query(array_merge($queryParams, ['page' => $pagination['current_page'] + 1])) ?>" class="btn btn-sm btn-ghost">Sau »</a>
                <?php endif; ?>
                
                <span class="pagination-info">
                    Trang <?= ($pagination['current_page'] ?? 1) ?>/<?= ($pagination['total_pages'] ?? 1) ?> • Tổng <?= ($pagination['total'] ?? 0) ?> nhận xét
                </span>
            </div>
        <?php endif; ?>
    <?php else: ?>
        <div class="empty-state">
            <h3><?= get_icon('inbox') ?> Chưa có nhận xét</h3>
            <p>Bạn chưa nhận được nhận xét nào từ giáo viên.</p>
        </div>
    <?php endif; ?>
</section>

<style>
.filter-form {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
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
    color: var(--color-text-secondary, #666);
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
    border-bottom: 1px solid var(--color-border, #e0e0e0);
}

.table th {
    font-weight: 600;
    background-color: var(--color-bg-secondary, #f5f5f5);
    font-size: 0.9rem;
}

.table tbody tr:hover {
    background-color: var(--color-bg-hover, #f9f9f9);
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
    color: var(--color-text-secondary, #666);
    margin-left: 1rem;
}

.empty-state {
    text-align: center;
    padding: 3rem 1rem;
}

.empty-state h3 {
    margin-bottom: 0.5rem;
    color: var(--color-text, #333);
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
}

.empty-state p {
    color: var(--color-text-secondary, #666);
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