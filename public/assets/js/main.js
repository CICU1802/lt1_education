document.addEventListener('DOMContentLoaded', () => {
	const body = document.body;
	const storedTheme = localStorage.getItem('lt1_theme');
	if (storedTheme) {
		body.setAttribute('data-theme', storedTheme);
		document.cookie = `lt1_theme=${storedTheme};path=/;max-age=31536000`;
	}

	const themeToggle = document.getElementById('theme-toggle');
	if (themeToggle) {
		themeToggle.addEventListener('click', () => {
			const current = body.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
			body.setAttribute('data-theme', current);
			localStorage.setItem('lt1_theme', current);
			document.cookie = `lt1_theme=${current};path=/;max-age=31536000`;
		});
	}

	const appShell = document.querySelector('.app-shell');
	const sidebarToggle = document.getElementById('app-sidebar-toggle');
	if (appShell && sidebarToggle) {
		sidebarToggle.addEventListener('click', () => {
			const isMobile = window.matchMedia('(max-width: 960px)').matches;
			if (isMobile) {
				appShell.classList.toggle('is-sidebar-open');
			} else {
				appShell.classList.toggle('is-sidebar-collapsed');
			}
		});
	}

	const logoutTrigger = document.querySelector('.app-sidebar__logout[data-modal-target]');
	const logoutModal = logoutTrigger ? document.getElementById(logoutTrigger.getAttribute('data-modal-target')) : null;
	if (logoutTrigger && logoutModal) {
		const confirmButton = logoutModal.querySelector('[data-modal-confirm]');
		const closeButtons = logoutModal.querySelectorAll('[data-modal-close]');
		let lastActiveElement = null;

		const openLogoutModal = () => {
			lastActiveElement = document.activeElement instanceof HTMLElement ? document.activeElement : null;
			logoutModal.classList.add('is-visible');
			logoutModal.setAttribute('aria-hidden', 'false');
			if (confirmButton instanceof HTMLElement) {
				confirmButton.focus();
			}
		};

		const closeLogoutModal = () => {
			logoutModal.classList.remove('is-visible');
			logoutModal.setAttribute('aria-hidden', 'true');
			if (lastActiveElement && lastActiveElement instanceof HTMLElement) {
				lastActiveElement.focus();
			}
		};

		logoutTrigger.addEventListener('click', (event) => {
			event.preventDefault();
			openLogoutModal();
		});

		closeButtons.forEach((button) => {
			button.addEventListener('click', closeLogoutModal);
		});

		logoutModal.addEventListener('click', (event) => {
			if (event.target === logoutModal) {
				closeLogoutModal();
			}
		});

		logoutModal.addEventListener('keydown', (event) => {
			if (event.key === 'Escape') {
				event.preventDefault();
				closeLogoutModal();
			}
		});

		if (confirmButton) {
			confirmButton.addEventListener('click', () => {
				window.location.href = logoutTrigger.getAttribute('href') || '#';
			});
		}
	}
});
