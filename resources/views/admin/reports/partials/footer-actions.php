<div class="reports-panel reports-panel--footer">
    <p>Xuất dữ liệu để phân tích sâu hơn ngoài hệ thống.</p>
    <?php if ($showExportButton): ?>
        <a class="btn btn-secondary" href="<?= htmlspecialchars($exportUrl) ?>">Xuất Excel chi tiết</a>
    <?php else: ?>
        <button class="btn btn-secondary" type="button" disabled>Không có dữ liệu để xuất</button>
    <?php endif; ?>
</div>
