/**
 * AJAX Handler - Universal CRUD Operations
 * Phase 3: Core Interactions Enhancement
 */

class AjaxHandler {
    constructor(config = {}) {
        this.baseUrl = config.baseUrl || '';
        this.csrfToken = config.csrfToken || this.getMetaToken();
        this.defaultHeaders = {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-Token': this.csrfToken
        };
        
        this.loadingOverlay = null;
        this.requestQueue = [];
        this.isProcessing = false;
    }
    
    /**
     * Get CSRF token from meta tag
     */
    getMetaToken() {
        const meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : '';
    }
    
    /**
     * Generic GET request
     */
    async get(url, params = {}) {
        const queryString = new URLSearchParams(params).toString();
        const fullUrl = queryString ? `${url}?${queryString}` : url;
        
        return this.request(fullUrl, {
            method: 'GET'
        });
    }
    
    /**
     * Generic POST request
     */
    async post(url, data = {}) {
        return this.request(url, {
            method: 'POST',
            body: JSON.stringify(data)
        });
    }
    
    /**
     * Generic PUT request
     */
    async put(url, data = {}) {
        return this.request(url, {
            method: 'PUT',
            body: JSON.stringify(data)
        });
    }
    
    /**
     * Generic DELETE request
     */
    async delete(url, data = {}) {
        return this.request(url, {
            method: 'DELETE',
            body: JSON.stringify(data)
        });
    }
    
    /**
     * Core request handler
     */
    async request(url, options = {}) {
        const config = {
            ...options,
            headers: {
                ...this.defaultHeaders,
                ...(options.headers || {})
            }
        };
        
        this.showLoading();
        
        try {
            const response = await fetch(this.baseUrl + url, config);
            
            if (!response.ok) {
                const errorData = await response.json().catch(() => ({}));
                throw new Error(errorData.message || `HTTP ${response.status}: ${response.statusText}`);
            }
            
            const data = await response.json();
            
            this.hideLoading();
            
            return {
                success: true,
                data: data,
                status: response.status
            };
            
        } catch (error) {
            this.hideLoading();
            console.error('AJAX Error:', error);
            
            return {
                success: false,
                error: error.message,
                status: 0
            };
        }
    }
    
    /**
     * Show loading overlay
     */
    showLoading() {
        if (!this.loadingOverlay) {
            this.loadingOverlay = document.createElement('div');
            this.loadingOverlay.className = 'ajax-loading-overlay';
            this.loadingOverlay.innerHTML = `
                <div class="ajax-spinner">
                    <div class="spinner-ring"></div>
                    <div class="spinner-ring"></div>
                    <div class="spinner-ring"></div>
                    <div class="spinner-text">Đang xử lý...</div>
                </div>
            `;
        }
        
        document.body.appendChild(this.loadingOverlay);
        setTimeout(() => this.loadingOverlay.classList.add('ajax-loading--show'), 10);
    }
    
    /**
     * Hide loading overlay
     */
    hideLoading() {
        if (this.loadingOverlay) {
            this.loadingOverlay.classList.remove('ajax-loading--show');
            setTimeout(() => {
                if (this.loadingOverlay && this.loadingOverlay.parentNode) {
                    this.loadingOverlay.remove();
                }
            }, 300);
        }
    }
    
    /**
     * Queue multiple requests
     */
    async queueRequest(requestFn) {
        this.requestQueue.push(requestFn);
        
        if (!this.isProcessing) {
            await this.processQueue();
        }
    }
    
    /**
     * Process request queue
     */
    async processQueue() {
        if (this.requestQueue.length === 0) {
            this.isProcessing = false;
            return;
        }
        
        this.isProcessing = true;
        const requestFn = this.requestQueue.shift();
        
        try {
            await requestFn();
        } catch (error) {
            console.error('Queue error:', error);
        }
        
        // Process next after delay
        setTimeout(() => this.processQueue(), 200);
    }
}

/**
 * CRUD Manager - Wraps common CRUD operations
 */
class CRUDManager {
    constructor(resourceName, ajaxHandler) {
        this.resourceName = resourceName;
        this.ajax = ajaxHandler;
        this.baseUrl = `/${resourceName}`;
    }
    
    /**
     * List all resources
     */
    async list(params = {}) {
        const result = await this.ajax.get(this.baseUrl, params);
        
        if (result.success) {
            this.showToast(`Đã tải danh sách ${this.resourceName}`, 'success');
        } else {
            this.showToast(`Lỗi: ${result.error}`, 'error');
        }
        
        return result;
    }
    
    /**
     * Get single resource
     */
    async get(id) {
        const result = await this.ajax.get(`${this.baseUrl}/${id}`);
        
        if (!result.success) {
            this.showToast(`Lỗi: ${result.error}`, 'error');
        }
        
        return result;
    }
    
