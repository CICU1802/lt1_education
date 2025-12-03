<?php
/** @var array $documents */
/** @var array $pagination */
/** @var array $filters */
/** @var array $subjects */
/** @var array $errors */
/** @var string|null $success */
/** @var array $currentUser */

$pageTitle = $pageTitle ?? 'Tài liệu học tập';
$documents = $documents ?? [];
$pagination = $pagination ?? [];
$filters = $filters ?? [];
$subjects = $subjects ?? [];
$errors = $errors ?? [];
$success = $success ?? null;
$hasFlash = $success || !empty($errors);
$publicRoot = dirname(__DIR__, 4) . '/public/';

$showUrl = function (int $documentId): string {
    return url_for('student/documents/' . $documentId);
};
$downloadUrl = function (int $documentId): string {
    return url_for('student/documents/' . $documentId . '/download');
};

// Helper function to get file icon
$getFileIcon = function (string $fileType): string {
    $icons = [
        'pdf' => '📄', 'doc' => '📝', 'docx' => '📝',
        'xls' => '📊', 'xlsx' => '📊', 'ppt' => '📊', 'pptx' => '📊',
        'txt' => '📋', 'zip' => '📦', 'rar' => '📦',
        'mp4' => '🎥', 'avi' => '🎥', 'mov' => '🎥',
        'jpg' => '🖼️', 'jpeg' => '🖼️', 'png' => '🖼️', 'gif' => '🖼️'
    ];
    return $icons[$fileType] ?? '📎';
};

// Helper function to format file size
$formatFileSize = function (string $filePath) use ($publicRoot): string {
    $fullPath = $publicRoot . ltrim($filePath, '/');
    if (!file_exists($fullPath)) {
        return '—';
    }
    $bytes = filesize($fullPath);
    $units = ['B', 'KB', 'MB', 'GB'];
    $power = $bytes > 0 ? floor(log($bytes, 1024)) : 0;
    return number_format($bytes / pow(1024, $power), 2) . ' ' . $units[$power];
};

// Helper function to format date
$formatDate = function (?string $date): string {
    if (!$date) return '—';
    $timestamp = strtotime($date);
    $diff = time() - $timestamp;
    
    if ($diff < 3600) {
        $minutes = floor($diff / 60);
        return $minutes . ' phút trước';
    } elseif ($diff < 86400) {
        $hours = floor($diff / 3600);
        return $hours . ' giờ trước';
    } elseif ($diff < 604800) {
        $days = floor($diff / 86400);
        return $days . ' ngày trước';
    } else {
        return date('d/m/Y H:i', $timestamp);
    }
};

