/**
 * Teacher Grades Management - Modern Modal System
 */
document.addEventListener('DOMContentLoaded', () => {
    const modal = document.getElementById('grade-column-modal');
    if (!modal) {
        return;
    }

    const form = modal.querySelector('#grade-column-form');
    const columnIdInput = form.querySelector('input[name="column_id"]');
    const subjectSelect = form.querySelector('select[name="subject_id"]');
    const nameInput = form.querySelector('input[name="column_name"]');
    const weightInput = form.querySelector('input[name="weight"]');
    const modalTitle = modal.querySelector('.modal__title');
    const modalSubtitle = modal.querySelector('.modal__subtitle');
    const submitBtn = modal.querySelector('button[type="submit"]');
    const submitBtnText = submitBtn?.querySelector('.btn__text');

    /**
     * Reset form to default state
     */
    const resetForm = () => {
        form.reset();
        columnIdInput.value = '';
        if (subjectSelect) {
            subjectSelect.value = '';
        }
        nameInput.value = '';
        weightInput.value = '1';
        
        // Remove error states
        const errorAlerts = modal.querySelectorAll('.alert--danger');
        errorAlerts.forEach(alert => alert.remove());
        
        // Remove error classes
        const errorInputs = modal.querySelectorAll('.form-input.is-invalid');
        errorInputs.forEach(input => input.classList.remove('is-invalid'));
    };

    /**
     * Apply column data to form fields
     */
    const applyColumnValues = (column) => {
        if (!column) {
            return;
        }

        if ('subject_id' in column && subjectSelect) {
            subjectSelect.value = column.subject_id ? String(column.subject_id) : '';
        }
        if ('name' in column) {
            nameInput.value = column.name || '';
        }
        if ('weight' in column && column.weight !== undefined && column.weight !== null) {
            weightInput.value = column.weight;
        }
    };

    /**
     * Open modal in create or edit mode
     */
    const openModal = (column, mode = 'create') => {
        const isEdit = mode === 'edit';
        const createAction = form.dataset.createAction || form.getAttribute('action');
        const updateAction = form.dataset.updateAction || createAction;

        resetForm();

        if (isEdit) {
            // Edit mode
            form.action = updateAction;
            columnIdInput.value = column?.id || column?.column_id || '';
            modal.dataset.mode = 'edit';
            
            if (modalTitle) {
                modalTitle.textContent = 'Chỉnh sửa cột điểm';
            }
            if (modalSubtitle) {
                modalSubtitle.textContent = 'Cập nhật thông tin cột điểm';
            }
            if (submitBtnText) {
                submitBtnText.textContent = 'Cập nhật';
            }
        } else {
            // Create mode
            form.action = createAction;
            columnIdInput.value = '';
            modal.dataset.mode = 'create';
            
            if (modalTitle) {
                modalTitle.textContent = 'Thêm cột điểm mới';
            }
            if (modalSubtitle) {
                modalSubtitle.textContent = 'Tạo cột điểm cho môn học';
            }
            if (submitBtnText) {
                submitBtnText.textContent = 'Tạo cột điểm';
            }
        }

        applyColumnValues(column);

        // Show modal with animation
        modal.setAttribute('aria-hidden', 'false');
        requestAnimationFrame(() => {
            modal.classList.add('is-open');
        });
        
        // Focus first input
        setTimeout(() => {
            if (subjectSelect && !subjectSelect.disabled) {
                subjectSelect.focus();
            } else {
                nameInput.focus();
            }
        }, 100);
    };

    /**
     * Close modal
     */
    const closeModal = () => {
        modal.classList.remove('is-open');
        
        setTimeout(() => {
            modal.setAttribute('aria-hidden', 'true');
            resetForm();
        }, 300);
    };

    /**
     * Handle modal trigger buttons
     */
    document.querySelectorAll('[data-modal-target="grade-column-modal"]').forEach((trigger) => {
        trigger.addEventListener('click', (e) => {
            e.preventDefault();
            
            const columnData = trigger.getAttribute('data-column');
            const column = columnData ? JSON.parse(columnData) : null;
            const mode = column ? 'edit' : 'create';
            
            openModal(column, mode);
        });
    });

    /**
     * Handle close buttons
     */
    modal.querySelectorAll('[data-modal-close]').forEach((btn) => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            closeModal();
        });
    });

    /**
     * Close on backdrop click
     */
    modal.addEventListener('click', (event) => {
        if (event.target === modal || event.target.classList.contains('modal__backdrop')) {
            closeModal();
        }
    });

    /**
     * Close on ESC key
     */
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && modal.classList.contains('is-open')) {
            closeModal();
        }
    });

    /**
     * Form submission with loading state
     */
    form.addEventListener('submit', (e) => {
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = `
                <svg class="animate-spin" width="20" height="20" viewBox="0 0 24 24" fill="none">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                <span class="btn__text">Đang lưu...</span>
            `;
        }
    });

    /**
     * Hydrate form from flash data on page load (for validation errors)
     */
    const hydrateFromFlash = () => {
        const context = window.GRADE_COLUMN_MODAL_CONTEXT || {};
        if (!context.hasErrors || !context.old) {
            return;
        }

        const old = context.old;
        const column = {
            id: old.column_id || '',
            subject_id: old.subject_id || '',
            name: old.column_name || '',
            weight: old.weight || '1'
        };

        const mode = old.column_id ? 'edit' : 'create';
        
        // Auto-open modal with old data
        setTimeout(() => {
            openModal(column, mode);
        }, 100);
    };

    // Run hydration on load
    hydrateFromFlash();

    /**
     * Add animation to progress bars
     */
    const animateProgressBars = () => {
        const progressBars = document.querySelectorAll('.grade-progress__fill');
        progressBars.forEach(bar => {
            const progress = bar.style.getPropertyValue('--progress');
            bar.style.setProperty('--progress', '0%');
            
            setTimeout(() => {
                bar.style.setProperty('--progress', progress);
            }, 100);
        });
    };

    animateProgressBars();
});
