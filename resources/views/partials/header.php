<?php

$user = $currentUser ?? [];
$userName = $user['name'] ?? $user['full_name'] ?? 'Khách';
$userRole = $user['role_name'] ?? 'Khách';
$pageTitle = $pageTitle ?? 'Tổng quan';

$initial = 'LT';
if (!empty($userName)) {
	$parts = preg_split('/\s+/', trim($userName));
	$initial = mb_strtoupper(mb_substr($parts[0] ?? 'L', 0, 1) . mb_substr(end($parts) ?: 'T', 0, 1));
}
?>
<header class="app-header">
	<div class="app-header__leading">
		<button class="btn btn-icon" id="app-sidebar-toggle" type="button" aria-label="Toggle sidebar">
			<?= get_icon('layers'); ?>
		</button>
		<div class="app-header__titles">
			<h1 class="app-header__title"><?= htmlspecialchars($pageTitle) ?></h1>
			<p class="app-header__subtitle">Chúc bạn một ngày năng suất và đầy cảm hứng.</p>
		</div>
	</div>
	<div class="app-header__actions">
		<button class="btn btn-icon" id="theme-toggle" type="button" aria-label="Chuyển đổi giao diện">
			<span class="theme-toggle__icon theme-toggle__icon--moon"><?= get_icon('moon'); ?></span>
			<span class="theme-toggle__icon theme-toggle__icon--sun"><?= get_icon('sun'); ?></span>
		</button>
		<div class="app-header__account">
			<div class="app-header__avatar" aria-hidden="true"><?= htmlspecialchars($initial) ?></div>
			<div class="app-header__account-info">
				<span class="app-header__account-name"><?= htmlspecialchars($userName) ?></span>
				<small class="app-header__account-role"><?= htmlspecialchars(ucfirst(strtolower($userRole))) ?></small>
			</div>
		</div>
	</div>
</header>

