<?php
/** @var array $documents */
/** @var array $pagination */
/** @var array $filters */
/** @var array $classes */
/** @var array $subjects */
/** @var array $errors */
/** @var string|null $success */
/** @var array $currentUser */
/** @var int $maxFileSizeMB */
/** @var array $allowedFileTypes */

$pageTitle = $pageTitle ?? 'Quản lý Tài liệu';
$documents = $documents ?? [];
$pagination = $pagination ?? [];
$filters = $filters ?? [];
$classes = $classes ?? [];
$subjects = $subjects ?? [];
$errors = $errors ?? [];
$success = $success ?? null;
$hasFlash = $success || !empty($errors);
$publicRoot = dirname(__DIR__, 4) . '/public/';

$createUrl = url_for('teacher/documents/create');
$editUrl = function (int $documentId): string {
    return url_for('teacher/documents/' . $documentId . '/edit');
};
$downloadUrl = function (int $documentId): string {
    return url_for('teacher/documents/' . $documentId . '/download');
};

// Helper function to get file icon
$getFileIcon = function (string $fileType): string {
    $icons = [
        'pdf' => '📄',
        'doc' => '📝',
        'docx' => '📝',
        'xls' => '📊',
        'xlsx' => '📊',
        'ppt' => '📊',
        'pptx' => '📊',
        'txt' => '📋',
        'zip' => '📦',
        'rar' => '📦',
        'mp4' => '🎥',
        'avi' => '🎥',
        'mov' => '🎥',
        'jpg' => '🖼️',
        'jpeg' => '🖼️',
        'png' => '🖼️',
        'gif' => '🖼️'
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
    if (!$date)
        return '—';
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
            <h2 class="card__title">Quản lý Tài liệu</h2>
            <p class="card__meta">Tải lên và quản lý tài liệu học tập cho lớp học của bạn.</p>
        </div>
        <div class="card__actions">
            <a class="btn btn-primary" href="<?= htmlspecialchars($createUrl) ?>">
                <span>➕</span> Tải lên Tài liệu
            </a>
        </div>
    </div>

    <?php if ($hasFlash): ?>
        <div class="flash-stack">
            <?php include __DIR__ . '/../../components/flash.php'; ?>
        </div>
    <?php endif; ?>

    <!-- Filter Form -->
    <div class="card__body">
        <form method="GET" action="<?= htmlspecialchars(url_for('teacher/documents')) ?>" class="filter-form">
            <div class="filter-form__group">
                <label for="class_id">Lớp học:</label>
                <select name="class_id" id="class_id" class="form-control">
                    <option value="">Tất cả lớp</option>
                    <?php foreach ($classes as $class): ?>
                        <option value="<?= htmlspecialchars((string) $class['class_id']) ?>" <?= isset($filters['class_id']) && $filters['class_id'] == $class['class_id'] ? 'selected' : '' ?>>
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
                        <option value="<?= htmlspecialchars((string) $subject['subject_id']) ?>"
                            <?= isset($filters['subject_id']) && $filters['subject_id'] == $subject['subject_id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($subject['subject_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="filter-form__group">
                <label for="search">Tìm kiếm:</label>
                <input type="text" name="search" id="search" class="form-control" placeholder="Nhập tiêu đề tài liệu..."
                    value="<?= htmlspecialchars($filters['search'] ?? '') ?>">
            </div>

            <div class="filter-form__actions">
                <button type="submit" class="btn btn-primary">🔍 Lọc</button>
                <a href="<?= htmlspecialchars(url_for('teacher/documents')) ?>" class="btn btn-ghost">Xóa lọc</a>
            </div>
        </form>
    </div>

    <!-- Documents List -->
    <?php if (!empty($documents)): ?>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th style="width: 40px;">Icon</th>
                        <th>Tiêu đề</th>
                        <th>Lớp</th>
                        <th>Môn học</th>
                        <th>Kích thước</th>
                        <th>Tải lên</th>
                        <th style="width: 250px;">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($documents as $doc): ?>
                        <tr>
                            <td class="text-center">
                                <span style="font-size: 1.5rem;"><?= $getFileIcon($doc['file_type']) ?></span>
                            </td>
                            <td>
                                <strong><?= htmlspecialchars($doc['title']) ?></strong>
                                <br>
                                <small class="text-muted"><?= htmlspecialchars($doc['file_type']) ?></small>
                            </td>
                            <td><?= htmlspecialchars($doc['class_name'] ?? '—') ?></td>
                            <td><?= htmlspecialchars($doc['subject_name'] ?? '—') ?></td>
                            <td><?= $formatFileSize($doc['file_path']) ?></td>
                            <td>
                                <small class="text-muted"><?= $formatDate($doc['uploaded_at']) ?></small>
                                <br>
                                <small class="text-muted">bởi
                                    <?= htmlspecialchars($doc['uploader_name'] ?? 'Không rõ') ?></small>
                            </td>
                            <td>
                                <div class="btn-group">
                                    <a href="<?= htmlspecialchars($downloadUrl((int) $doc['document_id'])) ?>"
                                        class="btn btn-sm btn-primary" title="Tải xuống">
                                        ⬇️ Tải
                                    </a>
                                    <a href="<?= htmlspecialchars($editUrl((int) $doc['document_id'])) ?>"
                                        class="btn btn-sm btn-secondary" title="Chỉnh sửa">
                                        ✏️ Sửa
                                    </a>
                                    <button type="button" class="btn btn-sm btn-danger"
                                        onclick="deleteDocument(<?= (int) $doc['document_id'] ?>, '<?= htmlspecialchars(addslashes($doc['title'])) ?>')"
                                        title="Xóa">
                                        🗑️ Xóa
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($pagination['total_pages'] > 1): ?>
            <div class="pagination">
                <?php
                $currentPage = $pagination['current_page'];
                $totalPages = $pagination['total_pages'];
                $buildPageUrl = function (int $page) use ($filters): string {
                    $params = array_merge($filters, ['page' => $page]);
                    return url_for('teacher/documents') . '?' . http_build_query($params);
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
            <h3>📚 Chưa có tài liệu nào</h3>
            <p>Bắt đầu tải lên tài liệu học tập cho học sinh của bạn.</p>
            <a href="<?= htmlspecialchars($createUrl) ?>" class="btn btn-primary">➕ Tải lên Tài liệu đầu tiên</a>
        </div>
    <?php endif; ?>
</section>

<!-- Delete Confirmation Form (Hidden) -->
<form id="deleteForm" method="POST" action="" style="display: none;">
    <input type="hidden" name="document_id" id="deleteDocumentId">
</form>

<script>
    function deleteDocument(documentId, documentTitle) {
        if (confirm('Bạn có chắc chắn muốn xóa tài liệu "' + documentTitle + '"?\n\nFile sẽ bị xóa vĩnh viễn và không thể khôi phục.')) {
            const form = document.getElementById('deleteForm');
            const input = document.getElementById('deleteDocumentId');
            input.value = documentId;
            form.action = '<?= url_for('teacher/documents/delete') ?>';
            form.submit();
        }
    }
</script>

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
        color: var(--color-text-secondary);
    }

    .filter-form__actions {
        display: flex;
        align-items: flex-end;
        gap: 0.5rem;
    }

    .table-responsive {
        overflow-x: auto;
    }

    .table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 1rem;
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
    }

    .table tbody tr:hover {
        background-color: var(--color-bg-hover);
    }

    .btn-group {
        display: flex;
        gap: 0.5rem;
    }

    .btn-sm {
        padding: 0.4rem 0.8rem;
        font-size: 0.875rem;
    }

    .text-center {
        text-align: center;
    }

    .text-muted {
        color: var(--color-text-secondary);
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