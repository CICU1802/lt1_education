// public/js/auth.js - Logic nâng cao cho trang xác thực

function initializeAuthPage() {
    // 1. Logic hiển thị/ẩn mật khẩu (giữ nguyên)
    const passwordField = document.getElementById('password');
    const toggleButton = document.getElementById('passwordToggle');

    if (passwordField && toggleButton) {
        toggleButton.addEventListener('click', function() {
            const isPassword = passwordField.type === 'password';
            passwordField.type = isPassword ? 'text' : 'password';
            this.classList.toggle('active', isPassword);
            this.setAttribute('aria-label', isPassword ? 'Ẩn mật khẩu' : 'Hiện mật khẩu');
        });
    }

    // 2. Thêm hiệu ứng focus mượt mà cho input
    const inputs = document.querySelectorAll('.form-input');
    inputs.forEach(input => {
        const wrapper = input.closest('.input-wrapper');
        const icon = wrapper ? wrapper.querySelector('.input-icon') : null;

        if (wrapper && icon) {
            input.addEventListener('focus', () => {
                wrapper.style.borderColor = 'var(--primary-color)';
                icon.style.color = 'var(--primary-color)';
            });
            input.addEventListener('blur', () => {
                wrapper.style.borderColor = ''; // Trở về mặc định
                icon.style.color = 'var(--text-secondary)';
            });
        }
    });


    // 3. Khởi tạo tất cả các icon Lucide (quan trọng)
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    } else {
        console.warn('Thư viện Lucide chưa được tải.');
    }
}

// Chạy script khi DOM đã sẵn sàng
document.addEventListener('DOMContentLoaded', initializeAuthPage);

