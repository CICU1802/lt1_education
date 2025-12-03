<?php

$pageTitle = $pageTitle ?? 'LT1 Education';
$content = $content ?? '';
$pageScripts = isset($pageScripts) && is_array($pageScripts) ? $pageScripts : [];
?>
<!doctype html>
<html lang="vi">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Core CSS -->
    <link rel="stylesheet" href="<?= htmlspecialchars(asset_url('css/main.bundle.css')) ?>">
    <link rel="stylesheet" href="<?= htmlspecialchars(asset_url('css/landing.css')) ?>">
    <link rel="stylesheet" href="<?= htmlspecialchars(asset_url('css/auth-modern.css')) ?>">

    <?php
    // Render CSS từ Asset Manager (nếu có assets được đăng ký trong Controller)
    if (assets()->hasAssets() && count(assets()->getCss()) > 0):
        assets()->renderCss();
    endif;

    // Fallback: Hỗ trợ cách cũ để đảm bảo backward compatibility
    if (isset($additionalCSS) && is_array($additionalCSS)): ?>
        <?php foreach ($additionalCSS as $css): ?>
            <link rel="stylesheet" href="<?= htmlspecialchars(asset_url($css)) ?>">
        <?php endforeach; ?>
    <?php endif; ?>
</head>

<body class="landing-body" data-theme="dark">
    <header class="landing-header" id="top">
        <div class="landing-header__inner">
            <a class="landing-header__brand" href="<?= htmlspecialchars(url_for('/')) ?>" aria-label="LT1 Education">
                <span class="landing-header__logo">
                    <img src="<?= htmlspecialchars(asset_url('assets/images/logo/logo.jpg')) ?>" alt="LT1 Education logo">
                </span>
                <span class="landing-header__text">
                    <strong>LT1 Education</strong>
                    <small>Learning To The Best</small>
                </span>
            </a>
            <nav class="landing-nav" aria-label="Điều hướng chính">
                <a href="<?= url_for('/'); ?>">Trang chủ</a>
                <a href="<?= url_for('/'); ?>#team">Đội ngũ</a>
                <a href="<?= url_for('/courses'); ?>">Khóa học</a>
                <a href="#contact">Liên hệ</a>
            </nav>
            <div class="landing-header__actions">
                <button class="landing-theme-toggle" type="button" data-theme-toggle aria-label="Chuyển sang chế độ sáng">
                    <span class="landing-theme-toggle__icon landing-theme-toggle__icon--sun"><?= get_icon('sun'); ?></span>
                    <span class="landing-theme-toggle__icon landing-theme-toggle__icon--moon"><?= get_icon('moon'); ?></span>
                </button>
                <a class="btn btn-ghost" href="#contact">Tư vấn</a>
                <a class="btn btn-primary" href="<?= htmlspecialchars(url_for('login')) ?>">Đăng nhập</a>
            </div>
        </div>
    </header>

    <main class="landing-main" role="main">
        <?= $content ?>
    </main>

    <footer class="landing-footer" id="contact">
        <div class="landing-footer__grid">
            <section class="landing-footer__brand">
                <h3>LT1 Education</h3>
                <p>Giải pháp học tập toàn diện cho học sinh THCS & THPT với đội ngũ giáo viên giàu kinh nghiệm và lộ
                    trình cá nhân hóa.</p>
                <ul class="landing-footer__social" aria-label="Kết nối mạng xã hội">
                    <li><a href="https://www.facebook.com/LT1Education" target="_blank" rel="noopener"
                            aria-label="Facebook"><?= get_icon('facebook'); ?></a></li>
                    <li><a href="https://www.instagram.com/lt1education/" target="_blank" rel="noopener"
                            aria-label="Instagram"><?= get_icon('instagram'); ?></a></li>
                    <li><a href="https://www.tiktok.com/@lt1education?fbclid=IwY2xjawNQF-5leHRuA2FlbQIxMABicmlkETFraGpsZldBdkhqY0I0NDNOAR7ONHH6tF_DEu996tk35rZZ0sbuIsrBcXJGedz3kOk195AkzM652SvnQufwNw_aem_6Fe5Vy6rrOJuxbJyjkV8Tw"
                            target="_blank" rel="noopener" aria-label="TikTok"><?= get_icon('tiktok'); ?></a></li>
                    <li><a href="mailto:hocthem.lt1education@gmail.com" aria-label="Email"><?= get_icon('mail'); ?></a>
                    </li>
                </ul>
            </section>
            <section class="landing-footer__contact">
                <h4>Thông tin liên hệ</h4>
                <ul>
                    <li>
                        <span class="landing-footer__icon"><?= get_icon('phone'); ?></span>
                        <span>
                            Hotline/Zalo 1: <a href="tel:0799468281">0799 468 281</a><br>
                            Hotline/Zalo 2: <a href="tel:0907090552">0907 090 552</a>
                        </span>
                    </li>
                    <li>
                        <span class="landing-footer__icon"><?= get_icon('map-pin'); ?></span>
                        <span>382/7 Nguyễn Thị Minh Khai, Phường Bàn Cờ, Quận 3, TP.HCM</span>
                    </li>
                    <li>
                        <span class="landing-footer__icon"><?= get_icon('clock'); ?></span>
                        <span>Thời gian làm việc: 16h00 - 21h00 (Thứ 2 - Thứ 7)</span>
                    </li>
                </ul>
            </section>
            <section class="landing-footer__map">
                <h4>Địa điểm trung tâm</h4>
                <div class="landing-footer__map-frame">
                    <iframe
                        src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3919.5115926108006!2d106.68504477480472!3d10.772073989376423!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x31752f0011c3bc55%3A0x4aeeb6e1b2a0bb1f!2sLT1%20EDUCATION!5e0!3m2!1svi!2s!4v1759721567219!5m2!1svi!2s"
                        width="600" height="450" style="border:0;" allowfullscreen="" loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade"></iframe>
                </div>
            </section>
        </div>
        <p class="landing-footer__note">&copy; <?= date('Y') ?> LT1 Education. All rights reserved.</p>
    </footer>

    <?php include __DIR__ . '/../partials/login-modal.php'; ?>

    <!-- Core JavaScript -->
    <script src="<?= htmlspecialchars(asset_url('js/main.min.js')) ?>" defer></script>
    <script src="<?= htmlspecialchars(asset_url('js/auth-modal.js')) ?>" defer></script>

    <?php
    // Render JS từ Asset Manager (nếu có scripts được đăng ký trong Controller)
    if (assets()->hasAssets() && count(assets()->getScripts()) > 0):
        assets()->renderScripts();
    endif;

    // Fallback: Hỗ trợ cách cũ để đảm bảo backward compatibility
    foreach ($pageScripts as $script): ?>
        <script src="<?= htmlspecialchars($script) ?>" defer></script>
    <?php endforeach; ?>

    <?php if (isset($additionalJS) && is_array($additionalJS)): ?>
        <?php foreach ($additionalJS as $js): ?>
            <script src="<?= htmlspecialchars(asset_url($js)) ?>" defer></script>
        <?php endforeach; ?>
    <?php endif; ?>
</body>

</html>