<?php
/**
 * Confirm Delete Modal Component
 * 
 * Modal xác nhận xóa có thể tái sử dụng
 * 
 * Required params:
 * - $modalId: ID duy nhất cho modal
 * - $title: Tiêu đề modal
 * - $body: Nội dung thông báo
 * - $actionUrl: URL sẽ được redirect khi confirm
 * 
 * Optional params:
 * - $confirmText: Text nút confirm (mặc định: "Xóa")
 * - $cancelText: Text nút cancel (mặc định: "Hủy")
 * - $confirmClass: Class cho nút confirm (mặc định: "btn-danger")
 */

$modalId = $modalId ?? 'confirmDeleteModal';
$title = $title ?? 'Xác nhận xóa';
$body = $body ?? 'Bạn có chắc chắn muốn thực hiện hành động này?';
$actionUrl = $actionUrl ?? '#';
$confirmText = $confirmText ?? 'Xóa';
$cancelText = $cancelText ?? 'Hủy';
$confirmClass = $confirmClass ?? 'btn-danger';
?>

<div class="modal" id="<?= htmlspecialchars($modalId) ?>" role="dialog" aria-labelledby="<?= htmlspecialchars($modalId) ?>Title" aria-hidden="true">
    <div class="modal-overlay" data-modal-close></div>
    <div class="modal-container">
        <div class="modal-header">
            <h3 id="<?= htmlspecialchars($modalId) ?>Title" class="modal-title">
                <?= htmlspecialchars($title) ?>
            </h3>
            <button class="modal-close" data-modal-close aria-label="Đóng">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>
        </div>
        
        <div class="modal-body">
            <div class="confirm-message">
                <svg class="confirm-icon" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="8" x2="12" y2="12"></line>
                    <line x1="12" y1="16" x2="12.01" y2="16"></line>
                </svg>
                <p><?= htmlspecialchars($body) ?></p>
            </div>
        </div>
        
        <div class="modal-footer">
            <button type="button" class="btn btn-ghost" data-modal-close>
                <?= htmlspecialchars($cancelText) ?>
            </button>
            <form method="POST" action="<?= htmlspecialchars($actionUrl) ?>" style="display: inline;">
                <input type="hidden" name="_method" value="DELETE">
                <button type="submit" class="btn <?= htmlspecialchars($confirmClass) ?>">
                    <?= htmlspecialchars($confirmText) ?>
                </button>
            </form>
        </div>
    </div>
</div>
