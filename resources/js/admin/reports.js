document.addEventListener('DOMContentLoaded', () => {
    const tabContainer = document.querySelector('.reports-tabs');
    if (!tabContainer) {
        return;
    }

    const toggleOverflow = () => {
        const hasOverflow = tabContainer.scrollWidth - tabContainer.clientWidth > 2;
        tabContainer.classList.toggle('reports-tabs--overflow', hasOverflow);
    };

    toggleOverflow();
    window.addEventListener('resize', toggleOverflow);

    const focusModal = document.getElementById('report-focus-modal');
    if (!focusModal) {
        return;
    }

    const focusTitle = focusModal.querySelector('[data-focus-modal-title]');
    const focusMeta = focusModal.querySelector('[data-focus-modal-meta]');
    const focusDescription = focusModal.querySelector('[data-focus-modal-description]');
    const focusLink = focusModal.querySelector('[data-focus-modal-link]');
    const closeButtons = focusModal.querySelectorAll('[data-modal-close]');
    const triggers = document.querySelectorAll('[data-modal-target="report-focus-modal"]');
    let lastActiveElement = null;

    const openModal = () => {
        lastActiveElement = document.activeElement instanceof HTMLElement ? document.activeElement : null;
        focusModal.classList.add('is-visible');
        focusModal.setAttribute('aria-hidden', 'false');
        if (focusTitle instanceof HTMLElement) {
            focusTitle.focus();
        }
    };

    const closeModal = () => {
        focusModal.classList.remove('is-visible');
        focusModal.setAttribute('aria-hidden', 'true');
        if (lastActiveElement) {
            lastActiveElement.focus();
        }
    };

    triggers.forEach((trigger) => {
        trigger.addEventListener('click', (event) => {
            event.preventDefault();
            const title = trigger.getAttribute('data-focus-title') || 'Bản ghi nổi bật';
            const meta = trigger.getAttribute('data-focus-meta') || '—';
            const description = trigger.getAttribute('data-focus-description') || 'Không có dữ liệu chi tiết.';
            const href = trigger.getAttribute('href') || '#';

            if (focusTitle) {
                focusTitle.textContent = title;
            }
            if (focusMeta) {
                focusMeta.textContent = meta;
            }
            if (focusDescription) {
                focusDescription.textContent = description;
            }
            if (focusLink instanceof HTMLAnchorElement) {
                focusLink.href = href;
            }

            openModal();
        });
    });

    closeButtons.forEach((button) => {
        button.addEventListener('click', closeModal);
    });

    focusModal.addEventListener('click', (event) => {
        if (event.target === focusModal) {
            closeModal();
        }
    });
});
