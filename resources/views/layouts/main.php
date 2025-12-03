<?php

$theme = $_COOKIE['lt1_theme'] ?? 'light';
if (!in_array($theme, ['light', 'dark'], true)) {
	$theme = 'light';
}

$pageTitle = $pageTitle ?? 'LT1 Education';
$content = $content ?? '';
$currentUser = $currentUser ?? (\App\Core\Session::get('user') ?? []);
$isAuthenticated = $isAuthenticated ?? (bool) \App\Core\Session::get('authenticated', false);
$pageScripts = isset($pageScripts) && is_array($pageScripts) ? $pageScripts : [];
$additionalCSS = isset($additionalCSS) && is_array($additionalCSS) ? $additionalCSS : [];
$additionalJS = isset($additionalJS) && is_array($additionalJS) ? $additionalJS : [];
?>
<!doctype html>
<html lang="vi">

<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<meta name="csrf-token" content="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
	<title><?= htmlspecialchars($pageTitle) ?></title>
	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&display=swap"
		rel="stylesheet">
	<link rel="stylesheet" href="<?= htmlspecialchars(asset_url('css/main.bundle.css')) ?>">

	<?php
	// Phase 3 & 4 - Global AJAX components CSS
	if (!isset($pageStyles)) {
		$pageStyles = [];
	}
	?>

	<?php
	// Render page-specific styles first
	if (!empty($pageStyles)):
		foreach ($pageStyles as $styleUrl): ?>
			<link rel="stylesheet" href="<?= htmlspecialchars($styleUrl) ?>">
		<?php endforeach;
	endif;
	?>

	<?php
	// 1. Asset Manager (Priority - loaded by controller)
	if (assets()->hasAssets()):
		assets()->renderCss();
	endif;
	?>

	<?php
	// 2. Backward compatibility - Old way with $additionalCSS
	if (isset($additionalCSS) && is_array($additionalCSS)):
		foreach ($additionalCSS as $cssFile): ?>
			<link rel="stylesheet" href="<?= htmlspecialchars($cssFile) ?>">
		<?php endforeach;
	endif;
	?>
</head>

<body data-theme="<?= htmlspecialchars($theme) ?>">
	<div id="app-shell-blur-layer"></div>
	<div class="app-shell">
		<?php include __DIR__ . '/../partials/sidebar.php'; ?>
		<div class="app-shell__main">
			<?php include __DIR__ . '/../partials/header.php'; ?>
			<main class="app-shell__content" role="main">
				<?= $content ?>
			</main>
			<?php include __DIR__ . '/../partials/footer.php'; ?>
		</div>
	</div>

	<?php include __DIR__ . '/../components/modal-templates.php'; ?>
	<script src="<?= htmlspecialchars(asset_url('js/main.min.js')) ?>" defer></script>

	<?php
	// 1. Asset Manager (Priority - loaded by controller)
	if (assets()->hasAssets()):
		assets()->renderScripts();
	endif;
	?>

	<?php
	// 2. Backward compatibility - Old way with $additionalJS
	if (isset($additionalJS) && is_array($additionalJS)):
		foreach ($additionalJS as $jsFile): ?>
			<script src="<?= htmlspecialchars($jsFile) ?>" defer></script>
		<?php endforeach;
	endif;
	?>

	<?php
	// 3. Page-specific scripts (legacy support)
	if (isset($pageScripts) && is_array($pageScripts)):
		foreach ($pageScripts as $script): ?>
			<script src="<?= htmlspecialchars($script) ?>" defer></script>
		<?php endforeach;
	endif;
	?>
</body>

</html>