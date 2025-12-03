<section class="reports-header card">
    <div class="reports-header__content">
        <p class="reports-header__eyebrow">BÁO CÁO & THỐNG KÊ</p>
        <h1><?= htmlspecialchars($pageTitle) ?></h1>
        <p>Theo dõi toàn bộ sức khỏe học tập, chuyên cần và chất lượng giảng dạy trong một bảng điều khiển.</p>
    </div>
    <div class="reports-header__actions">
        <dl class="reports-header__meta">
            <div>
                <dt>Cập nhật</dt>
                <dd><?= htmlspecialchars($todayLabel) ?></dd>
            </div>
            <div>
                <dt>Người xem</dt>
                <dd><?= htmlspecialchars($adminName) ?></dd>
            </div>
        </dl>
        <div class="reports-header__buttons">
            <a class="btn btn-ghost" href="<?= htmlspecialchars(url_for('dashboard/admin')) ?>">Quay lại dashboard</a>
        </div>
    </div>
</section>
