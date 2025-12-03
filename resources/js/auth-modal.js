document.addEventListener('DOMContentLoaded', () => {
    const loginModal = document.getElementById('loginModal');
    const loginForm = document.getElementById('loginForm');
    const loginMessages = document.getElementById('loginMessages');
    const loginTriggers = document.querySelectorAll('[href*="login"]');
    const closeButtons = document.querySelectorAll('[data-close-modal]');

    if (!loginModal || !loginForm) return;

    // Open Modal
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.has('login')) {
        loginModal.classList.add('is-open');
        loginModal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
    }

    loginTriggers.forEach(trigger => {
        trigger.addEventListener('click', (e) => {
            e.preventDefault();
            loginModal.classList.add('is-open');
            loginModal.setAttribute('aria-hidden', 'false');
            document.body.style.overflow = 'hidden';

            // Focus on first input
            setTimeout(() => {
                const firstInput = loginForm.querySelector('input');
                if (firstInput) firstInput.focus();
            }, 100);
        });
    });

    // Close Modal
    const closeModal = () => {
        loginModal.classList.remove('is-open');
        loginModal.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
    };

    closeButtons.forEach(btn => {
        btn.addEventListener('click', closeModal);
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && loginModal.classList.contains('is-open')) {
            closeModal();
        }
    });

    // Handle Form Submission
    loginForm.addEventListener('submit', async (e) => {
        e.preventDefault();

        const submitBtn = loginForm.querySelector('button[type="submit"]');
        const originalBtnText = submitBtn.innerHTML;

        // Reset messages
        loginMessages.innerHTML = '';
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span class="spinner"></span> Đang xử lý...';
        loginForm.classList.add('is-loading');

        const formData = new FormData(loginForm);

        try {
            const response = await fetch(loginForm.action, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            });

            const data = await response.json();

            if (data.success) {
                // Show success message
                loginMessages.innerHTML = `<div class="alert alert--success">${data.message || 'Đăng nhập thành công!'}</div>`;

                // Redirect
                setTimeout(() => {
                    window.location.href = data.redirect;
                }, 500);
            } else {
                // Show error message
                let errorHtml = '<div class="alert alert--error"><ul style="margin: 0; padding-left: 1.2rem;">';
                if (typeof data.errors === 'object') {
                    Object.values(data.errors).forEach(err => {
                        errorHtml += `<li>${err}</li>`;
                    });
                } else {
                    errorHtml += `<li>${data.message || 'Đăng nhập thất bại'}</li>`;
                }
                errorHtml += '</ul></div>';
                loginMessages.innerHTML = errorHtml;

                submitBtn.disabled = false;
                submitBtn.innerHTML = originalBtnText;
                loginForm.classList.remove('is-loading');
            }
        } catch (error) {
            console.error('Login error:', error);
            loginMessages.innerHTML = `<div class="alert alert--error">Đã có lỗi xảy ra. Vui lòng thử lại.</div>`;
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalBtnText;
            loginForm.classList.remove('is-loading');
        }
    });
});
