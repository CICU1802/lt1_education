<article class="reports-panel reports-panel--chart">
    <header class="reports-panel__header">
        <div>
            <h2><?= htmlspecialchars($chartTitle) ?></h2>
            <p><?= htmlspecialchars($chartSubtitle) ?></p>
        </div>
    </header>
    <div class="reports-panel__body">
        <?php if (!empty($chartSeries)): ?>
            <?php foreach ($chartSeries as $point): ?>
                <div class="reports-chart-row">
                    <div class="reports-chart-row__label">
                        <strong><?= htmlspecialchars($point['label']) ?></strong>
                    </div>
                    <div class="reports-chart-row__bar">
                        <span style="width: <?= htmlspecialchars((string) $point['percent']) ?>%"></span>
                    </div>
                    <div class="reports-chart-row__value">
                        <span><?= htmlspecialchars($point['display']) ?></span>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p class="reports-panel__note">Chưa có dữ liệu để hiển thị biểu đồ cho bộ lọc hiện tại.</p>
        <?php endif; ?>
    </div>
</article>
