// public/js/theme-switcher.js

class ThemeManager {
    constructor(storageKey = 'lt1_theme') {
        this.storageKey = storageKey;
        this.themeToggleButtons = []; // Hỗ trợ nhiều nút
        this.currentTheme = this.getInitialTheme();
    }

    /**
     * Khởi tạo bộ quản lý theme
     */
    init() {
        // Áp dụng theme ban đầu ngay lập tức để tránh FOUC
        this.applyTheme(this.currentTheme);
        
        // Đợi DOM sẵn sàng rồi mới tìm nút và gắn sự kiện
        document.addEventListener('DOMContentLoaded', () => {
            this.themeToggleButtons = document.querySelectorAll('#theme-toggle-btn');
            if (this.themeToggleButtons.length > 0) {
                this.updateAllToggleIcons();
                this.themeToggleButtons.forEach(btn => {
                    btn.addEventListener('click', () => this.toggleTheme());
                });
            }
        });
    }

    /**
     * Lấy theme ban đầu: từ localStorage hoặc từ hệ thống
     */
    getInitialTheme() {
        const savedTheme = localStorage.getItem(this.storageKey);
        if (savedTheme) {
            return savedTheme;
        }
        // Nếu không có, dùng theme của hệ điều hành
        return window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
    }

    /**
     * Chuyển đổi giữa light và dark theme
     */
    toggleTheme() {
        this.currentTheme = this.currentTheme === 'light' ? 'dark' : 'light';
        this.applyTheme(this.currentTheme);
    }

    /**
     * Áp dụng theme vào HTML và lưu lựa chọn
     * @param {string} theme - 'light' hoặc 'dark'
     */
    applyTheme(theme) {
        document.documentElement.setAttribute('data-theme', theme);
        localStorage.setItem(this.storageKey, theme);
        this.currentTheme = theme;

        // Cập nhật icon của nút sau khi DOM đã tải
        if (this.themeToggleButtons.length > 0) {
            this.updateAllToggleIcons();
        }
    }

    /**
     * Cập nhật icon của tất cả các nút chuyển đổi (sun/moon)
     */
    updateAllToggleIcons() {
        this.themeToggleButtons.forEach(btn => {
            const icon = btn.querySelector('i');
            if (icon) {
                if (this.currentTheme === 'dark') {
                    icon.setAttribute('data-lucide', 'sun');
                } else {
                    icon.setAttribute('data-lucide', 'moon');
                }
                
                // Yêu cầu thư viện Lucide vẽ lại icon
                if (typeof lucide !== 'undefined') {
                    lucide.createIcons();
                }
            }
        });
    }
}

// Khởi tạo và chạy bộ quản lý theme ngay lập tức
// Đặt đoạn code này bên ngoài class để nó tự chạy khi file được tải
const themeManager = new ThemeManager();
themeManager.init();