    /**
     * Create new resource
     */
    async create(data) {
        const result = await this.ajax.post(this.baseUrl, data);
        
        if (result.success) {
            this.showToast(`✓ Đã thêm ${this.resourceName} mới`, 'success');
        } else {
            this.showToast(`✗ Lỗi: ${result.error}`, 'error');
        }
        
        return result;
    }
    
    /**
     * Update existing resource
     */
    async update(id, data) {
        const result = await this.ajax.put(`${this.baseUrl}/${id}`, data);
        
        if (result.success) {
            this.showToast(`✓ Đã cập nhật ${this.resourceName}`, 'success');
        } else {
            this.showToast(`✗ Lỗi: ${result.error}`, 'error');
        }
        
        return result;
    }
    
    /**
     * Delete resource
     */
    async delete(id) {
        const result = await this.ajax.delete(`${this.baseUrl}/${id}`);
        
        if (result.success) {
            this.showToast(`✓ Đã xóa ${this.resourceName}`, 'success');
        } else {
            this.showToast(`✗ Lỗi: ${result.error}`, 'error');
        }
        
        return result;
    }
    
    /**
     * Show toast notification
     */
    showToast(message, type = 'info') {
        if (window.Toast) {
            window.Toast.show(message, type);
        } else {
            console.log(`[${type.toUpperCase()}] ${message}`);
        }
    }
}

/**
 * Form Handler - Handles form submissions via AJAX
 */
class FormHandler {
    constructor(formElement, ajaxHandler) {
        this.form = formElement;
        this.ajax = ajaxHandler;
        this.submitButton = this.form.querySelector('[type="submit"]');
        
        this.init();
    }
    
    init() {
        this.form.addEventListener('submit', (e) => {
            e.preventDefault();
            this.handleSubmit();
        });
    }
    
    async handleSubmit() {
        // Clear previous errors
        this.clearErrors();
        
        // Get form data
        const formData = new FormData(this.form);
        const data = Object.fromEntries(formData);
        
        // Get action and method
        const action = this.form.getAttribute('action') || '';
        const method = this.form.getAttribute('method') || 'POST';
        
        // Disable submit button
        this.setSubmitting(true);
        
        // Send request
        const result = method.toUpperCase() === 'PUT'
            ? await this.ajax.put(action, data)
            : await this.ajax.post(action, data);
        
        // Re-enable submit button
        this.setSubmitting(false);
        
        if (result.success) {
            // Success - trigger custom event
            this.form.dispatchEvent(new CustomEvent('formSuccess', {
                detail: result.data
            }));
            
            // Reset form if not edit mode
            if (!this.form.dataset.editMode) {
                this.form.reset();
            }
            
        } else {
            // Error - show validation errors
            if (result.data && result.data.errors) {
                this.displayErrors(result.data.errors);
            }
            
            // Trigger error event
            this.form.dispatchEvent(new CustomEvent('formError', {
                detail: result
            }));
        }
        
        return result;
    }
    
    setSubmitting(isSubmitting) {
        if (this.submitButton) {
            this.submitButton.disabled = isSubmitting;
            
            if (isSubmitting) {
                this.submitButton.dataset.originalText = this.submitButton.textContent;
                this.submitButton.textContent = 'Đang xử lý...';
            } else {
                this.submitButton.textContent = this.submitButton.dataset.originalText || 'Lưu';
            }
        }
    }
    
    clearErrors() {
        this.form.querySelectorAll('.field-error').forEach(el => el.remove());
        this.form.querySelectorAll('.input-error').forEach(el => {
            el.classList.remove('input-error');
        });
    }
    
    displayErrors(errors) {
        Object.keys(errors).forEach(fieldName => {
            const input = this.form.querySelector(`[name="${fieldName}"]`);
            
            if (input) {
                input.classList.add('input-error');
                
                const errorDiv = document.createElement('div');
                errorDiv.className = 'field-error';
                errorDiv.textContent = errors[fieldName];
                
                input.parentNode.appendChild(errorDiv);
            }
        });
    }
}

/**
 * Export to global scope
 */
window.AjaxHandler = AjaxHandler;
window.CRUDManager = CRUDManager;
window.FormHandler = FormHandler;

/**
 * Initialize default AJAX handler
 */
document.addEventListener('DOMContentLoaded', function() {
    // Create default instance
    window.ajax = new AjaxHandler();
    
    // Auto-enhance all forms with data-ajax attribute
    document.querySelectorAll('form[data-ajax]').forEach(form => {
        new FormHandler(form, window.ajax);
    });
});
