<?php
/** @var array $currentUser */
/** @var array $comment */
/** @var array $commentTypes */

$pageTitle = $pageTitle ?? 'Chi tiết Nhận xét';

ob_start();
?>
<section class="card">
    <div class="card__header">
        <h2 class="card__title"><?= get_icon('message-square') ?> Chi tiết Nhận xét</h2>
        <div class="card__actions">
            <a href="<?= url_for('student/comments') ?>" class="btn btn-ghost"><?= get_icon('arrow-left') ?> Quay lại</a>
        </div>
    </div>

    <div class="card__body">
        <div class="comment-detail">
            <div class="detail-row">
                <div class="detail-item">
                    <label class="detail-label"><?= get_icon('user') ?> Giáo viên:</label>
                    <div class="detail-value"><strong><?= htmlspecialchars($comment['teacher_name']) ?></strong></div>
                </div>

                <div class="detail-item">
                    <label class="detail-label"><?= get_icon('calendar') ?> Ngày nhận xét:</label>
                    <div class="detail-value"><?= date('d/m/Y', strtotime($comment['comment_date'])) ?></div>
                </div>
            </div>

            <div class="detail-row">
                <div class="detail-item">
                    <label class="detail-label"><?= get_icon('home') ?> Lớp học:</label>
                    <div class="detail-value"><?= htmlspecialchars($comment['class_name']) ?></div>
                </div>

                <div class="detail-item">
                    <label class="detail-label"><?= get_icon('book') ?> Môn học:</label>
                    <div class="detail-value">
                        <?= $comment['subject_name'] ? htmlspecialchars($comment['subject_name']) : '<em>Nhận xét chung</em>' ?>
                    </div>
                </div>
            </div>

            <div class="detail-full">
                <label class="detail-label"><?= get_icon('tag') ?> Loại nhận xét:</label>
                <div class="detail-value">
                    <span class="badge badge-<?= $comment['comment_type'] ?>">
                        <?= htmlspecialchars($commentTypes[$comment['comment_type']] ?? $comment['comment_type']) ?>
                    </span>
                </div>
            </div>

            <div class="detail-full">
                <label class="detail-label"><?= get_icon('file-text') ?> Nội dung nhận xét:</label>
                <div class="detail-value comment-content">
                    <?= nl2br(htmlspecialchars($comment['comment_text'])) ?>
                </div>
            </div>

            <div class="detail-footer">
                <small class="text-muted">
                    <?= get_icon('clock') ?> Tạo lúc: <?= date('d/m/Y H:i', strtotime($comment['created_at'])) ?>
                    <?php if ($comment['updated_at']): ?>
                        • Cập nhật: <?= date('d/m/Y H:i', strtotime($comment['updated_at'])) ?>
                    <?php endif; ?>
                </small>
            </div>
        </div>
    </div>
</section>

<style>
.comment-detail {
    max-width: 900px;
    margin: 0 auto;
}

.detail-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 2rem;
    margin-bottom: 1.5rem;
}

.detail-item,
.detail-full {
    padding-bottom: 1rem;
    border-bottom: 1px solid var(--color-border, #e0e0e0);
}

.detail-full {
    margin-bottom: 1.5rem;
}

.detail-label {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-weight: 600;
    color: var(--color-text-secondary, #666);
    margin-bottom: 0.75rem;
    font-size: 0.9rem;
}

.detail-value {
    font-size: 1rem;
    color: var(--color-text, #333);
    line-height: 1.6;
}

.comment-content {
    background: var(--color-bg-secondary, #f5f5f5);
    padding: 1.25rem;
    border-radius: 8px;
    border-left: 4px solid var(--color-primary, #4CAF50);
    line-height: 1.8;
    white-space: pre-wrap;
    word-wrap: break-word;
}

.detail-footer {
    padding-top: 1.5rem;
    border-top: 2px solid var(--color-border, #e0e0e0);
}

.text-muted {
    color: var(--color-text-secondary, #666);
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-size: 0.875rem;
}

.badge {
    display: inline-block;
    padding: 0.375rem 1rem;
    border-radius: 16px;
    font-size: 0.9375rem;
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

@media (max-width: 768px) {
    .detail-row {
        grid-template-columns: 1fr;
        gap: 1rem;
    }
    
    .comment-content {
        padding: 1rem;
        font-size: 0.9375rem;
    }
}
</style>

<?php
$content = ob_get_clean();
include __DIR__ . '/../../layouts/main.php';
?>
