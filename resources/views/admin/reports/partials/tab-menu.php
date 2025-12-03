<nav class="reports-tabs" aria-label="Chuyển tab báo cáo">
    <?php foreach ($tabConfig as $slug => $meta):
        $isActive = $activeTab === $slug;
    ?>
        <a
            class="tab<?= $isActive ? ' tab--active' : '' ?>"
            href="<?= htmlspecialchars($buildReportUrl(['tab' => $slug])) ?>"
            aria-current="<?= $isActive ? 'page' : 'false' ?>"
        >
            <span class="tab__label"><?= htmlspecialchars($meta['label']) ?></span>
            <span class="tab__description"><?= htmlspecialchars($meta['description']) ?></span>
        </a>
    <?php endforeach; ?>
</nav>
