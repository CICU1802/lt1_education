<?php
/** @var array $document */
/** @var array $errors */
/** @var string|null $success */
/** @var array $currentUser */

$pageTitle = $pageTitle ?? $document['title'] ?? 'Chi tiết Tài liệu';
$document = $document ?? [];
$errors = $errors ?? [];
$success = $success ?? null;
$hasFlash = $success || !empty($errors);
$publicRoot = dirname(__DIR__, 4) . '/public/';

$indexUrl = url_for('teacher/documents');
$editUrl = url_for('teacher/documents/' . $document['document_id'] . '/edit');
$downloadUrl = url_for('teacher/documents/' . $document['document_id'] . '/download');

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

ob_start();
?>
<section class="card">
    <div class="card__header">
        <div>
            <h2 class="card__title"><?= htmlspecialchars($document['title']) ?></h2>
            <p class="card__meta">
                Lớp: <strong><?= htmlspecialchars($document['class_name'] ?? '—') ?></strong> • 
                Môn: <strong><?= htmlspecialchars($document['subject_name'] ?? '—') ?></strong>
            </p>
        </div>
        <div class="card__actions">
            <a class="btn btn-ghost" href="<?= htmlspecialchars($indexUrl) ?>">
                ← Quay lại
            </a>
        </div>
    </div>

    <?php if ($hasFlash): ?>
        <div class="flash-stack">
            <?php include __DIR__ . '/../../components/flash.php'; ?>
        </div>
    <?php endif; ?>

    <div class="card__body">
        <!-- Document Preview Card -->
        <div class="document-preview-card">
            <div class="document-preview-icon">
                <?= $getFileIcon($document['file_type']) ?>
            </div>
            <div class="document-preview-details">
                <h3 class="document-preview-name"><?= htmlspecialchars(basename($document['file_path'])) ?></h3>
                <div class="document-preview-meta">
                    <span class="badge badge-primary"><?= strtoupper(htmlspecialchars($document['file_type'])) ?></span>
                    <span class="document-preview-size"><?= $formatFileSize($document['file_path']) ?></span>
                </div>
            </div>
            <div class="document-preview-actions">
                <a href="<?= htmlspecialchars($downloadUrl) ?>" class="btn btn-primary btn-lg">
                    ⬇️ Tải xuống
                </a>
            </div>
        </div>

        <!-- Document Info Grid -->
        <div class="info-grid">
            <div class="info-card">
                <div class="info-card-icon">📚</div>
                <div class="info-card-content">
                    <h4 class="info-card-label">Lớp học</h4>
                    <p class="info-card-value"><?= htmlspecialchars($document['class_name'] ?? '—') ?></p>
                </div>
            </div>

            <div class="info-card">
                <div class="info-card-icon">📖</div>
                <div class="info-card-content">
                    <h4 class="info-card-label">Môn học</h4>
                    <p class="info-card-value"><?= htmlspecialchars($document['subject_name'] ?? '—') ?></p>
                </div>
            </div>

            <div class="info-card">
                <div class="info-card-icon">👨‍🏫</div>
                <div class="info-card-content">
                    <h4 class="info-card-label">Tải lên bởi</h4>
                    <p class="info-card-value"><?= htmlspecialchars($document['uploader_name'] ?? 'Không rõ') ?></p>
                </div>
            </div>

            <div class="info-card">
                <div class="info-card-icon">📅</div>
                <div class="info-card-content">
                    <h4 class="info-card-label">Thời gian tải lên</h4>
                    <p class="info-card-value">
                        <?= date('d/m/Y', strtotime($document['uploaded_at'])) ?>
                        <br>
                        <small><?= date('H:i', strtotime($document['uploaded_at'])) ?></small>
                    </p>
                </div>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="action-buttons">
            <a href="<?= htmlspecialchars($editUrl) ?>" class="btn btn-secondary">
                ✏️ Chỉnh sửa
            </a>
            <button type="button" class="btn btn-danger" onclick="deleteDocument()">
                🗑️ Xóa tài liệu
            </button>
        </div>
    </div>
</section>

<!-- Delete Confirmation Form (Hidden) -->
<form id="deleteForm" method="POST" action="<?= url_for('teacher/documents/delete') ?>" style="display: none;">
    <input type="hidden" name="document_id" value="<?= htmlspecialchars((string)$document['document_id']) ?>">
</form>

<script>
function deleteDocument() {
    if (confirm('Bạn có chắc chắn muốn xóa tài liệu "<?= htmlspecialchars(addslashes($document['title'])) ?>"?\n\nFile sẽ bị xóa vĩnh viễn và không thể khôi phục.')) {
        document.getElementById('deleteForm').submit();
    }
}
</script>

<style>
.document-preview-card {
    display: flex;
    align-items: center;
    gap: 2rem;
    padding: 2rem;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border-radius: 16px;
    margin-bottom: 2rem;
    color: white;
    box-shadow: 0 10px 30px rgba(102, 126, 234, 0.3);
}

.document-preview-icon {
    font-size: 5rem;
    line-height: 1;
    animation: float 3s ease-in-out infinite;
}

@keyframes float {
    0%, 100% { transform: translateY(0); }
    50% { transform: translateY(-10px); }
}

.document-preview-details {
    flex: 1;
}

.document-preview-name {
    font-size: 1.5rem;
    font-weight: 600;
    margin-bottom: 0.75rem;
    word-break: break-word;
}

.document-preview-meta {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.badge {
    display: inline-block;
    padding: 0.35rem 0.75rem;
    font-size: 0.875rem;
    font-weight: 600;
    border-radius: 6px;
}

.badge-primary {
    background-color: rgba(255, 255, 255, 0.3);
    color: white;
}

.document-preview-size {
    font-size: 1rem;
    opacity: 0.9;
}

.document-preview-actions .btn-lg {
    padding: 0.75rem 2rem;
    font-size: 1.1rem;
    background-color: white;
    color: #667eea;
    font-weight: 600;
}

.document-preview-actions .btn-lg:hover {
    background-color: #f0f0f0;
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
}

.info-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 1.5rem;
    margin-bottom: 2rem;
}

.info-card {
    display: flex;
    align-items: flex-start;
    gap: 1rem;
    padding: 1.5rem;
    background-color: var(--bg-secondary, #f8f9fa);
    border-radius: 12px;
    border: 1px solid var(--border-color, #e0e0e0);
    transition: all 0.3s;
}

.info-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
}

.info-card-icon {
    font-size: 2rem;
    line-height: 1;
}

.info-card-content {
    flex: 1;
}

.info-card-label {
    font-size: 0.875rem;
    font-weight: 600;
    color: var(--text-muted, #666);
    margin-bottom: 0.5rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.info-card-value {
    font-size: 1.1rem;
    font-weight: 500;
    color: var(--text-primary, #222);
    margin: 0;
}

.action-buttons {
    display: flex;
    gap: 1rem;
    padding-top: 2rem;
    border-top: 1px solid var(--border-color, #e0e0e0);
}

@media (max-width: 768px) {
    .document-preview-card {
        flex-direction: column;
        text-align: center;
    }

    .info-grid {
        grid-template-columns: 1fr;
    }

    .action-buttons {
        flex-direction: column;
    }

    .action-buttons .btn {
        width: 100%;
    }
}
</style>

<?php
$content = ob_get_clean();
include __DIR__ . '/../../layouts/main.php';
?>
