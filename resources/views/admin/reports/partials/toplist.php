<article class="reports-panel reports-panel--list">
    <header class="reports-panel__header">
        <div>
            <h2><?= htmlspecialchars($topListTitle) ?></h2>
            <p>Danh sách rút gọn giúp bạn hành động ngay với các lớp quan trọng.</p>
        </div>
    </header>
    <div class="reports-panel__body">
        <ol class="reports-toplist">
            <?php foreach ($topAlerts as $index => $alert): ?>
                <li class="reports-toplist__item">
                    <div class="reports-toplist__title">
                        <span class="reports-toplist__index"><?= $index + 1 ?>.</span>
                        <?= htmlspecialchars($alert['title']) ?>
                    </div>
                    <div class="reports-toplist__meta">
                        <?= htmlspecialchars($alert['meta']) ?>
                    </div>
                    <p><?= htmlspecialchars($alert['description']) ?></p>
                    <a
                        class="btn btn-link"
                        href="<?= htmlspecialchars($alert['link']) ?>"
                        data-modal-target="report-focus-modal"
                        data-focus-title="<?= htmlspecialchars($alert['title']) ?>"
                        data-focus-meta="<?= htmlspecialchars($alert['meta']) ?>"
                        data-focus-description="<?= htmlspecialchars($alert['description']) ?>"
                    >
                        [Xem]
                    </a>
                </li>
            <?php endforeach; ?>
        </ol>
    </div>
</article>
