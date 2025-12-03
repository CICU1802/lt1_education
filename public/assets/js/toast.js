/**
 * Toast Notification System
 * Phase 4: Polish & User Experience
 */

class Toast {
    constructor() {
        this.container = null;
        this.toasts = [];
        this.maxToasts = 5;
        this.defaultDuration = 5000;
        
        this.init();
    }
    
    init() {
        // Create container
        this.container = document.createElement('div');
        this.container.className = 'toast-container';
        document.body.appendChild(this.container);
    }
    
    /**
     * Show toast notification
     */
    show(message, type = 'info', options = {}) {
        const config = {
            title: options.title || this.getDefaultTitle(type),
            message: message,
            type: type,
            duration: options.duration || this.defaultDuration,
            closable: options.closable !== false,
            progress: options.progress !== false,
            onClick: options.onClick || null
        };
        
        // Remove oldest if at max
        if (this.toasts.length >= this.maxToasts) {
            this.remove(this.toasts[0]);
        }
        
        const toast = this.create(config);
        this.container.appendChild(toast);
        this.toasts.push(toast);
        
        // Trigger show animation
        setTimeout(() => toast.classList.add('toast--show'), 10);
        
        // Auto remove
        if (config.duration > 0) {
            toast.timeout = setTimeout(() => {
                this.remove(toast);
            }, config.duration);
        }
        
        return toast;
    }
    
    /**
     * Show success toast
     */
    success(message, options = {}) {
        return this.show(message, 'success', options);
    }
    
    /**
     * Show error toast
     */
    error(message, options = {}) {
        return this.show(message, 'error', {
            ...options,
            duration: options.duration || 7000 // Errors stay longer
        });
    }
    
    /**
     * Show warning toast
     */
    warning(message, options = {}) {
        return this.show(message, 'warning', options);
    }
    
    /**
     * Show info toast
     */
    info(message, options = {}) {
        return this.show(message, 'info', options);
    }
    
    /**
     * Create toast element
     */
    create(config) {
        const toast = document.createElement('div');
        toast.className = `toast toast--${config.type}`;
        
        if (config.onClick) {
            toast.style.cursor = 'pointer';
            toast.addEventListener('click', config.onClick);
        }
        
        // Icon
        const icon = document.createElement('div');
        icon.className = 'toast-icon';
        icon.innerHTML = this.getIcon(config.type);
        toast.appendChild(icon);
        
        // Content
        const content = document.createElement('div');
        content.className = 'toast-content';
        
        if (config.title) {
            const title = document.createElement('div');
            title.className = 'toast-title';
            title.textContent = config.title;
            content.appendChild(title);
        }
        
        const messageEl = document.createElement('div');
        messageEl.className = 'toast-message';
        messageEl.textContent = config.message;
        content.appendChild(messageEl);
        
        toast.appendChild(content);
        
        // Close button
        if (config.closable) {
            const closeBtn = document.createElement('button');
            closeBtn.className = 'toast-close';
            closeBtn.innerHTML = '×';
            closeBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                this.remove(toast);
            });
            toast.appendChild(closeBtn);
        }
        
        // Progress bar
        if (config.progress && config.duration > 0) {
            const progress = document.createElement('div');
            progress.className = 'toast-progress';
            
            const progressBar = document.createElement('div');
            progressBar.className = 'toast-progress-bar';
            progressBar.style.animationDuration = `${config.duration}ms`;
            
            progress.appendChild(progressBar);
            toast.appendChild(progress);
        }
        
        return toast;
    }
    
    /**
     * Remove toast
     */
    remove(toast) {
        if (!toast || !toast.parentNode) return;
        
        // Clear timeout
        if (toast.timeout) {
            clearTimeout(toast.timeout);
        }
        
        // Trigger hide animation
        toast.classList.add('toast--hiding');
        
        setTimeout(() => {
            if (toast.parentNode) {
                toast.remove();
            }
            
            const index = this.toasts.indexOf(toast);
            if (index > -1) {
                this.toasts.splice(index, 1);
            }
        }, 400);
    }
    
    /**
     * Clear all toasts
     */
    clearAll() {
        this.toasts.forEach(toast => this.remove(toast));
    }
    
    /**
     * Get icon for toast type
     */
    getIcon(type) {
        const icons = {
            success: '✓',
            error: '✗',
            warning: '⚠',
            info: 'ℹ'
        };
        return icons[type] || icons.info;
    }
    
    /**
     * Get default title for type
     */
    getDefaultTitle(type) {
        const titles = {
            success: 'Thành công',
            error: 'Lỗi',
            warning: 'Cảnh báo',
            info: 'Thông báo'
        };
        return titles[type] || titles.info;
    }
    
    /**
     * Show loading toast (persistent)
     */
    loading(message = 'Đang xử lý...') {
        return this.show(message, 'info', {
            title: 'Vui lòng đợi',
            duration: 0, // Don't auto-remove
            closable: false,
            progress: false
        });
    }
    
    /**
     * Show promise-based toast
     */
    async promise(promise, messages = {}) {
        const defaults = {
            loading: 'Đang xử lý...',
            success: 'Hoàn thành!',
            error: 'Có lỗi xảy ra'
        };
        
        const config = { ...defaults, ...messages };
        
        // Show loading
        const loadingToast = this.loading(config.loading);
        
        try {
            const result = await promise;
            
            // Remove loading, show success
            this.remove(loadingToast);
            this.success(config.success);
            
            return result;
            
        } catch (error) {
            // Remove loading, show error
            this.remove(loadingToast);
            this.error(config.error + ': ' + error.message);
            
            throw error;
        }
    }
}

