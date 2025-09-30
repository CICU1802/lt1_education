/**
 * Enhanced User Management JavaScript
 * Utilizes the central modal system from main.js
 */
document.addEventListener('DOMContentLoaded', function() {
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }

    // --- DOM ELEMENT SELECTORS ---
    const addUserBtn = document.getElementById('add-user-btn');
    const tableBody = document.getElementById('users-table-body');
    const searchInput = document.getElementById('user-search');
    const modal = document.getElementById('user-modal');

    if (!modal) return;

    // --- MODAL MANAGEMENT ---
    const modalElements = {
        title: modal.querySelector('#modal-title'),
        form: modal.querySelector('#user-form'),
        userIdInput: modal.querySelector('#user_id'),
        usernameInput: modal.querySelector('#username'),
        usernameHiddenInput: modal.querySelector('#username_hidden'),
        passwordInput: modal.querySelector('#password'),
        passwordHelp: modal.querySelector('#password-help'),
        roleSelect: modal.querySelector('#role'),
        fullNameInput: modal.querySelector('#full_name'),
        codeGroup: modal.querySelector('#code-group'),
        codeInput: modal.querySelector('#code'),
        codeLabel: modal.querySelector('#code-label'),
        dobGroup: modal.querySelector('#dob-group'),
        dobInput: modal.querySelector('#date_of_birth'),
    };
    
    function setupModalFor(mode = 'add', data = {}) {
        modalElements.form.reset();
        modalElements.form.action = (mode === 'add') ? '/lt1_education/admin/users/store' : '/lt1_education/admin/users/update';
        
        modalElements.title.textContent = (mode === 'add') ? 'Thêm người dùng mới' : `Sửa thông tin: ${data.username}`;
        modalElements.passwordInput.required = (mode === 'add');
        modalElements.passwordHelp.style.display = (mode === 'add') ? 'none' : 'block';
        modalElements.usernameInput.readOnly = (mode !== 'add');

        if (mode === 'edit') {
            modalElements.userIdInput.value = data.user_id;
            modalElements.usernameInput.value = data.username;
            modalElements.usernameHiddenInput.value = data.username;
            modalElements.fullNameInput.value = data.full_name;
            modalElements.roleSelect.value = data.role;
            modalElements.dobInput.value = data.date_of_birth;
            modalElements.codeInput.value = data.code || '';
        }
        
        updateFieldsByRole(modalElements.roleSelect.value);
        window.openModal('user-modal'); // Sử dụng hàm toàn cục
    }
    
    function updateFieldsByRole(role) {
        // Hiển thị/ẩn ngày sinh
        modalElements.dobGroup.style.display = (role === 'student') ? 'block' : 'none';

        // Hiển thị/ẩn mã số và cập nhật nhãn
        if (role === 'admin') {
            modalElements.codeGroup.style.display = 'none';
            modalElements.codeInput.required = false;
        } else {
            modalElements.codeGroup.style.display = 'block';
            modalElements.codeInput.required = true;
            modalElements.codeLabel.textContent = (role === 'student') ? 'Mã học sinh' : 'Mã nhân viên';
        }
    }

    // --- EVENT LISTENERS ---
    addUserBtn.addEventListener('click', () => setupModalFor('add'));
    modalElements.roleSelect.addEventListener('change', e => updateFieldsByRole(e.target.value));

    tableBody.addEventListener('click', e => {
        const editBtn = e.target.closest('.btn-edit');
        if (editBtn) {
            const userId = editBtn.dataset.id;
            fetch(`/lt1_education/admin/users/edit?id=${userId}`)
                .then(response => response.json())
                .then(data => {
                    const userData = {
                        user_id: data.user_id,
                        username: data.username,
                        role: data.role,
                        full_name: data.student_full_name || data.teacher_full_name,
                        date_of_birth: data.date_of_birth || '',
                        code: data.student_code || data.employee_code
                    };
                    setupModalFor('edit', userData);
                })
                .catch(error => console.error('Lỗi khi lấy dữ liệu người dùng:', error));
        }
    });

    // --- SEARCH LOGIC (GIỮ NGUYÊN) ---
    function removeDiacritics(str) {
        return str.normalize("NFD").replace(/[\u0300-\u036f]/g, "").replace(/đ/g, "d").replace(/Đ/g, "D");
    }

    searchInput.addEventListener('input', e => {
        const searchTerm = removeDiacritics(e.target.value.toLowerCase());
        tableBody.querySelectorAll('tr').forEach(row => {
            const rowText = removeDiacritics(row.textContent.toLowerCase());
            row.style.display = rowText.includes(searchTerm) ? '' : 'none';
        });
    });

    // --- DELETE CONFIRMATION (GIỮ NGUYÊN) ---
    const confirmDeleteBtn = document.getElementById('confirm-delete-btn');
    let userIdToDelete = null;

    tableBody.addEventListener('click', e => {
        const deleteBtn = e.target.closest('.btn-delete');
        if (deleteBtn) {
            userIdToDelete = deleteBtn.dataset.userId;
            window.openModal('delete-confirmation-modal');
        }
    });
    
    confirmDeleteBtn.addEventListener('click', () => {
        fetch('/lt1_education/admin/users/delete', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({ user_id: userIdToDelete })
        })
        .then(res => res.json())
        .then(data => {
            if(data.success) {
                document.getElementById(`user-row-${userIdToDelete}`).remove();
                window.closeModal(document.getElementById('delete-confirmation-modal'));
            } else {
                alert('Lỗi: Không thể xóa người dùng.');
            }
        });
    });
});

