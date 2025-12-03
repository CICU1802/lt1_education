<?php

$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$user = $currentUser ?? [];
$isAuthenticated = $isAuthenticated ?? (bool) Session::get('authenticated', false);

$navItems = [];

if ($isAuthenticated && !empty($user)) {
	$role = $user['role_name'] ?? '';
	if (!role_matches($role, ['admin'])) {
		$navItems[] = [
			'label' => 'Bảng điều khiển của tôi',
			'href' => route_for_role($role),
			'icon' => 'home'
		];
	}
	$navItems[] = [
		'label' => 'Tổng quan hệ thống',
		'href' => role_matches($role, ['admin']) ? url_for('dashboard/admin') : url_for('dashboard'),
		'icon' => 'grid'
	];

	if (role_matches($role, ['admin'])) {
		$navItems[] = [
			'label' => 'Quản lý người dùng',
			'href' => url_for('admin/users'),
			'icon' => 'users'
		];
		$navItems[] = [
			'label' => 'Quản lý môn học',
			'href' => url_for('admin/subjects'),
			'icon' => 'book-open'
		];
		$navItems[] = [
			'label' => 'Quản lý lớp học',
			'href' => url_for('admin/classes'),
			'icon' => 'archive'
		];
		$navItems[] = [
			'label' => 'Quản lý thời khóa biểu',
			'href' => url_for('admin/schedules'),
			'icon' => 'calendar'
		];
		$navItems[] = [
			'label' => 'Báo cáo & thống kê',
			'href' => url_for('admin/reports'),
			'icon' => 'pie-chart'
		];
	}

	if (role_matches($role, ['teacher'])) {
		$navItems[] = [
			'label' => 'Lớp học của tôi',
			'href' => url_for('teacher/classes'),
			'icon' => 'users'
		];
		$navItems[] = [
			'label' => 'Nhận xét học sinh',
			'href' => url_for('teacher/comments'),
			'icon' => 'message-square'
		];
		$navItems[] = [
			'label' => 'Tài liệu giảng dạy',
			'href' => url_for('teacher/documents'),
			'icon' => 'file-text'
		];
	}

	if (role_matches($role, ['student'])) {
		$navItems[] = [
			'label' => 'Dashboard học tập',
			'href' => url_for('dashboard/student'),
			'icon' => 'activity'
		];
		$navItems[] = [
			'label' => 'Hồ sơ của tôi',
			'href' => url_for('student/profile'),
			'icon' => 'user'
		];
		$navItems[] = [
			'label' => 'Nhận xét của GV',
			'href' => url_for('student/comments'),
			'icon' => 'message-square'
		];
		$navItems[] = [
			'label' => 'Góc học tập',
			'href' => url_for('student/learning-hub'),
			'icon' => 'book-open'
		];
	}
} else {
	$navItems[] = [
		'label' => 'Trang chủ',
		'href' => url_for(''),
		'icon' => 'home'
	];
	$navItems[] = [
		'label' => 'Đăng nhập',
		'href' => url_for('login'),
		'icon' => 'user'
	];
}
?>
<aside class="app-sidebar" aria-label="Điều hướng chính">
	<div class="app-sidebar__brand">
		<span class="app-sidebar__logo">LT1</span>
		<span class="app-sidebar__brand-text">LT1 Education</span>
	</div>
	<nav class="app-sidebar__nav">
		<ul>
			<?php foreach ($navItems as $item):
				$isActive = rtrim($currentPath, '/') === rtrim($item['href'], '/') ? ' is-active' : '';
			?>
				<li>
					<a class="app-sidebar__link<?= $isActive ?>" href="<?= htmlspecialchars($item['href']) ?>">
						<span class="app-sidebar__icon"><?= get_icon($item['icon']); ?></span>
						<span class="app-sidebar__text"><?= htmlspecialchars($item['label']) ?></span>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
	</nav>
	<div class="app-sidebar__footer">
		<?php if ($isAuthenticated): ?>
			<a
				class="app-sidebar__logout"
				href="<?= htmlspecialchars(url_for('auth/logout')) ?>"
				data-modal-target="logout-confirm-modal"
			>
				<span class="app-sidebar__icon"><?= get_icon('log-out'); ?></span>
				<span>Đăng xuất</span>
			</a>
		<?php else: ?>
			<a class="app-sidebar__logout" href="<?= htmlspecialchars(url_for('login')) ?>">
				<span class="app-sidebar__icon"><?= get_icon('user'); ?></span>
				<span>Đăng nhập</span>
			</a>
		<?php endif; ?>
	</div>
	<?php if ($isAuthenticated): ?>
		<div class="modal-backdrop" id="logout-confirm-modal" role="dialog" aria-modal="true" aria-hidden="true">
			<div class="modal">
				<header class="modal__header">
					<h2 class="modal__title">Xác nhận đăng xuất</h2>
					<button class="modal__close" type="button" data-modal-close aria-label="Đóng">
						<?= get_icon('x', ['aria-hidden' => 'true']); ?>
					</button>
				</header>
				<section class="modal__body">
					<p>Bạn có chắc chắn muốn đăng xuất khỏi hệ thống?</p>
				</section>
				<footer class="modal__footer">
					<button class="btn btn-secondary" type="button" data-modal-close>Hủy</button>
					<button class="btn btn-danger" type="button" data-modal-confirm>Đăng xuất</button>
				</footer>
			</div>
		</div>
	<?php endif; ?>
</aside>

