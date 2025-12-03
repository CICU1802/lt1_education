document.addEventListener('DOMContentLoaded', () => {
    const context = window.ADMIN_USERS_CONTEXT || {};
    const modal = document.getElementById('user-modal');
    const deleteModal = document.getElementById('user-delete-modal');
    if (!modal) {
        return;
    }

    const body = document.body;
    const form = modal.querySelector('#admin-user-form');
    const submitButton = modal.querySelector('[data-submit-label]');
    const titleEl = modal.querySelector('[data-modal-title]');
    const passwordHint = modal.querySelector('[data-password-hint]');
    const passwordHelper = modal.querySelector('[data-helper-for="password"]');

    const errorFields = new Map();
    modal.querySelectorAll('[data-error-for]').forEach((element) => {
        errorFields.set(element.getAttribute('data-error-for'), element);
    });

    const fieldElements = new Map();
    form.querySelectorAll('[data-field]').forEach((element) => {
        fieldElements.set(element.getAttribute('data-field'), element);
    });

    const defaultRole = (context.filters && context.filters.role) || 'teacher';
    const createAction = form.getAttribute('data-create-action');
    const updateAction = form.getAttribute('data-update-action');
    const roleOptions = context.roleOptions || {};

    let activeMode = 'create';
    let lastFocusedElement = null;
    let pendingDeleteForm = null;

    const setAria = (element, shouldOpen) => {
        element.setAttribute('aria-hidden', shouldOpen ? 'false' : 'true');
        element.classList.toggle('is-visible', shouldOpen);
        element.classList.toggle('is-open', shouldOpen);
    };

    const focusFirstInput = () => {
        const firstInput = form.querySelector('input:not([type="hidden"]), select, textarea');
        if (firstInput instanceof HTMLElement) {
            firstInput.focus();
        }
    };

    const applyErrors = (errors = {}) => {
        errorFields.forEach((element, field) => {
            const message = errors[field] || '';
            element.textContent = message;
            if (message) {
                element.classList.add('is-visible');
            } else {
                element.classList.remove('is-visible');
            }
        });
    };

    const clearForm = () => {
        fieldElements.forEach((element) => {
            if (element instanceof HTMLInputElement || element instanceof HTMLTextAreaElement) {
                if (element.type === 'checkbox' || element.type === 'radio') {
                    element.checked = false;
                } else {
                    element.value = '';
                }
            } else if (element instanceof HTMLSelectElement) {
                element.selectedIndex = 0;
            }
        });
        applyErrors();
    };

    const setFieldValue = (name, value) => {
        const element = fieldElements.get(name);
        if (!element) {
            return;
        }

        if (element instanceof HTMLInputElement || element instanceof HTMLTextAreaElement) {
            element.value = value != null ? String(value) : '';
        } else if (element instanceof HTMLSelectElement) {
            element.value = value != null ? String(value) : '';
        }
    };

    const updatePasswordCopy = (mode) => {
        if (mode === 'edit') {
            if (passwordHint) {
                passwordHint.textContent = '(để trống nếu không đổi)';
            }
            if (passwordHelper) {
                passwordHelper.textContent = 'Để trống nếu giữ nguyên mật khẩu hiện tại.';
            }
        } else {
            if (passwordHint) {
                passwordHint.textContent = 'tạm thời';
            }
            if (passwordHelper) {
                passwordHelper.textContent = 'Tối thiểu 8 ký tự, người dùng nên đổi sau khi đăng nhập.';
            }
        }
    };

    const setMode = (mode) => {
        activeMode = mode === 'edit' ? 'edit' : 'create';
        form.setAttribute('action', activeMode === 'edit' ? updateAction : createAction);
        form.toggleAttribute('data-mode-edit', activeMode === 'edit');
        if (submitButton) {
            submitButton.textContent = activeMode === 'edit' ? 'Lưu thay đổi' : 'Tạo người dùng';
        }
        if (titleEl) {
            titleEl.textContent = activeMode === 'edit' ? 'Chỉnh sửa tài khoản' : 'Tạo người dùng mới';
        }
        updatePasswordCopy(activeMode);
    };

    const openModal = (mode, data = {}, errors = {}) => {
        setMode(mode);
        applyErrors(errors);

        if (mode === 'edit') {
            setFieldValue('id', data.id || '');
            setFieldValue('role', data.role || defaultRole);
            setFieldValue('full_name', data.full_name || '');
            setFieldValue('username', data.username || '');
            setFieldValue('email', data.email || '');
            setFieldValue('phone_number', data.phone_number || '');
            setFieldValue('date_of_birth', data.date_of_birth || '');
            setFieldValue('address', data.address || '');
        } else {
            clearForm();
            setFieldValue('role', data.role || defaultRole);
        }

        // Always clear password inputs for security
        setFieldValue('password', '');
        setFieldValue('password_confirmation', '');

        lastFocusedElement = document.activeElement instanceof HTMLElement ? document.activeElement : null;
        setAria(modal, true);
        body.classList.add('has-open-modal');
        focusFirstInput();
    };

    const closeModal = () => {
        setAria(modal, false);
        body.classList.remove('has-open-modal');
        if (lastFocusedElement && lastFocusedElement instanceof HTMLElement) {
            lastFocusedElement.focus();
        }
    };

    const openDeleteModal = (formElement, userName) => {
        if (!deleteModal) {
            formElement.submit();
            return;
        }
        pendingDeleteForm = formElement;
        const nameTarget = deleteModal.querySelector('[data-user-name]');
        if (nameTarget) {
            nameTarget.textContent = userName || '';
        }
        lastFocusedElement = document.activeElement instanceof HTMLElement ? document.activeElement : null;
        setAria(deleteModal, true);
        body.classList.add('has-open-modal');
        const confirmBtn = deleteModal.querySelector('[data-modal-confirm]');
        if (confirmBtn instanceof HTMLElement) {
            confirmBtn.focus();
        }
    };

    const closeDeleteModal = () => {
        if (!deleteModal) {
            return;
        }
        setAria(deleteModal, false);
        body.classList.remove('has-open-modal');
        if (lastFocusedElement && lastFocusedElement instanceof HTMLElement) {
            lastFocusedElement.focus();
        }
        pendingDeleteForm = null;
    };

    modal.querySelectorAll('[data-modal-close]').forEach((button) => {
        button.addEventListener('click', closeModal);
    });

    modal.addEventListener('click', (event) => {
        if (event.target === modal) {
            closeModal();
        }
    });

    modal.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeModal();
        }
    });

    if (deleteModal) {
        deleteModal.querySelectorAll('[data-modal-close]').forEach((button) => {
            button.addEventListener('click', closeDeleteModal);
        });

        deleteModal.addEventListener('click', (event) => {
            if (event.target === deleteModal) {
                closeDeleteModal();
            }
        });

        deleteModal.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                closeDeleteModal();
            }
        });

        const confirmButton = deleteModal.querySelector('[data-modal-confirm]');
        if (confirmButton) {
            confirmButton.addEventListener('click', () => {
                if (pendingDeleteForm) {
                    pendingDeleteForm.submit();
                }
                closeDeleteModal();
            });
        }
    }

    document.querySelectorAll('[data-modal-target="user-modal"]').forEach((trigger) => {
        trigger.addEventListener('click', () => {
            const mode = trigger.getAttribute('data-modal-mode') === 'edit' ? 'edit' : 'create';
            const role = trigger.getAttribute('data-role') || defaultRole;
            let userData = { role };
            const dataAttr = trigger.getAttribute('data-user');
            if (dataAttr) {
                try {
                    const parsed = JSON.parse(dataAttr);
                    userData = Object.assign({}, parsed, { role: parsed.role || role });
                } catch (error) {
                    console.warn('Không thể phân tích dữ liệu người dùng:', error);
                }
            }

            openModal(mode, userData);
        });
    });

    document.querySelectorAll('form[action$="admin/users/delete"]').forEach((formElement) => {
        const button = formElement.querySelector('[data-confirm-target]');
        if (!button) {
            return;
        }
        button.addEventListener('click', (event) => {
            event.preventDefault();
            const userName = button.getAttribute('data-user-name') || '';
            openDeleteModal(formElement, userName);
        });
    });

    if (context.modal && context.modal.shouldOpen) {
        const mode = context.modal.mode || 'create';
        const modalData = context.modal.old || {};
        const errors = context.modal.errors || {};
        if (mode === 'edit' && modalData.role && !roleOptions[modalData.role]) {
            modalData.role = defaultRole;
        }
        openModal(mode, modalData, errors);
    }
});
