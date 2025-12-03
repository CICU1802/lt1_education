<?php
/**
 * Loading Overlay Component
 * 
 * Hiển thị loading spinner khi đang xử lý AJAX
 * 
 * Optional params:
 * - $loadingId: ID của loading overlay (mặc định: 'loadingOverlay')
 * - $message: Thông báo hiển thị (mặc định: 'Đang xử lý...')
 */

$loadingId = $loadingId ?? 'loadingOverlay';
$message = $message ?? 'Đang xử lý...';
?>

<div class="loading-overlay" id="<?= htmlspecialchars($loadingId) ?>">
    <div class="loading-content">
        <div class="loading-spinner">
            <svg class="spinner" viewBox="0 0 50 50">
                <circle class="path" cx="25" cy="25" r="20" fill="none" stroke-width="5"></circle>
            </svg>
        </div>
        <p class="loading-message"><?= htmlspecialchars($message) ?></p>
    </div>
</div>

<style>
.loading-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.7);
    backdrop-filter: blur(4px);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 9999;
    opacity: 0;
    pointer-events: none;
    transition: opacity 0.3s ease;
}

.loading-overlay.active {
    opacity: 1;
    pointer-events: all;
}

.loading-content {
    text-align: center;
}

.loading-spinner {
    width: 60px;
    height: 60px;
    margin: 0 auto 20px;
}

.spinner {
    animation: rotate 2s linear infinite;
    width: 100%;
    height: 100%;
}

.spinner .path {
    stroke: #38bdf8;
    stroke-linecap: round;
    animation: dash 1.5s ease-in-out infinite;
}

@keyframes rotate {
    100% {
        transform: rotate(360deg);
    }
}

@keyframes dash {
    0% {
        stroke-dasharray: 1, 150;
        stroke-dashoffset: 0;
    }
    50% {
        stroke-dasharray: 90, 150;
        stroke-dashoffset: -35;
    }
    100% {
        stroke-dasharray: 90, 150;
        stroke-dashoffset: -124;
    }
}

.loading-message {
    color: white;
    font-size: 1.125rem;
    font-weight: 500;
    margin: 0;
}
</style>