ob_start();
?>
<section class="card">
    <div class="card__header">
        <div>
            <h2 class="card__title">📚 Tài liệu học tập</h2>
            <p class="card__meta">Tài liệu và bài giảng từ giáo viên của các lớp bạn đang học.</p>
        </div>
    </div>

    <?php if ($hasFlash): ?>
        <div class="flash-stack">
            <?php include __DIR__ . '/../../components/flash.php'; ?>
        </div>
    <?php endif; ?>

    <!-- Filter Form -->
    <div class="card__body">
        <form method="GET" action="<?= htmlspecialchars(url_for('student/documents')) ?>" class="filter-form">
            <div class="filter-form__group">
                <label for="subject_id">Môn học:</label>
                <select name="subject_id" id="subject_id" class="form-control">
                    <option value="">Tất cả môn</option>
                    <?php foreach ($subjects as $subject): ?>
                        <option value="<?= htmlspecialchars((string)$subject['subject_id']) ?>" 
                                <?= isset($filters['subject_id']) && $filters['subject_id'] == $subject['subject_id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($subject['subject_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="filter-form__group">
                <label for="search">Tìm kiếm:</label>
                <input type="text" name="search" id="search" class="form-control" 
                       placeholder="Nhập tiêu đề tài liệu..." 
                       value="<?= htmlspecialchars($filters['search'] ?? '') ?>">
            </div>

            <div class="filter-form__actions">
                <button type="submit" class="btn btn-primary">🔍 Lọc</button>
                <a href="<?= htmlspecialchars(url_for('student/documents')) ?>" class="btn btn-ghost">Xóa lọc</a>
            </div>
        </form>
    </div>

    <!-- Documents Grid -->
    <?php if (!empty($documents)): ?>
        <div class="documents-grid">
            <?php foreach ($documents as $doc): ?>
                <div class="document-card">
                    <div class="document-card-header">
                        <div class="document-card-icon">
                            <?= $getFileIcon($doc['file_type']) ?>
                        </div>
                        <span class="document-card-badge"><?= strtoupper(htmlspecialchars($doc['file_type'])) ?></span>
                    </div>

                    <div class="document-card-body">
                        <h3 class="document-card-title"><?= htmlspecialchars($doc['title']) ?></h3>
                        
                        <div class="document-card-meta">
                            <div class="meta-item">
                                <span class="meta-icon">📚</span>
                                <span class="meta-text"><?= htmlspecialchars($doc['class_name'] ?? '—') ?></span>
                            </div>
                            <div class="meta-item">
                                <span class="meta-icon">📖</span>
                                <span class="meta-text"><?= htmlspecialchars($doc['subject_name'] ?? '—') ?></span>
                            </div>
                            <div class="meta-item">
                                <span class="meta-icon">👨‍🏫</span>
                                <span class="meta-text"><?= htmlspecialchars($doc['uploader_name'] ?? 'Không rõ') ?></span>
                            </div>
                            <div class="meta-item">
                                <span class="meta-icon">📦</span>
                                <span class="meta-text"><?= $formatFileSize($doc['file_path']) ?></span>
                            </div>
                            <div class="meta-item">
                                <span class="meta-icon">📅</span>
                                <span class="meta-text"><?= $formatDate($doc['uploaded_at']) ?></span>
                            </div>
                        </div>
                    </div>

                    <div class="document-card-footer">
                        <a href="<?= htmlspecialchars($downloadUrl((int)$doc['document_id'])) ?>" 
                           class="btn btn-primary btn-block">
                            ⬇️ Tải xuống
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Pagination -->
        <?php if ($pagination['total_pages'] > 1): ?>
            <div class="pagination">
                <?php
                $currentPage = $pagination['current_page'];
                $totalPages = $pagination['total_pages'];
                $buildPageUrl = function(int $page) use ($filters): string {
                    $params = array_merge($filters, ['page' => $page]);
                    return url_for('student/documents') . '?' . http_build_query($params);
                };
                ?>

                <?php if ($currentPage > 1): ?>
                    <a href="<?= htmlspecialchars($buildPageUrl($currentPage - 1)) ?>" class="btn btn-sm btn-ghost">« Trước</a>
                <?php endif; ?>

                <?php for ($i = max(1, $currentPage - 2); $i <= min($totalPages, $currentPage + 2); $i++): ?>
                    <?php if ($i == $currentPage): ?>
                        <span class="btn btn-sm btn-primary"><?= $i ?></span>
                    <?php else: ?>
                        <a href="<?= htmlspecialchars($buildPageUrl($i)) ?>" class="btn btn-sm btn-ghost"><?= $i ?></a>
                    <?php endif; ?>
                <?php endfor; ?>

                <?php if ($currentPage < $totalPages): ?>
                    <a href="<?= htmlspecialchars($buildPageUrl($currentPage + 1)) ?>" class="btn btn-sm btn-ghost">Sau »</a>
                <?php endif; ?>

                <span class="pagination-info">
                    Trang <?= $currentPage ?>/<?= $totalPages ?> • Tổng <?= $pagination['total'] ?> tài liệu
                </span>
            </div>
        <?php endif; ?>

    <?php else: ?>
        <div class="empty-state">
            <h3>📭 Chưa có tài liệu nào</h3>
            <p>Tài liệu từ giáo viên sẽ hiển thị tại đây khi được tải lên.</p>
        </div>
    <?php endif; ?>
</section>

<style>
.filter-form {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 1rem;
    margin-bottom: 2rem;
}

.filter-form__group {
    display: flex;
    flex-direction: column;
}

.filter-form__group label {
    font-weight: 600;
    margin-bottom: 0.5rem;
    font-size: 0.9rem;
}

.filter-form__actions {
    display: flex;
    align-items: flex-end;
    gap: 0.5rem;
}

.documents-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 1.5rem;
    padding: 1.5rem;
}

.document-card {
    background: var(--card-bg, white);
    border: 1px solid var(--border-color, #e0e0e0);
    border-radius: 12px;
    overflow: hidden;
    transition: all 0.3s;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
}

.document-card:hover {
    transform: translateY(-8px);
    box-shadow: 0 12px 24px rgba(0, 0, 0, 0.15);
}

.document-card-header {
    position: relative;
    padding: 2rem;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    text-align: center;
}

.document-card-icon {
    font-size: 4rem;
    line-height: 1;
    animation: float 3s ease-in-out infinite;
}

.document-card-badge {
    position: absolute;
    top: 0.75rem;
    right: 0.75rem;
    background-color: rgba(255, 255, 255, 0.3);
    color: white;
    padding: 0.35rem 0.75rem;
    border-radius: 6px;
    font-size: 0.75rem;
    font-weight: 600;
    backdrop-filter: blur(10px);
}

.document-card-body {
    padding: 1.5rem;
}

.document-card-title {
    font-size: 1.1rem;
    font-weight: 600;
    margin-bottom: 1rem;
    color: var(--text-primary, #222);
    line-height: 1.4;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.document-card-meta {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
}

.meta-item {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-size: 0.875rem;
    color: var(--text-muted, #666);
}

.meta-icon {
    font-size: 1rem;
    line-height: 1;
}

.meta-text {
    flex: 1;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.document-card-footer {
    padding: 0 1.5rem 1.5rem;
}

.btn-block {
    width: 100%;
    display: block;
    text-align: center;
}

@keyframes float {
    0%, 100% { transform: translateY(0); }
    50% { transform: translateY(-10px); }
}

.pagination {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    margin-top: 2rem;
    padding: 1.5rem;
    border-top: 1px solid var(--border-color, #e0e0e0);
}

.pagination-info {
    margin-left: auto;
    font-size: 0.875rem;
    color: var(--text-muted, #666);
}

.btn-sm {
    padding: 0.4rem 0.8rem;
    font-size: 0.875rem;
}

@media (max-width: 768px) {
    .documents-grid {
        grid-template-columns: 1fr;
    }

    .filter-form {
        grid-template-columns: 1fr;
    }
}
</style>

<?php
$content = ob_get_clean();
include __DIR__ . '/../../layouts/main.php';
?>
