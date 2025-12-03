document.addEventListener('DOMContentLoaded', () => {
    const context = window.ADMIN_CLASSES_CONTEXT || {};
    const modal = document.getElementById('class-modal');
    const deleteModal = document.getElementById('class-delete-modal');

    if (!modal) {
        return;
    }

    const body = document.body;
    const form = modal.querySelector('#admin-class-form');
    const submitButton = modal.querySelector('[data-submit-label]');
    const titleElement = modal.querySelector('[data-modal-title]');

    const fieldElements = new Map();
    form.querySelectorAll('[data-field]').forEach((element) => {
        fieldElements.set(element.getAttribute('data-field'), element);
    });

    const errorFields = new Map();
    modal.querySelectorAll('[data-error-for]').forEach((element) => {
        errorFields.set(element.getAttribute('data-error-for'), element);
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

    const focusFirstField = () => {
        const firstInput = form.querySelector('input:not([type="hidden"]), select, textarea');
        if (firstInput instanceof HTMLElement) {
            firstInput.focus();
        }
    };

    const applyErrors = (errors = {}) => {
        errorFields.forEach((element, field) => {
            const message = errors[field] || '';
            element.textContent = message;
            element.classList.toggle('is-visible', Boolean(message));
        });
    };

    const setFieldValue = (name, value) => {
        const element = fieldElements.get(name);
        if (!element) {
            return;
        }

        if (element instanceof HTMLInputElement || element instanceof HTMLTextAreaElement) {
            if (element.type === 'hidden') {
                element.value = value != null ? String(value) : element.value;
            } else {
                element.value = value != null ? String(value) : '';
            }
        } else if (element instanceof HTMLSelectElement) {
            element.value = value != null ? String(value) : '';
        }
    };

    const clearForm = () => {
        fieldElements.forEach((element) => {
            if (element instanceof HTMLInputElement || element instanceof HTMLTextAreaElement) {
                if (element.type === 'hidden') {
                    return;
                }
                element.value = '';
            } else if (element instanceof HTMLSelectElement) {
                element.selectedIndex = 0;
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
        if (submitButton) {
            submitButton.textContent = activeMode === 'edit' ? 'Lưu thay đổi' : 'Tạo lớp học';
        }
        if (titleElement) {
            titleElement.textContent = activeMode === 'edit' ? 'Chỉnh sửa lớp học' : 'Thêm lớp học mới';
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

        setFieldValue('name', data.name || '');
        const gradeValue = data.grade || (defaultGrade !== 'all' ? defaultGrade : '');
        setFieldValue('grade', gradeValue || '');
        setFieldValue('homeroom_teacher_id', data.homeroom_teacher_id || '');

        setFieldValue('redirect_grade', defaultGrade || 'all');
        setFieldValue('redirect_search', defaultSearch || '');
        setFieldValue('redirect_page', defaultPage || 1);

        lastFocusedElement = document.activeElement instanceof HTMLElement ? document.activeElement : null;
        setAria(modal, true);
        body.classList.add('has-open-modal');
        focusFirstField();
    };

    const closeModal = () => {
        setAria(modal, false);
        body.classList.remove('has-open-modal');
        if (lastFocusedElement && lastFocusedElement instanceof HTMLElement) {
            lastFocusedElement.focus();
        }
    };

    const openDeleteModal = (formElement, className) => {
        if (!deleteModal) {
            formElement.submit();
            return;
        }

        pendingDeleteForm = formElement;
        const target = deleteModal.querySelector('[data-class-name]');
        if (target) {
            target.textContent = className || '';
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

    document.querySelectorAll('[data-modal-target="class-modal"]').forEach((trigger) => {
        trigger.addEventListener('click', () => {
            const mode = trigger.getAttribute('data-modal-mode') === 'edit' ? 'edit' : 'create';
            let classData = {};
            const dataAttr = trigger.getAttribute('data-class');
            if (dataAttr) {
                try {
                    const parsed = JSON.parse(dataAttr);
                    classData = parsed || {};
                } catch (error) {
                    console.warn('Không thể phân tích dữ liệu lớp học:', error);
                }
            }
            openModal(mode, classData);
        });
    });

    document.querySelectorAll('form[action$="admin/classes/delete"]').forEach((formElement) => {
        const button = formElement.querySelector('[data-confirm-target]');
        if (!button) {
            return;
        }
        button.addEventListener('click', (event) => {
            event.preventDefault();
            const className = button.getAttribute('data-class-name') || '';
            openDeleteModal(formElement, className);
        });
    });

    if (context.modal && context.modal.shouldOpen) {
        const mode = context.modal.mode || 'create';
        const modalData = context.modal.old || {};
        const errors = context.modal.errors || {};
        openModal(mode, modalData, errors);
    }
});
