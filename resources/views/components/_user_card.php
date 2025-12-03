<?php
/**
 * User Card Component
 * 
 * Card hiển thị thông tin người dùng có thể tái sử dụng
 * 
 * Required params:
 * - $user: Array chứa thông tin user (user_id, full_name, email, role, etc.)
 * 
 * Optional params:
 * - $showActions: Hiển thị nút hành động (mặc định: true)
 * - $cardClass: Class thêm cho card (mặc định: '')
 */

$user = $user ?? [];
$showActions = $showActions ?? true;
$cardClass = $cardClass ?? '';

if (empty($user)) {
    return;
}

// Role badge colors
$roleColors = [
    'admin' => 'primary',
    'teacher' => 'success',
    'student' => 'info'
];

$roleLabels = [
    'admin' => 'Quản trị viên',
    'teacher' => 'Giáo viên',
    'student' => 'Học sinh'
];

$roleBadge = $roleColors[$user['role']] ?? 'secondary';
$roleLabel = $roleLabels[$user['role']] ?? $user['role'];
?>

<div class="user-card <?= htmlspecialchars($cardClass) ?>" data-user-id="<?= htmlspecialchars($user['user_id']) ?>">
    <div class="user-card__avatar">
        <?php if (!empty($user['avatar'])): ?>
            <img src="<?= htmlspecialchars(asset_url($user['avatar'])) ?>" alt="<?= htmlspecialchars($user['full_name']) ?>">
        <?php else: ?>
            <div class="user-card__avatar-placeholder">
                <?= strtoupper(substr($user['full_name'], 0, 1)) ?>
            </div>
        <?php endif; ?>
    </div>
    
    <div class="user-card__body">
        <div class="user-card__header">
            <h4 class="user-card__name"><?= htmlspecialchars($user['full_name']) ?></h4>
            <span class="badge badge-<?= htmlspecialchars($roleBadge) ?>">
                <?= htmlspecialchars($roleLabel) ?>
            </span>
        </div>
        
        <div class="user-card__info">
            <div class="user-card__info-item">
                <svg class="icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                    <circle cx="12" cy="7" r="4"></circle>
                </svg>
                <span><?= htmlspecialchars($user['username']) ?></span>
            </div>
            
            <div class="user-card__info-item">
                <svg class="icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                    <polyline points="22,6 12,13 2,6"></polyline>
                </svg>
                <span><?= htmlspecialchars($user['email']) ?></span>
            </div>
            
            <?php if (!empty($user['phone'])): ?>
            <div class="user-card__info-item">
                <svg class="icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path>
                </svg>
                <span><?= htmlspecialchars($user['phone']) ?></span>
            </div>
            <?php endif; ?>
        </div>
        
        <?php if ($showActions): ?>
        <div class="user-card__actions">
            <button class="btn btn-sm btn-primary" data-action="view" data-user-id="<?= htmlspecialchars($user['user_id']) ?>">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                    <circle cx="12" cy="12" r="3"></circle>
                </svg>
                Xem
            </button>
            <button class="btn btn-sm btn-secondary" data-action="edit" data-user-id="<?= htmlspecialchars($user['user_id']) ?>">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                    <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                </svg>
                Sửa
            </button>
            <button class="btn btn-sm btn-danger" data-action="delete" data-user-id="<?= htmlspecialchars($user['user_id']) ?>">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <polyline points="3 6 5 6 21 6"></polyline>
                    <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                </svg>
                Xóa
            </button>
        </div>
        <?php endif; ?>
    </div>
</div>
