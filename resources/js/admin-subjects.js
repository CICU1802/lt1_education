document.addEventListener('DOMContentLoaded', () => {
    const context = window.ADMIN_SUBJECTS_CONTEXT || {};
    const modal = document.getElementById('subject-modal');
    const deleteModal = document.getElementById('subject-delete-modal');
    if (!modal) {
        return;
    }

    const body = document.body;
    const form = modal.querySelector('#admin-subject-form');
    const submitButton = modal.querySelector('[data-submit-label]');
    const titleEl = modal.querySelector('[data-modal-title]');

    const errorFields = new Map();
    modal.querySelectorAll('[data-error-for]').forEach((element) => {
        errorFields.set(element.getAttribute('data-error-for'), element);
    });

    const fieldElements = new Map();
    form.querySelectorAll('[data-field]').forEach((element) => {
        fieldElements.set(element.getAttribute('data-field'), element);
    });

    const defaultGrade = (context.filters && context.filters.grade) || 'all';
    const defaultSearch = (context.filters && context.filters.search) || '';
    const defaultPage = (context.pagination && context.pagination.page) || 1;
    const createAction = form.getAttribute('data-create-action');
    const updateAction = form.getAttribute('data-update-action');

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

    const resetSelect = (selectElement) => {
        if (!(selectElement instanceof HTMLSelectElement)) {
            return;
        }
        Array.from(selectElement.options).forEach((option) => {
            option.selected = false;
        });
    };

    const setFieldValue = (name, value) => {
        const element = fieldElements.get(name);
        if (!element) {
            return;
        }

        if (element instanceof HTMLInputElement || element instanceof HTMLTextAreaElement) {
            if (Array.isArray(value)) {
                element.value = value.length > 0 ? String(value[0]) : '';
            } else {
                element.value = value != null ? String(value) : '';
            }
        } else if (element instanceof HTMLSelectElement) {
            if (element.multiple) {
                const values = Array.isArray(value) ? value.map((item) => String(item)) : value != null ? [String(value)] : [];
                Array.from(element.options).forEach((option) => {
                    option.selected = values.includes(option.value);
                });
            } else {
                element.value = value != null ? String(value) : '';
            }
        }
    };

    const clearForm = () => {
        fieldElements.forEach((element, name) => {
            if (element instanceof HTMLInputElement || element instanceof HTMLTextAreaElement) {
                if (element.type === 'hidden') {
                    return;
                }
                element.value = '';
            } else if (element instanceof HTMLSelectElement) {
                if (element.multiple) {
                    resetSelect(element);
                } else {
                    element.selectedIndex = 0;
                }
            }
        });
        applyErrors();
        const gradeValue = defaultGrade !== 'all' ? defaultGrade : '';
        setFieldValue('grade', gradeValue);
        setFieldValue('redirect_grade', defaultGrade || 'all');
        setFieldValue('redirect_search', defaultSearch || '');
        setFieldValue('redirect_page', defaultPage || 1);
    };

    const setMode = (mode) => {
        activeMode = mode === 'edit' ? 'edit' : 'create';
        form.setAttribute('action', activeMode === 'edit' ? updateAction : createAction);
        form.toggleAttribute('data-mode-edit', activeMode === 'edit');
        if (submitButton) {
            submitButton.textContent = activeMode === 'edit' ? 'Lưu thay đổi' : 'Tạo môn học';
        }
        if (titleEl) {
            titleEl.textContent = activeMode === 'edit' ? 'Chỉnh sửa môn học' : 'Thêm môn học mới';
        }
    };

    const openModal = (mode, data = {}, errors = {}) => {
        setMode(mode);
        applyErrors(errors);

        clearForm();

        if (mode === 'edit') {
            setFieldValue('id', data.id || '');
        } else {
            setFieldValue('id', '');
        }

        const gradeValue = data.grade || (defaultGrade !== 'all' ? defaultGrade : '');
        setFieldValue('name', data.name || '');
        setFieldValue('grade', gradeValue || '');
        setFieldValue('teacher_ids', Array.isArray(data.teacher_ids) ? data.teacher_ids : []);

        setFieldValue('redirect_grade', defaultGrade || 'all');
        setFieldValue('redirect_search', defaultSearch || '');
        setFieldValue('redirect_page', defaultPage || 1);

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

    const openDeleteModal = (formElement, subjectName) => {
        if (!deleteModal) {
            formElement.submit();
            return;
        }
        pendingDeleteForm = formElement;
        const nameTarget = deleteModal.querySelector('[data-subject-name]');
        if (nameTarget) {
            nameTarget.textContent = subjectName || '';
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

    document.querySelectorAll('[data-modal-target="subject-modal"]').forEach((trigger) => {
        trigger.addEventListener('click', () => {
            const mode = trigger.getAttribute('data-modal-mode') === 'edit' ? 'edit' : 'create';
            let subjectData = {};
            const dataAttr = trigger.getAttribute('data-subject');
            if (dataAttr) {
                try {
                    const parsed = JSON.parse(dataAttr);
                    subjectData = parsed || {};
                } catch (error) {
                    console.warn('Không thể phân tích dữ liệu môn học:', error);
                }
            }
            openModal(mode, subjectData);
        });
    });

    document.querySelectorAll('form[action$="admin/subjects/delete"]').forEach((formElement) => {
        const button = formElement.querySelector('[data-confirm-target]');
        if (!button) {
            return;
        }
        button.addEventListener('click', (event) => {
            event.preventDefault();
            const subjectName = button.getAttribute('data-subject-name') || '';
            openDeleteModal(formElement, subjectName);
        });
    });

    if (context.modal && context.modal.shouldOpen) {
        const mode = context.modal.mode || 'create';
        const modalData = context.modal.old || {};
        const errors = context.modal.errors || {};
        openModal(mode, modalData, errors);
    }
});
