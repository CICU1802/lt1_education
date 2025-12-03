document.addEventListener('DOMContentLoaded', () => {
    const context = window.ADMIN_CLASS_VIEW_CONTEXT || {};
    const enrollModal = document.getElementById('class-enroll-modal');
    const unenrollModal = document.getElementById('class-unenroll-modal');

    if (!enrollModal) {
        return;
    }

    const body = document.body;
    let lastFocusedElement = null;
    let pendingUnenrollForm = null;

    const setAria = (element, shouldOpen) => {
        element.setAttribute('aria-hidden', shouldOpen ? 'false' : 'true');
        element.classList.toggle('is-visible', shouldOpen);
        element.classList.toggle('is-open', shouldOpen);
    };

    const closeModal = (modal) => {
        if (!modal) {
            return;
        }
        setAria(modal, false);
        body.classList.remove('has-open-modal');
        if (lastFocusedElement && lastFocusedElement instanceof HTMLElement) {
            lastFocusedElement.focus();
        }
        if (modal === unenrollModal) {
            pendingUnenrollForm = null;
        }
    };

    const openModal = (modal) => {
        if (!modal) {
            return;
        }
        lastFocusedElement = document.activeElement instanceof HTMLElement ? document.activeElement : null;
        setAria(modal, true);
        body.classList.add('has-open-modal');
        const focusTarget = modal.querySelector('select, input, button');
        if (focusTarget instanceof HTMLElement) {
            focusTarget.focus();
        }
    };

    const attachCloseHandlers = (modal) => {
        if (!modal) {
            return;
        }
        modal.querySelectorAll('[data-modal-close]').forEach((button) => {
            button.addEventListener('click', () => closeModal(modal));
        });

        modal.addEventListener('click', (event) => {
            if (event.target === modal) {
                closeModal(modal);
            }
        });

        modal.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                closeModal(modal);
            }
        });
    };

    attachCloseHandlers(enrollModal);
    attachCloseHandlers(unenrollModal);

    document.querySelectorAll('[data-modal-target="class-enroll-modal"]').forEach((trigger) => {
        trigger.addEventListener('click', () => {
            openModal(enrollModal);
        });
    });

    document.querySelectorAll('form[action$="admin/classes/unenroll"]').forEach((formElement) => {
        const button = formElement.querySelector('[data-confirm-target]');
        if (!button) {
            return;
        }
        button.addEventListener('click', (event) => {
            event.preventDefault();
            const studentName = button.getAttribute('data-student-name') || '';
            if (unenrollModal) {
                const nameTarget = unenrollModal.querySelector('[data-student-name]');
                if (nameTarget) {
                    nameTarget.textContent = studentName;
                }
                pendingUnenrollForm = formElement;
                openModal(unenrollModal);
                const confirmBtn = unenrollModal.querySelector('[data-modal-confirm]');
                if (confirmBtn instanceof HTMLElement) {
                    confirmBtn.focus();
                }
            } else {
                formElement.submit();
            }
        });
    });

    if (unenrollModal) {
        const confirmButton = unenrollModal.querySelector('[data-modal-confirm]');
        if (confirmButton) {
            confirmButton.addEventListener('click', () => {
                if (pendingUnenrollForm) {
                    pendingUnenrollForm.submit();
                }
                closeModal(unenrollModal);
            });
        }
    }

    if (context.modal && context.modal.open) {
        openModal(enrollModal);
        const errorMessage = (context.modal.errors && context.modal.errors.length)
            ? context.modal.errors.join(' ')
            : '';
        const errorTarget = enrollModal.querySelector('[data-modal-error]');
        if (errorTarget) {
            errorTarget.textContent = errorMessage;
            errorTarget.classList.toggle('is-visible', Boolean(errorMessage));
        }
    } else if (enrollModal) {
        const defaultErrorTarget = enrollModal.querySelector('[data-modal-error]');
        if (defaultErrorTarget) {
            defaultErrorTarget.textContent = '';
            defaultErrorTarget.classList.remove('is-visible');
        }
    }
});
