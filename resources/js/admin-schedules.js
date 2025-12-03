document.addEventListener('DOMContentLoaded', () => {
    const context = window.ADMIN_SCHEDULES_CONTEXT || {};
    const modal = document.getElementById('schedule-modal');
    const deleteModal = document.getElementById('schedule-delete-modal');

    if (!modal) {
        return;
    }

    const body = document.body;
    const form = modal.querySelector('#admin-schedule-form');
    if (!form) {
        return;
    }

    const fieldElements = new Map();
    form.querySelectorAll('[data-field]').forEach((element) => {
        const key = element.getAttribute('data-field');
        if (key) {
            fieldElements.set(key, element);
        }
    });

    const errorFields = new Map();
    modal.querySelectorAll('[data-error-for]').forEach((element) => {
        const key = element.getAttribute('data-error-for');
        if (key) {
            errorFields.set(key, element);
        }
    });

    const submitButton = modal.querySelector('[data-submit-label]');
    const titleElement = modal.querySelector('[data-modal-title]');

    const classSelect = fieldElements.get('class_id');
    const subjectSelect = fieldElements.get('subject_id');
    const teacherSelect = fieldElements.get('teacher_id');
    const daySelect = fieldElements.get('day_of_week');
    const teacherHelper = modal.querySelector('[data-teacher-helper]');

    if (!classSelect || !subjectSelect || !teacherSelect || !daySelect) {
        return;
    }

    const defaultFilters = context.filters || {};
    const defaultClass = defaultFilters.class != null ? String(defaultFilters.class) : '';
    const defaultDay = defaultFilters.day ? String(defaultFilters.day) : '';
    const defaultSearch = defaultFilters.search ? String(defaultFilters.search) : '';

    const routes = context.routes || {};
    const createAction = routes.create || form.getAttribute('action');
    const updateAction = routes.update || form.getAttribute('action');
    const optionsEndpoint = routes.options || form.getAttribute('data-options-endpoint');

    const baseOptions = context.options || {};
    const baseSubjects = Array.isArray(baseOptions.subjects) ? baseOptions.subjects : [];
    const baseTeachers = Array.isArray(baseOptions.teachers) ? baseOptions.teachers : [];

    const PLACEHOLDERS = {
        subject: '-- Chọn môn học --',
        teacher: '-- Chọn giáo viên --'
    };

    let activeMode = 'create';
    let lastFocusedElement = null;
    let pendingDeleteForm = null;
    let isLoading = false;

    const setAria = (element, shouldOpen) => {
        if (!element) {
            return;
        }
        element.setAttribute('aria-hidden', shouldOpen ? 'false' : 'true');
        element.classList.toggle('is-visible', shouldOpen);
        element.classList.toggle('is-open', shouldOpen);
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
        const stringValue = value != null ? String(value) : '';

        if (element instanceof HTMLInputElement || element instanceof HTMLTextAreaElement) {
            element.value = stringValue;
        } else if (element instanceof HTMLSelectElement) {
            element.value = stringValue;
        }
    };

    const buildPlaceholderOption = (text) => {
        const option = document.createElement('option');
        option.value = '';
        option.textContent = text;
        option.disabled = true;
        return option;
    };

    const populateSelect = (select, options, placeholderText, preferredValue) => {
        if (!select) {
            return;
        }

        const previousValue = preferredValue != null ? String(preferredValue) : select.value || '';
        const fragment = document.createDocumentFragment();
        const placeholder = buildPlaceholderOption(placeholderText);
        fragment.appendChild(placeholder);

        let hasSelection = false;

        (Array.isArray(options) ? options : []).forEach((optionData) => {
            if (!optionData) {
                return;
            }
            const option = document.createElement('option');
            option.value = String(optionData.id);
            option.textContent = optionData.label || optionData.name || optionData.title || String(optionData.id);
            if (!hasSelection && option.value === String(previousValue)) {
                option.selected = true;
                placeholder.selected = false;
                hasSelection = true;
            }
            fragment.appendChild(option);
        });

        select.innerHTML = '';
        select.appendChild(fragment);

        if (!hasSelection) {
            placeholder.selected = true;
        }
    };

    const setTeacherHelperState = (state) => {
        if (!teacherHelper) {
            return;
        }
        if (state === 'missing') {
            teacherHelper.textContent = 'Chưa tìm thấy giáo viên phù hợp cho lựa chọn hiện tại. Vui lòng kiểm tra lại bộ lọc hoặc phân công giáo viên trong module phân công.';
            teacherHelper.classList.add('form-helper--error');
        } else {
            teacherHelper.textContent = 'Danh sách ưu tiên giáo viên đã được phân công cho lớp/môn tương ứng.';
            teacherHelper.classList.remove('form-helper--error');
        }
    };

    const setLoadingState = (state) => {
        isLoading = state;
        [subjectSelect, teacherSelect].forEach((select) => {
            if (!select) {
                return;
            }
            if (state) {
                select.dataset.previousDisabled = select.disabled ? 'true' : 'false';
                select.disabled = true;
            } else {
                const wasDisabled = select.dataset.previousDisabled === 'true';
                select.disabled = wasDisabled;
                delete select.dataset.previousDisabled;
            }
        });
    };

    const applyOptions = (subjects, subjectValue, teachers, teacherValue) => {
        populateSelect(subjectSelect, subjects, PLACEHOLDERS.subject, subjectValue);
        populateSelect(teacherSelect, teachers, PLACEHOLDERS.teacher, teacherValue);

        const hasSubjects = Array.isArray(subjects) && subjects.length > 0;
        const hasTeachers = Array.isArray(teachers) && teachers.length > 0;

        subjectSelect.disabled = !hasSubjects;
        teacherSelect.disabled = !hasTeachers;

        const shouldWarnTeachers = Boolean(classSelect.value && !hasTeachers);
        setTeacherHelperState(shouldWarnTeachers ? 'missing' : 'default');
    };

    const fetchOptions = async (endpoint, classValue, subjectValue) => {
        if (!endpoint) {
            return { subjects: [], teachers: [] };
        }

        const params = new URLSearchParams();
        if (classValue) {
            params.append('class_id', classValue);
        }
        if (subjectValue) {
            params.append('subject_id', subjectValue);
        }

        const requestUrl = params.toString() ? `${endpoint}?${params.toString()}` : endpoint;
        const response = await fetch(requestUrl, {
            method: 'GET',
            headers: { 'Accept': 'application/json' },
            credentials: 'same-origin'
        });

        if (!response.ok) {
            throw new Error(`Request failed with status ${response.status}`);
        }

        const payload = await response.json();
        if (!payload || payload.success === false) {
            throw new Error(payload && payload.message ? payload.message : 'Không thể tải dữ liệu.');
        }

        return {
            subjects: Array.isArray(payload.subjects) ? payload.subjects : [],
            teachers: Array.isArray(payload.teachers) ? payload.teachers : []
        };
    };

    const refreshOptions = async ({ classId, subjectId, teacherId }) => {
        const classValue = classId ? String(classId) : '';
        const subjectValue = subjectId ? String(subjectId) : '';
        const teacherValue = teacherId ? String(teacherId) : '';

        if (!classValue) {
            applyOptions([], '', [], '');
            return;
        }

        if (!optionsEndpoint) {
            return;
        }

        try {
            setLoadingState(true);
            const data = await fetchOptions(optionsEndpoint, classValue, subjectValue);
            const subjects = Array.isArray(data.subjects) ? data.subjects : [];
            const teachers = Array.isArray(data.teachers) ? data.teachers : [];
            applyOptions(subjects, subjectValue, teachers, teacherValue);
        } catch (error) {
            console.error('Không thể cập nhật dữ liệu thời khóa biểu:', error);
            setTeacherHelperState('missing');
        } finally {
            setLoadingState(false);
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
                element.value = '';
            }
        });

        applyErrors();

        setFieldValue('id', '');
        setFieldValue('class_id', defaultClass);
        setFieldValue('subject_id', '');
        setFieldValue('teacher_id', '');
        setFieldValue('day_of_week', defaultDay);
        setFieldValue('start_time', '');
        setFieldValue('end_time', '');
        setFieldValue('redirect_class', defaultClass);
        setFieldValue('redirect_day', defaultDay);
        setFieldValue('redirect_search', defaultSearch);

        applyOptions([], '', [], '');
        setTeacherHelperState('default');
    };

    const setMode = (mode) => {
        activeMode = mode === 'edit' ? 'edit' : 'create';
        form.setAttribute('action', activeMode === 'edit' ? updateAction : createAction);
        if (submitButton) {
            submitButton.textContent = activeMode === 'edit' ? 'Lưu thay đổi' : 'Tạo lịch học';
        }
        if (titleElement) {
            titleElement.textContent = activeMode === 'edit' ? 'Chỉnh sửa lịch học' : 'Thêm lịch học mới';
        }
    };

    const focusFirstField = () => {
        const focusTarget = form.querySelector('select, input:not([type="hidden"])');
        if (focusTarget instanceof HTMLElement) {
            focusTarget.focus();
        }
    };

    const openModal = (mode, data = {}, errors = {}, optionsSnapshot = null) => {
        const scheduleData = data || {};
        const snapshot = optionsSnapshot && typeof optionsSnapshot === 'object' ? optionsSnapshot : baseOptions;
        const snapshotSubjects = Array.isArray(snapshot.subjects) ? snapshot.subjects : baseSubjects;
        const snapshotTeachers = Array.isArray(snapshot.teachers) ? snapshot.teachers : baseTeachers;

        setMode(mode);
        applyErrors(errors || {});
        clearForm();

        const classValue = scheduleData.class_id != null && scheduleData.class_id !== '' ? String(scheduleData.class_id) : defaultClass;
        const subjectValue = scheduleData.subject_id != null && scheduleData.subject_id !== '' ? String(scheduleData.subject_id) : '';
        const teacherValue = scheduleData.teacher_id != null && scheduleData.teacher_id !== '' ? String(scheduleData.teacher_id) : '';
        const dayValue = scheduleData.day_of_week != null && scheduleData.day_of_week !== '' ? String(scheduleData.day_of_week) : (defaultDay || '');

        setFieldValue('class_id', classValue);
        setFieldValue('subject_id', subjectValue);
        setFieldValue('teacher_id', teacherValue);
        setFieldValue('day_of_week', dayValue);
        setFieldValue('start_time', scheduleData.start_time || '');
        setFieldValue('end_time', scheduleData.end_time || '');
        setFieldValue('redirect_class', defaultClass);
        setFieldValue('redirect_day', defaultDay);
        setFieldValue('redirect_search', defaultSearch);

        if (activeMode === 'edit') {
            setFieldValue('id', scheduleData.id || '');
        }

        applyOptions(snapshotSubjects, subjectValue, snapshotTeachers, teacherValue);

        lastFocusedElement = document.activeElement instanceof HTMLElement ? document.activeElement : null;
        setAria(modal, true);
        body.classList.add('has-open-modal');
        focusFirstField();

        window.setTimeout(() => {
            if (classValue) {
                refreshOptions({
                    classId: classValue,
                    subjectId: subjectValue,
                    teacherId: teacherValue,
                });
            }
        }, 0);
    };

    const closeModal = () => {
        setAria(modal, false);
        body.classList.remove('has-open-modal');
        if (lastFocusedElement && lastFocusedElement instanceof HTMLElement) {
            lastFocusedElement.focus();
        }
    };

    const openDeleteModal = (formElement, label) => {
        if (!deleteModal) {
            formElement.submit();
            return;
        }

        pendingDeleteForm = formElement;
        const labelTarget = deleteModal.querySelector('[data-schedule-label]');
        if (labelTarget) {
            labelTarget.textContent = label || '';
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

    classSelect.addEventListener('change', () => {
        setFieldValue('subject_id', '');
        setFieldValue('teacher_id', '');
        applyOptions([], '', [], '');
        setTeacherHelperState('default');
        if (classSelect.value) {
            refreshOptions({
                classId: classSelect.value,
                subjectId: '',
                teacherId: '',
            });
        }
    });

    subjectSelect.addEventListener('change', () => {
        setFieldValue('teacher_id', '');
        setTeacherHelperState('default');
        if (classSelect.value) {
            refreshOptions({
                classId: classSelect.value,
                subjectId: subjectSelect.value,
                teacherId: '',
            });
        }
    });

    document.querySelectorAll('[data-modal-target="schedule-modal"]').forEach((trigger) => {
        trigger.addEventListener('click', () => {
            const mode = trigger.getAttribute('data-modal-mode') === 'edit' ? 'edit' : 'create';
            let scheduleData = {};
            const dataAttr = trigger.getAttribute('data-schedule');
            if (dataAttr) {
                try {
                    const parsed = JSON.parse(dataAttr);
                    if (parsed && typeof parsed === 'object') {
                        scheduleData = parsed;
                    }
                } catch (error) {
                    console.warn('Không thể phân tích dữ liệu lịch học:', error);
                }
            }

            if (mode === 'create') {
                scheduleData.class_id = scheduleData.class_id ?? defaultClass;
                scheduleData.day_of_week = scheduleData.day_of_week ?? defaultDay;
            }

            openModal(mode, scheduleData, {}, {});
        });
    });

    document.querySelectorAll('[data-confirm-target="schedule-delete-modal"]').forEach((button) => {
        button.addEventListener('click', (event) => {
            event.preventDefault();
            const formElement = button.closest('form');
            if (!formElement) {
                return;
            }
            const label = button.getAttribute('data-schedule-label') || '';
            openDeleteModal(formElement, label);
        });
    });

    const modalContext = context.modal || {};
    if (modalContext.shouldOpen) {
        const modalData = modalContext.old && typeof modalContext.old === 'object' ? modalContext.old : {};
        const modalErrors = modalContext.errors && typeof modalContext.errors === 'object' ? modalContext.errors : {};
        const modalOptions = modalContext.options && typeof modalContext.options === 'object' ? modalContext.options : {};
        openModal(modalContext.mode || 'create', modalData, modalErrors, modalOptions);
    }
});
