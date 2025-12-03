<?php
/** @var array $classes */
/** @var array $subjects */
/** @var array $errors */
/** @var array $oldInput */
/** @var array $currentUser */
/** @var int $maxFileSizeMB */
/** @var array $allowedFileTypes */

$pageTitle = $pageTitle ?? 'Tải lên Tài liệu';
$classes = $classes ?? [];
$subjects = $subjects ?? [];
$errors = $errors ?? [];
$oldInput = $oldInput ?? [];
$hasFlash = !empty($errors);

$indexUrl = url_for('teacher/documents');
$storeUrl = url_for('teacher/documents/store');

ob_start();
?>
<section class="card">
    <div class="card__header">
        <div>
            <h2 class="card__title">Tải lên Tài liệu Mới</h2>
            <p class="card__meta">Tải lên tài liệu học tập cho lớp học của bạn.</p>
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
        <form method="POST" action="<?= htmlspecialchars($storeUrl) ?>" enctype="multipart/form-data" class="form">
            
            <!-- File Upload -->
            <div class="form-group">
                <label for="document_file" class="form-label required">Chọn file:</label>
                <div class="file-upload-area" id="fileUploadArea">
                    <input type="file" 
                           name="document_file" 
                           id="document_file" 
                           class="form-control-file" 
                           accept="<?= implode(',', array_map(function($ext) { return '.' . $ext; }, $allowedFileTypes)) ?>"
                           required>
                    <div class="file-upload-placeholder">
                        <span class="file-upload-icon">📁</span>
                        <p class="file-upload-text">Kéo thả file vào đây hoặc <strong>click để chọn</strong></p>
                        <p class="file-upload-hint">
                            Định dạng cho phép: <?= implode(', ', array_map('strtoupper', $allowedFileTypes)) ?>
                            <br>
                            Kích thước tối đa: <?= $maxFileSizeMB ?> MB
                        </p>
                    </div>
                    <div class="file-upload-preview" id="filePreview" style="display: none;">
                        <span class="file-preview-icon" id="fileIcon">📄</span>
                        <div class="file-preview-info">
                            <p class="file-preview-name" id="fileName"></p>
                            <p class="file-preview-size" id="fileSize"></p>
                        </div>
                        <button type="button" class="btn-remove-file" onclick="removeFile()">✕</button>
                    </div>
                </div>
                <small class="form-text">File sẽ được tải lên và lưu trữ an toàn trên server.</small>
            </div>

            <!-- Title -->
            <div class="form-group">
                <label for="title" class="form-label required">Tiêu đề tài liệu:</label>
                <input type="text" 
                       name="title" 
                       id="title" 
                       class="form-control" 
                       placeholder="Ví dụ: Bài tập tuần 1 - Đại số"
                       value="<?= htmlspecialchars($oldInput['title'] ?? '') ?>"
                       required>
                <small class="form-text">Tiêu đề mô tả rõ nội dung tài liệu.</small>
            </div>

            <!-- Class -->
            <div class="form-group">
                <label for="class_id" class="form-label required">Lớp học:</label>
                <select name="class_id" id="class_id" class="form-control" required>
                    <option value="">-- Chọn lớp học --</option>
                    <?php foreach ($classes as $class): ?>
                        <option value="<?= htmlspecialchars((string)$class['class_id']) ?>"
                                <?= isset($oldInput['class_id']) && $oldInput['class_id'] == $class['class_id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($class['class_name']) ?> 
                            (<?= htmlspecialchars((string)$class['student_count']) ?> học sinh)
                        </option>
                    <?php endforeach; ?>
                </select>
                <small class="form-text">Chọn lớp học sẽ nhận tài liệu này.</small>
            </div>

            <!-- Subject -->
            <div class="form-group">
                <label for="subject_id" class="form-label required">Môn học:</label>
                <select name="subject_id" id="subject_id" class="form-control" required>
                    <option value="">-- Chọn môn học --</option>
                    <?php foreach ($subjects as $subject): ?>
                        <option value="<?= htmlspecialchars((string)$subject['subject_id']) ?>"
                                <?= isset($oldInput['subject_id']) && $oldInput['subject_id'] == $subject['subject_id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($subject['subject_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <small class="form-text">Môn học liên quan đến tài liệu.</small>
            </div>

            <!-- Submit Buttons -->
            <div class="form-actions">
                <button type="submit" class="btn btn-primary" id="submitBtn">
                    ⬆️ Tải lên Tài liệu
                </button>
                <a href="<?= htmlspecialchars($indexUrl) ?>" class="btn btn-ghost">
                    Hủy
                </a>
            </div>
        </form>
    </div>
</section>

<script>
// File upload handling
const fileInput = document.getElementById('document_file');
const fileUploadArea = document.getElementById('fileUploadArea');
const filePreview = document.getElementById('filePreview');
const fileName = document.getElementById('fileName');
const fileSize = document.getElementById('fileSize');
const fileIcon = document.getElementById('fileIcon');
const submitBtn = document.getElementById('submitBtn');

const fileIcons = {
    'pdf': '📄', 'doc': '📝', 'docx': '📝',
    'xls': '📊', 'xlsx': '📊', 'ppt': '📊', 'pptx': '📊',
    'txt': '📋', 'zip': '📦', 'rar': '📦',
    'mp4': '🎥', 'avi': '🎥', 'mov': '🎥',
    'jpg': '🖼️', 'jpeg': '🖼️', 'png': '🖼️', 'gif': '🖼️'
};

fileInput.addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file) {
        displayFilePreview(file);
    }
});

