/**
 * LT1 EDUCATION - MAIN JAVASCRIPT
 * Handles global interactions like sidebar, theme switching, and modals.
 */
document.addEventListener('DOMContentLoaded', function() {
    
    // ===================================
    // === RESPONSIVE SIDEBAR SCRIPT ===
    // ===================================
    const sidebar = document.querySelector('.modern-sidebar');
    const toggleBtnMobile = document.getElementById('sidebar-toggle-btn-mobile');
    const collapseBtnDesktop = document.getElementById('sidebar-collapse-btn');
    const overlay = document.getElementById('sidebar-overlay');
    const body = document.body;

    if (toggleBtnMobile) {
        toggleBtnMobile.addEventListener('click', () => {
            sidebar?.classList.add('active');
            overlay?.classList.add('active');
        });
    }

    if (overlay) {
        overlay.addEventListener('click', () => {
            sidebar?.classList.remove('active');
            overlay?.classList.remove('active');
        });
    }

    if (collapseBtnDesktop && sidebar) {
        collapseBtnDesktop.addEventListener('click', () => {
            body.classList.toggle('sidebar-collapsed');
            sidebar.classList.toggle('collapsed');
        });
    }
    
    // ===================================
    // === USER DROPDOWN SCRIPT (MỚI) ===
    // ===================================
    const dropdownContainer = document.querySelector('.user-dropdown-container');
    if (dropdownContainer) {
        const toggleBtn = document.getElementById('user-dropdown-toggle');
        const menu = document.getElementById('user-dropdown-menu');

        toggleBtn.addEventListener('click', (event) => {
            event.stopPropagation(); // Ngăn sự kiện click lan ra ngoài
            menu.classList.toggle('active');
            toggleBtn.classList.toggle('active');
        });

        // Đóng dropdown khi click ra ngoài
        window.addEventListener('click', (event) => {
            if (!dropdownContainer.contains(event.target)) {
                menu.classList.remove('active');
                toggleBtn.classList.remove('active');
            }
        });

        // Xử lý nút đăng xuất trong dropdown
        const logoutLink = document.getElementById('logout-link');
        if (logoutLink) {
            logoutLink.addEventListener('click', (event) => {
                event.preventDefault();
                window.openModal('logout-confirm-modal');
            });
        }
    }


    // =======================================================
    // === CENTRAL MODAL CONTROL SYSTEM ===
    // =======================================================
    
    window.openModal = function(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.classList.add('active');
            document.body.style.overflow = 'hidden';
        }
    };

    window.closeModal = function(modal) {
        if (modal) {
            modal.classList.remove('active');
            document.body.style.overflow = '';
        }
    };

    document.querySelectorAll('.modal').forEach(modal => {
        modal.querySelectorAll('.close-btn, .cancel-btn').forEach(button => {
            button.addEventListener('click', () => window.closeModal(modal));
        });
        
        modal.addEventListener('click', e => {
            if (e.target.classList.contains('modal-overlay') || e.target === modal) {
                window.closeModal(modal);
            }
        });
    });

    document.addEventListener('keydown', e => {
        if (e.key === 'Escape') {
            document.querySelectorAll('.modal.active').forEach(modal => window.closeModal(modal));
        }
    });

    // =======================================================
    // === LOGOUT CONFIRMATION SCRIPT (Cập nhật) ===
    // =======================================================
    const confirmLogoutBtn = document.getElementById('confirm-logout-btn');
    // Nút logout cũ đã được tích hợp vào dropdown, nên không cần tìm 'logout-btn' nữa.
    
    if (confirmLogoutBtn) {
        confirmLogoutBtn.addEventListener('click', function(e) {
            e.preventDefault();
            this.textContent = 'Đang xử lý...';
            this.disabled = true;
            window.location.href = this.href;
        });
    }

    // Final check for Lucide icons after all DOM manipulations
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }
});
