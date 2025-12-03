<?php

$theme = $_COOKIE['lt1_theme'] ?? 'light';
if (!in_array($theme, ['light', 'dark'], true)) {
    $theme = 'light';
}

$pageTitle = $pageTitle ?? 'LT1 Education';
$content = $content ?? '';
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
    <link rel="stylesheet" href="<?= htmlspecialchars(asset_url('css/main.css')) ?>">
    <link rel="stylesheet" href="<?= htmlspecialchars(asset_url('css/pages/auth.css')) ?>">
    
    <?php 
    // Asset Manager - Dynamic CSS loaded by controller
    if (assets()->hasAssets()): 
        assets()->renderCss();
    endif;
    ?>
</head>
<body class="auth-body" data-theme="<?= htmlspecialchars($theme) ?>">
    <div id="app-shell-blur-layer"></div>
    <?= $content ?>
    <script src="<?= htmlspecialchars(asset_url('js/main.js')) ?>" defer></script>
    
    <?php 
    // Asset Manager - Dynamic JS loaded by controller
    if (assets()->hasAssets()): 
        assets()->renderScripts();
    endif;
    ?>
</body>
</html>
