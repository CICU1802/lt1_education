'use strict';

(function () {
	const formatErrorMessage = (input) => {
		if (input instanceof Error && typeof input.message === 'string') {
			return input.message || 'Đã xảy ra lỗi chưa xác định.';
		}

		if (typeof input === 'string' && input.trim() !== '') {
			return input;
		}

		return 'Đã xảy ra lỗi chưa xác định.';
	};

	document.addEventListener('DOMContentLoaded', () => {
		const modal = document.getElementById('admin-announcement-modal');
		const trigger = document.getElementById('announcement-manager-trigger');
		if (!modal || !trigger) {
			return;
		}

		const listEndpoint = modal.getAttribute('data-list-endpoint');
		const baseEndpoint = modal.getAttribute('data-base-endpoint') || listEndpoint;
		const listContainer = modal.querySelector('[data-announcement-list]');
		const emptyState = modal.querySelector('[data-announcement-empty]');
		const loadingState = modal.querySelector('[data-announcement-loading]');
		const refreshButton = modal.querySelector('[data-announcement-refresh]');
		const form = document.getElementById('admin-announcement-form');
		const formTitle = modal.querySelector('[data-announcement-form-title]');
		const feedback = modal.querySelector('[data-announcement-feedback]');
		const submitButton = form ? form.querySelector('[data-submit-label]') : null;
		const resetButton = modal.querySelector('[data-reset-form]');
		const announcementIdInput = document.getElementById('announcement-id');
		const titleInput = document.getElementById('announcement-title');
		const targetSelect = document.getElementById('announcement-target');
		const contentInput = document.getElementById('announcement-content');
		const body = document.body;

		if (!listEndpoint || !baseEndpoint || !listContainer || !form || !formTitle || !submitButton || !announcementIdInput || !titleInput || !targetSelect || !contentInput) {
			return;
		}

		let announcements = [];
		let isFetching = false;
		let editingId = null;
		let lastActiveElement = null;

		const csrfTokenMeta = document.querySelector('meta[name="csrf-token"]');
		const csrfToken = csrfTokenMeta ? csrfTokenMeta.getAttribute('content') : '';
		const defaultHeaders = {
			'Accept': 'application/json',
			'Content-Type': 'application/json',
			'X-Requested-With': 'XMLHttpRequest',
		};

		if (csrfToken) {
			defaultHeaders['X-CSRF-TOKEN'] = csrfToken;
		}

		const clearFeedback = () => {
			if (feedback) {
				feedback.textContent = '';
				feedback.classList.remove('is-error', 'is-success');
			}
		};

		const showFeedback = (message, isError = false) => {
			if (!feedback) {
				return;
			}

			feedback.textContent = message;
			feedback.classList.toggle('is-error', isError);
			feedback.classList.toggle('is-success', !isError);
		};

		const setFormLoading = (state) => {
			submitButton.disabled = state;
			submitButton.textContent = editingId ? (state ? 'Đang lưu…' : 'Cập nhật thông báo') : (state ? 'Đang tạo…' : 'Lưu thông báo');
		};

		const clearErrors = () => {
			modal.querySelectorAll('[data-error-for]').forEach((element) => {
				element.textContent = '';
			});
		};

		const applyErrors = (errors) => {
			if (!errors || typeof errors !== 'object') {
				return;
			}

			Object.keys(errors).forEach((key) => {
				const target = modal.querySelector(`[data-error-for="${key}"]`);
				if (target) {
					target.textContent = Array.isArray(errors[key]) ? errors[key].join(', ') : String(errors[key]);
				}
			});
		};

		const closeModal = () => {
			modal.classList.remove('is-visible');
			modal.setAttribute('aria-hidden', 'true');
			body.classList.remove('has-open-modal');
			trigger.setAttribute('aria-expanded', 'false');
			document.removeEventListener('keydown', handleKeydown);

			if (lastActiveElement instanceof HTMLElement) {
				lastActiveElement.focus();
			}
		};

		const handleKeydown = (event) => {
			if (event.key === 'Escape' && modal.classList.contains('is-visible')) {
				event.preventDefault();
				closeModal();
			}
		};

		const openModal = () => {
			lastActiveElement = document.activeElement;
			modal.classList.add('is-visible');
			modal.setAttribute('aria-hidden', 'false');
			body.classList.add('has-open-modal');
			trigger.setAttribute('aria-expanded', 'true');
			document.addEventListener('keydown', handleKeydown);

			if (titleInput) {
				titleInput.focus();
			}

			if (!isFetching && announcements.length === 0) {
				void fetchAnnouncements();
			}
		};

		const renderEmptyState = () => {
			if (!emptyState) {
				return;
			}

			emptyState.hidden = announcements.length > 0;
		};

		const createActionButton = (label, variant) => {
			const button = document.createElement('button');
			button.type = 'button';
			button.className = `btn ${variant} btn-sm`;
			button.textContent = label;
			return button;
		};

		const renderList = () => {
			listContainer.innerHTML = '';

			if (announcements.length === 0) {
				renderEmptyState();
				return;
			}

			renderEmptyState();

			const fragment = document.createDocumentFragment();

			announcements.forEach((item) => {
				const card = document.createElement('article');
				card.className = 'notification-card';
				card.dataset.id = String(item.id);

				const header = document.createElement('div');
				header.className = 'notification-card__header';

				const titleStack = document.createElement('div');
				const title = document.createElement('h5');
				title.textContent = item.title || '—';
				title.className = 'card__title';
				titleStack.appendChild(title);

				const meta = document.createElement('p');
				meta.className = 'notification-card__meta';

				const roleTag = document.createElement('span');
				roleTag.className = 'notification-role-tag';
				roleTag.dataset.role = item.target_role || 'ALL';
				roleTag.textContent = item.target_label || 'Toàn trường';
				meta.appendChild(roleTag);

				const author = document.createElement('span');
				author.textContent = item.author_name ? `Người gửi: ${item.author_name}` : 'Hệ thống';
				meta.appendChild(author);

				const created = document.createElement('span');
				created.textContent = item.created_at_label || '';
				meta.appendChild(created);

				titleStack.appendChild(meta);
				header.appendChild(titleStack);

				const actions = document.createElement('div');
				actions.className = 'notification-card__actions';

				const editButton = createActionButton('Sửa', 'btn-ghost');
				editButton.addEventListener('click', () => startEdit(item));
				actions.appendChild(editButton);

				const deleteButton = createActionButton('Xoá', 'btn-danger');
				deleteButton.addEventListener('click', () => handleDelete(item.id));
				actions.appendChild(deleteButton);

				header.appendChild(actions);

				const content = document.createElement('p');
				content.className = 'notification-card__content';
				content.textContent = item.content || '';

				card.appendChild(header);
				card.appendChild(content);
				fragment.appendChild(card);
			});

			listContainer.appendChild(fragment);
		};

		const setListLoading = (state) => {
			if (!loadingState) {
				return;
			}

			loadingState.hidden = !state;
			listContainer.setAttribute('aria-busy', state ? 'true' : 'false');
		};

		const sortAnnouncements = () => {
			announcements.sort((a, b) => {
				const aTime = Date.parse(a.created_at || '') || 0;
				const bTime = Date.parse(b.created_at || '') || 0;
				return bTime - aTime;
			});
		};

		const upsertAnnouncement = (item) => {
			if (!item || typeof item !== 'object') {
				return;
			}

			const index = announcements.findIndex((announcement) => announcement.id === item.id);
			if (index >= 0) {
				announcements[index] = item;
			} else {
				announcements.unshift(item);
			}

			sortAnnouncements();
			renderList();
		};

		const removeAnnouncement = (id) => {
			announcements = announcements.filter((item) => item.id !== id);
			renderList();
		};

		const fetchAnnouncements = async () => {
			if (isFetching) {
				return;
			}

			isFetching = true;
			setListLoading(true);
			clearFeedback();

			try {
				const response = await fetch(`${listEndpoint}?page=1&limit=20`, {
					method: 'GET',
					headers: defaultHeaders,
					credentials: 'same-origin',
				});

				const payload = await response.json();
				if (!response.ok || !payload.success) {
					throw new Error(payload.message || 'Không thể tải danh sách thông báo.');
				}

				const data = payload.data || {};
				announcements = Array.isArray(data.announcements) ? data.announcements : [];
				sortAnnouncements();
				renderList();
			} catch (error) {
				showFeedback(formatErrorMessage(error), true);
			} finally {
				isFetching = false;
				setListLoading(false);
			}
		};

		const resetForm = () => {
			clearErrors();
			clearFeedback();
			form.reset();
			if (announcementIdInput) {
				announcementIdInput.value = '';
			}
			if (targetSelect) {
				targetSelect.value = 'ALL';
			}
			editingId = null;
			formTitle.textContent = 'Tạo thông báo mới';
			submitButton.textContent = 'Lưu thông báo';
		};

		const startEdit = (item) => {
			if (!item) {
				return;
			}

			clearErrors();
			clearFeedback();
			editingId = item.id;
			formTitle.textContent = 'Chỉnh sửa thông báo';
			submitButton.textContent = 'Cập nhật thông báo';
			announcementIdInput.value = String(item.id);
			titleInput.value = item.title || '';
			targetSelect.value = item.target_role || 'ALL';
			contentInput.value = item.content || '';

			if (titleInput) {
				titleInput.focus();
			}
		};

		const buildPayload = () => ({
			id: editingId,
			title: titleInput.value.trim(),
			target_role: targetSelect.value,
			content: contentInput.value.trim(),
		});

		const handleDelete = async (id) => {
			if (!id || !baseEndpoint) {
				return;
			}

			const confirmDelete = window.confirm('Bạn có chắc chắn muốn xoá thông báo này?');
			if (!confirmDelete) {
				return;
			}

			clearFeedback();
			try {
				const response = await fetch(`${baseEndpoint}/${id}`, {
					method: 'DELETE',
					headers: defaultHeaders,
					credentials: 'same-origin',
				});

				const payload = await response.json();
				if (!response.ok || !payload.success) {
					throw new Error(payload.message || 'Không thể xoá thông báo.');
				}

				removeAnnouncement(id);
				showFeedback('Đã xoá thông báo.', false);
				if (editingId === id) {
					resetForm();
				}
			} catch (error) {
				showFeedback(formatErrorMessage(error), true);
			}
		};

		form.addEventListener('submit', async (event) => {
			event.preventDefault();
			if (!baseEndpoint) {
				return;
			}

			clearErrors();
			clearFeedback();
			setFormLoading(true);

			const payload = buildPayload();
			const method = editingId ? 'PUT' : 'POST';
			const endpoint = editingId ? `${baseEndpoint}/${editingId}` : baseEndpoint;

			try {
				const response = await fetch(endpoint, {
					method,
					credentials: 'same-origin',
					headers: defaultHeaders,
					body: JSON.stringify(payload),
				});

				const responseBody = await response.json();
				if (!response.ok || !responseBody.success) {
					applyErrors(responseBody.errors || {});
					throw new Error(responseBody.message || 'Không thể lưu thông báo.');
				}

				const announcement = responseBody.data ? responseBody.data.announcement : null;
				upsertAnnouncement(announcement);
				showFeedback(editingId ? 'Đã cập nhật thông báo.' : 'Đã tạo thông báo mới.', false);
				resetForm();
			} catch (error) {
				showFeedback(formatErrorMessage(error), true);
			} finally {
				setFormLoading(false);
			}
		});

		if (resetButton) {
			resetButton.addEventListener('click', (event) => {
				event.preventDefault();
				resetForm();
			});
		}

		trigger.addEventListener('click', (event) => {
			event.preventDefault();
			if (modal.classList.contains('is-visible')) {
				closeModal();
			} else {
				openModal();
			}
		});

		modal.addEventListener('click', (event) => {
			if (event.target === modal) {
				closeModal();
			}
		});

		modal.querySelectorAll('[data-modal-close]').forEach((button) => {
			button.addEventListener('click', closeModal);
		});

		if (refreshButton) {
			refreshButton.addEventListener('click', () => {
				void fetchAnnouncements();
			});
		}
	});
})();