/**
 * Confirmation Dialog
 */
class ConfirmDialog {
    static async show(options = {}) {
        return new Promise((resolve) => {
            const config = {
                title: options.title || 'Xác nhận',
                message: options.message || 'Bạn có chắc chắn muốn thực hiện thao tác này?',
                icon: options.icon || '⚠️',
                confirmText: options.confirmText || 'Xác nhận',
                cancelText: options.cancelText || 'Hủy',
                type: options.type || 'warning' // warning, danger, info
            };
            
            // Create dialog
            const dialog = document.createElement('div');
            dialog.className = 'confirm-dialog';
            
            dialog.innerHTML = `
                <div class="confirm-dialog-content">
                    <div class="confirm-dialog-icon">${config.icon}</div>
                    <h3 class="confirm-dialog-title">${config.title}</h3>
                    <p class="confirm-dialog-message">${config.message}</p>
                    <div class="confirm-dialog-actions">
                        <button class="btn btn-secondary" data-action="cancel">
                            ${config.cancelText}
                        </button>
                        <button class="btn btn-${config.type === 'danger' ? 'danger' : 'primary'}" data-action="confirm">
                            ${config.confirmText}
                        </button>
                    </div>
                </div>
            `;
            
            document.body.appendChild(dialog);
            
            // Show animation
            setTimeout(() => dialog.classList.add('confirm-dialog--show'), 10);
            
            // Handle actions
            const handleAction = (confirmed) => {
                dialog.classList.remove('confirm-dialog--show');
                setTimeout(() => {
                    dialog.remove();
                    resolve(confirmed);
                }, 300);
            };
            
            dialog.querySelector('[data-action="confirm"]').addEventListener('click', () => {
                handleAction(true);
            });
            
            dialog.querySelector('[data-action="cancel"]').addEventListener('click', () => {
                handleAction(false);
            });
            
            // Click outside to cancel
            dialog.addEventListener('click', (e) => {
                if (e.target === dialog) {
                    handleAction(false);
                }
            });
            
            // ESC to cancel
            const escHandler = (e) => {
                if (e.key === 'Escape') {
                    handleAction(false);
                    document.removeEventListener('keydown', escHandler);
                }
            };
            document.addEventListener('keydown', escHandler);
        });
    }
    
    static async confirm(message, title) {
        return this.show({
            title: title,
            message: message,
            type: 'warning'
        });
    }
    
    static async danger(message, title = 'Cảnh báo') {
        return this.show({
            title: title,
            message: message,
            type: 'danger',
            icon: '⚠️',
            confirmText: 'Đồng ý'
        });
    }
    
    static async delete(itemName = 'mục này') {
        return this.show({
            title: 'Xác nhận xóa',
            message: `Bạn có chắc chắn muốn xóa ${itemName}? Thao tác này không thể hoàn tác.`,
            type: 'danger',
            icon: '🗑️',
            confirmText: 'Xóa',
            cancelText: 'Hủy'
        });
    }
}

/**
 * Export to global scope
 */
window.Toast = new Toast();
window.ConfirmDialog = ConfirmDialog;

/**
 * Integrate with AJAX handler
 */
document.addEventListener('DOMContentLoaded', function() {
    // Show toast for server-side flash messages
    const flashMessages = document.querySelectorAll('[data-flash-message]');
    flashMessages.forEach(flash => {
        const type = flash.dataset.flashType || 'info';
        const message = flash.dataset.flashMessage || flash.textContent;
        window.Toast.show(message, type);
        flash.remove();
    });
});

/**
 * Example Usage:
 * 
 * // Basic toasts
 * Toast.success('Đã lưu thành công!');
 * Toast.error('Có lỗi xảy ra');
 * Toast.warning('Vui lòng kiểm tra lại');
 * Toast.info('Thông tin đã được cập nhật');
 * 
 * // Custom options
 * Toast.show('Custom message', 'success', {
 *     title: 'Custom Title',
 *     duration: 3000,
 *     closable: true,
 *     onClick: () => console.log('Clicked!')
 * });
 * 
 * // Loading toast
 * const loadingToast = Toast.loading('Đang tải dữ liệu...');
 * // ... later
 * Toast.remove(loadingToast);
 * 
 * // Promise-based
 * Toast.promise(
 *     fetch('/api/data').then(r => r.json()),
 *     {
 *         loading: 'Đang tải...',
 *         success: 'Tải thành công!',
 *         error: 'Tải thất bại'
 *     }
 * );
 * 
 * // Confirmation dialogs
 * const confirmed = await ConfirmDialog.confirm('Bạn có chắc?');
 * if (confirmed) {
 *     // Do something
 * }
 * 
 * const deleteConfirmed = await ConfirmDialog.delete('học sinh này');
 * if (deleteConfirmed) {
 *     // Delete student
 * }
 */