// Drag and drop
fileUploadArea.addEventListener('dragover', function(e) {
    e.preventDefault();
    fileUploadArea.classList.add('drag-over');
});

fileUploadArea.addEventListener('dragleave', function(e) {
    e.preventDefault();
    fileUploadArea.classList.remove('drag-over');
});

fileUploadArea.addEventListener('drop', function(e) {
    e.preventDefault();
    fileUploadArea.classList.remove('drag-over');
    
    const files = e.dataTransfer.files;
    if (files.length > 0) {
        fileInput.files = files;
        displayFilePreview(files[0]);
    }
});

function displayFilePreview(file) {
    const extension = file.name.split('.').pop().toLowerCase();
    const sizeMB = (file.size / (1024 * 1024)).toFixed(2);
    
    // Check file size
    const maxSize = <?= $maxFileSizeMB ?> * 1024 * 1024;
    if (file.size > maxSize) {
        alert('File quá lớn! Kích thước tối đa là <?= $maxFileSizeMB ?> MB.');
        fileInput.value = '';
        return;
    }
    
    fileName.textContent = file.name;
    fileSize.textContent = sizeMB + ' MB';
    fileIcon.textContent = fileIcons[extension] || '📎';
    
    document.querySelector('.file-upload-placeholder').style.display = 'none';
    filePreview.style.display = 'flex';
    
    // Auto-fill title if empty
    const titleInput = document.getElementById('title');
    if (!titleInput.value) {
        const nameWithoutExt = file.name.replace(/\.[^/.]+$/, '');
        titleInput.value = nameWithoutExt;
    }
}

function removeFile() {
    fileInput.value = '';
    document.querySelector('.file-upload-placeholder').style.display = 'block';
    filePreview.style.display = 'none';
}

// Form validation
document.querySelector('form').addEventListener('submit', function(e) {
    if (!fileInput.files.length) {
        e.preventDefault();
        alert('Vui lòng chọn file để tải lên!');
        return;
    }
    
    submitBtn.disabled = true;
    submitBtn.innerHTML = '⏳ Đang tải lên...';
});
</script>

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

.file-upload-area {
    position: relative;
    border: 2px dashed var(--border-color, #ddd);
    border-radius: 12px;
    padding: 2rem;
    text-align: center;
    transition: all 0.3s;
    cursor: pointer;
}

.file-upload-area:hover,
.file-upload-area.drag-over {
    border-color: var(--primary, #007bff);
    background-color: var(--bg-hover, #f8f9fa);
}

.form-control-file {
    position: absolute;
    width: 100%;
    height: 100%;
    top: 0;
    left: 0;
    opacity: 0;
    cursor: pointer;
}

.file-upload-placeholder {
    pointer-events: none;
}

.file-upload-icon {
    font-size: 3rem;
    display: block;
    margin-bottom: 1rem;
}

.file-upload-text {
    font-size: 1rem;
    margin-bottom: 0.5rem;
}

.file-upload-hint {
    font-size: 0.875rem;
    color: var(--text-muted, #666);
}

.file-upload-preview {
    display: flex;
    align-items: center;
    gap: 1rem;
    padding: 1rem;
    background-color: var(--bg-secondary, #f5f5f5);
    border-radius: 8px;
}

.file-preview-icon {
    font-size: 2.5rem;
}

.file-preview-info {
    flex: 1;
    text-align: left;
}

.file-preview-name {
    font-weight: 600;
    margin-bottom: 0.25rem;
}

.file-preview-size {
    font-size: 0.875rem;
    color: var(--text-muted, #666);
}

.btn-remove-file {
    background: var(--danger, #dc3545);
    color: white;
    border: none;
    width: 32px;
    height: 32px;
    border-radius: 50%;
    cursor: pointer;
    font-size: 1.2rem;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: transform 0.2s;
}

.btn-remove-file:hover {
    transform: scale(1.1);
}

.form-actions {
    display: flex;
    gap: 1rem;
    margin-top: 2rem;
}
</style>

<?php
$content = ob_get_clean();
include __DIR__ . '/../../layouts/main.php';
?>
