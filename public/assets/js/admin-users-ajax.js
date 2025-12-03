/**
 * Admin User Management - AJAX Module
 * 
 * Xử lý CRUD người dùng không cần reload trang
 * Sử dụng fetch API để gọi các endpoints
 */

document.addEventListener('DOMContentLoaded', () => {
    initUserManagement();
});

/**
 * Khởi tạo module quản lý người dùng
 */
function initUserManagement() {
    // Event listeners
    document.querySelectorAll('.btn-create-user').forEach(btn => {
        btn.addEventListener('click', handleCreateUser);
    });
    
    document.querySelectorAll('.btn-edit-user').forEach(btn => {
        btn.addEventListener('click', handleEditUser);
    });
    
    document.querySelectorAll('.btn-delete-user').forEach(btn => {
        btn.addEventListener('click', handleDeleteUser);
    });
}

/**
 * Xử lý tạo người dùng mới
 */
async function handleCreateUser(e) {
    e.preventDefault();
    
    const form = document.getElementById('createUserForm');
    const formData = new FormData(form);
    
    // Convert FormData to JSON
    const data = Object.fromEntries(formData);
    
    // Show loading
    showLoading('Đang tạo người dùng...');
    
    try {
        const response = await fetch('/api/admin/users/create', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(data)
        });
        
        const result = await response.json();
        
        if (result.success) {
            // Thành công: Thêm user vào bảng
            addUserToTable(result.data.user);
            
            // Đóng modal
            closeModal('createUserModal');
            
            // Reset form
            form.reset();
            
            // Hiển thị thông báo thành công
            showSuccess(result.message);
        } else {
            // Hiển thị lỗi
            showError(result.message, result.errors);
        }
        
    } catch (error) {
        showError('Lỗi kết nối: ' + error.message);
    } finally {
        hideLoading();
    }
}

/**
 * Xử lý cập nhật người dùng
 */
async function handleEditUser(e) {
    e.preventDefault();
    
    const userId = this.dataset.userId;
    const form = document.getElementById('editUserForm');
    const formData = new FormData(form);
    
    const data = Object.fromEntries(formData);
    
    showLoading('Đang cập nhật...');
    
    try {
        const response = await fetch(`/api/admin/users/update?id=${userId}`, {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(data)
        });
        
        const result = await response.json();
        
        if (result.success) {
            // Cập nhật dòng trong bảng
            updateUserInTable(result.data.user);
            
            // Đóng modal
            closeModal('editUserModal');
            
            // Thông báo thành công
            showSuccess(result.message);
        } else {
            showError(result.message, result.errors);
        }
        
    } catch (error) {
        showError('Lỗi kết nối: ' + error.message);
    } finally {
        hideLoading();
    }
}

/**
 * Xử lý xóa người dùng
 */
async function handleDeleteUser(e) {
    e.preventDefault();
    
    const userId = this.dataset.userId;
    const userName = this.dataset.userName;
    
    // Confirm dialog
    if (!confirm(`Bạn có chắc chắn muốn xóa người dùng "${userName}"?`)) {
        return;
    }
    
    showLoading('Đang xóa...');
    
    try {
        const response = await fetch(`/api/admin/users/delete?id=${userId}`, {
            method: 'DELETE'
        });
        
        const result = await response.json();
        
        if (result.success) {
            // Xóa dòng khỏi bảng với animation
            removeUserFromTable(userId);
            
            // Thông báo thành công
            showSuccess(result.message);
        } else {
            showError(result.message);
        }
        
    } catch (error) {
        showError('Lỗi kết nối: ' + error.message);
    } finally {
        hideLoading();
    }
}

/**
 * Thêm user mới vào bảng (update DOM)
 */
function addUserToTable(user) {
    const tbody = document.querySelector('.users-table tbody');
    const row = createUserRow(user);
    
    // Animation: fade in
    row.style.opacity = '0';
    tbody.insertBefore(row, tbody.firstChild);
    
    setTimeout(() => {
        row.style.transition = 'opacity 0.3s ease';
        row.style.opacity = '1';
    }, 10);
}

/**
 * Cập nhật thông tin user trong bảng
 */
function updateUserInTable(user) {
    const row = document.querySelector(`tr[data-user-id="${user.user_id}"]`);
    if (row) {
        // Animation: highlight
        row.classList.add('highlight');
        setTimeout(() => row.classList.remove('highlight'), 1000);
        
        // Update cells
        row.querySelector('.user-username').textContent = user.username;
        row.querySelector('.user-email').textContent = user.email;
        row.querySelector('.user-fullname').textContent = user.full_name;
        row.querySelector('.user-role').textContent = getRoleLabel(user.role);
    }
}

/**
 * Xóa user khỏi bảng với animation
 */
function removeUserFromTable(userId) {
    const row = document.querySelector(`tr[data-user-id="${userId}"]`);
    if (row) {
        row.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
        row.style.opacity = '0';
        row.style.transform = 'translateX(-20px)';
        
        setTimeout(() => {
            row.remove();
        }, 300);
    }
}

/**
 * Tạo HTML cho một dòng user
 */
function createUserRow(user) {
    const tr = document.createElement('tr');
    tr.dataset.userId = user.user_id;
    
    tr.innerHTML = `
        <td class="user-username">${escapeHtml(user.username)}</td>
        <td class="user-email">${escapeHtml(user.email)}</td>
        <td class="user-fullname">${escapeHtml(user.full_name)}</td>
        <td class="user-role"><span class="badge badge-${user.role}">${getRoleLabel(user.role)}</span></td>
        <td class="user-actions">
            <button class="btn btn-sm btn-primary btn-edit-user" data-user-id="${user.user_id}">
                Sửa
            </button>
            <button class="btn btn-sm btn-danger btn-delete-user" 
                    data-user-id="${user.user_id}" 
                    data-user-name="${escapeHtml(user.full_name)}">
                Xóa
            </button>
        </td>
    `;
    
    // Attach event listeners
    tr.querySelector('.btn-edit-user').addEventListener('click', handleEditUser);
    tr.querySelector('.btn-delete-user').addEventListener('click', handleDeleteUser);
    
    return tr;
}

/**
 * Utility functions
 */

function getRoleLabel(role) {
    const labels = {
        'admin': 'Quản trị viên',
        'teacher': 'Giáo viên',
        'student': 'Học sinh'
    };
    return labels[role] || role;
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function showLoading(message) {
    // Implementation: Show loading overlay
    const loader = document.getElementById('loadingOverlay');
    if (loader) {
        loader.querySelector('.loading-message').textContent = message;
        loader.classList.add('active');
    }
}

function hideLoading() {
    const loader = document.getElementById('loadingOverlay');
    if (loader) {
        loader.classList.remove('active');
    }
}

function showSuccess(message) {
    // Implementation: Show toast notification
    showToast(message, 'success');
}

function showError(message, errors = null) {
    let fullMessage = message;
    if (errors) {
        fullMessage += '\n' + JSON.stringify(errors, null, 2);
    }
    showToast(fullMessage, 'error');
}

function showToast(message, type = 'info') {
    // Simple toast implementation
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    toast.textContent = message;
    document.body.appendChild(toast);
    
    setTimeout(() => toast.classList.add('show'), 10);
    setTimeout(() => {
        toast.classList.remove('show');
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.remove('show');
    }
}
