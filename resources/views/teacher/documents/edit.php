<?php
/** @var array $document */
/** @var array $classes */
/** @var array $subjects */
/** @var array $errors */
/** @var array $oldInput */
/** @var array $currentUser */

$pageTitle = $pageTitle ?? 'Chỉnh sửa Tài liệu';
$document = $document ?? [];
$classes = $classes ?? [];
$subjects = $subjects ?? [];
$errors = $errors ?? [];
$oldInput = $oldInput ?? [];
$hasFlash = !empty($errors);
$publicRoot = dirname(__DIR__, 4) . '/public/';

$indexUrl = url_for('teacher/documents');
$updateUrl = url_for('teacher/documents/' . $document['document_id'] . '/update');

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
            <h2 class="card__title">Chỉnh sửa Tài liệu</h2>
            <p class="card__meta">Cập nhật thông tin tài liệu (không thể thay đổi file).</p>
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
        <!-- Current File Info -->
        <div class="file-info-card">
            <div class="file-info-icon">
                <?= $getFileIcon($document['file_type']) ?>
            </div>
            <div class="file-info-details">
                <h3 class="file-info-name"><?= htmlspecialchars(basename($document['file_path'])) ?></h3>
                <p class="file-info-meta">
                    Loại: <strong><?= strtoupper(htmlspecialchars($document['file_type'])) ?></strong> • 
                    Kích thước: <strong><?= $formatFileSize($document['file_path']) ?></strong>
                </p>
                <p class="file-info-meta text-muted">
                    📅 Tải lên: <?= date('d/m/Y H:i', strtotime($document['uploaded_at'])) ?> 
                    bởi <?= htmlspecialchars($document['uploader_name'] ?? 'Không rõ') ?>
                </p>
            </div>
        </div>

        <div class="alert alert-info">
            <strong>ℹ️ Lưu ý:</strong> Bạn chỉ có thể cập nhật tiêu đề, lớp học và môn học. 
            Để thay đổi file, vui lòng xóa tài liệu này và tải lên file mới.
        </div>

        <!-- Edit Form -->
        <form method="POST" action="<?= htmlspecialchars($updateUrl) ?>" class="form">
            <input type="hidden" name="document_id" value="<?= htmlspecialchars((string)$document['document_id']) ?>">

            <!-- Title -->
            <div class="form-group">
                <label for="title" class="form-label required">Tiêu đề tài liệu:</label>
                <input type="text" 
                       name="title" 
                       id="title" 
                       class="form-control" 
                       placeholder="Ví dụ: Bài tập tuần 1 - Đại số"
                       value="<?= htmlspecialchars($oldInput['title'] ?? $document['title']) ?>"
                       required>
                <small class="form-text">Tiêu đề mô tả rõ nội dung tài liệu.</small>
            </div>

            <!-- Class -->
            <div class="form-group">
                <label for="class_id" class="form-label required">Lớp học:</label>
                <select name="class_id" id="class_id" class="form-control" required>
                    <option value="">-- Chọn lớp học --</option>
                    <?php foreach ($classes as $class): ?>
                        <?php
                        $selected = isset($oldInput['class_id']) 
                            ? $oldInput['class_id'] == $class['class_id']
                            : $document['class_id'] == $class['class_id'];
                        ?>
                        <option value="<?= htmlspecialchars((string)$class['class_id']) ?>"
                                <?= $selected ? 'selected' : '' ?>>
                            <?= htmlspecialchars($class['class_name']) ?> 
                            (<?= htmlspecialchars((string)$class['student_count']) ?> học sinh)
                        </option>
                    <?php endforeach; ?>
                </select>
                <small class="form-text">Lớp học sẽ nhận tài liệu này.</small>
            </div>

            <!-- Subject -->
            <div class="form-group">
                <label for="subject_id" class="form-label required">Môn học:</label>
                <select name="subject_id" id="subject_id" class="form-control" required>
                    <option value="">-- Chọn môn học --</option>
                    <?php foreach ($subjects as $subject): ?>
                        <?php
                        $selected = isset($oldInput['subject_id']) 
                            ? $oldInput['subject_id'] == $subject['subject_id']
                            : $document['subject_id'] == $subject['subject_id'];
                        ?>
                        <option value="<?= htmlspecialchars((string)$subject['subject_id']) ?>"
                                <?= $selected ? 'selected' : '' ?>>
                            <?= htmlspecialchars($subject['subject_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <small class="form-text">Môn học liên quan đến tài liệu.</small>
            </div>

            <!-- Submit Buttons -->
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    💾 Cập nhật Tài liệu
                </button>
                <a href="<?= htmlspecialchars($indexUrl) ?>" class="btn btn-ghost">
                    Hủy
                </a>
            </div>
        </form>
    </div>
</section>

<style>
.form {
    max-width: 800px;
}

.form-group {
    margin-bottom: 1.5rem;
}

.form-label {
    display: block;
    font-weight: 600;
    margin-bottom: 0.5rem;
    color: var(--text-primary, #222);
}

.form-label.required::after {
    content: ' *';
    color: var(--danger, #dc3545);
}

.form-control {
    width: 100%;
    padding: 0.75rem;
    border: 1px solid var(--border-color, #ddd);
    border-radius: 8px;
    font-size: 1rem;
    transition: border-color 0.3s;
}

.form-control:focus {
    outline: none;
    border-color: var(--primary, #007bff);
    box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.1);
}

.form-text {
    display: block;
    margin-top: 0.25rem;
    font-size: 0.875rem;
    color: var(--text-muted, #666);
}

.form-actions {
    display: flex;
    gap: 1rem;
    margin-top: 2rem;
}

.file-info-card {
    display: flex;
    align-items: center;
    gap: 1.5rem;
    padding: 1.5rem;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border-radius: 12px;
    margin-bottom: 1.5rem;
    color: white;
}

.file-info-icon {
    font-size: 4rem;
    line-height: 1;
}

.file-info-details {
    flex: 1;
}

.file-info-name {
    font-size: 1.25rem;
    font-weight: 600;
    margin-bottom: 0.5rem;
}

.file-info-meta {
    font-size: 0.9rem;
    margin: 0.25rem 0;
}

.file-info-meta.text-muted {
    opacity: 0.9;
}

.alert {
    padding: 1rem;
    border-radius: 8px;
    margin-bottom: 1.5rem;
    border-left: 4px solid;
}

.alert-info {
    background-color: #d1ecf1;
    border-color: #17a2b8;
    color: #0c5460;
}
</style>

<?php
$content = ob_get_clean();
include __DIR__ . '/../../layouts/main.php';
?>
