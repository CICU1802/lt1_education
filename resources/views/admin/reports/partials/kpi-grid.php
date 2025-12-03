<?php if (!empty($kpiCards)): ?>
<div class="reports-board__kpis">
    <section class="reports-kpis">
        <?php foreach ($kpiCards as $card): ?>
            <article class="kpi-card">
                <div class="kpi-card__icon">
                    <?= get_icon($card['icon'] ?? 'activity', ['aria-hidden' => 'true']); ?>
                </div>
                <div class="kpi-card__body">
                    <p class="kpi-card__label"><?= htmlspecialchars($card['label']) ?></p>
                    <strong class="kpi-card__value"><?= htmlspecialchars($card['value']) ?></strong>
                    <small><?= htmlspecialchars($card['note']) ?></small>
                </div>
            </article>
        <?php endforeach; ?>
    </section>
</div>
<?php endif; ?>
