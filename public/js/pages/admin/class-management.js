/**
 * Modern Class Management JavaScript
 */
document.addEventListener('DOMContentLoaded', function() {
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }

    const addClassBtn = document.getElementById('add-class-btn');
    const modal = document.getElementById('class-modal');
    if (!addClassBtn || !modal) return;

    // Thêm các biến cho modal xác nhận xóa
    const deleteModal = document.getElementById('delete-confirmation-modal');
    const confirmDeleteBtn = deleteModal ? deleteModal.querySelector('.confirm-btn') : null;
    let classIdToDelete = null;

    const modalElements = {
        title: modal.querySelector('#class-modal-title'),
        form: modal.querySelector('#class-form'),
        classIdInput: modal.querySelector('#class_id'),
        classNameInput: modal.querySelector('#class_name'),
        teacherSelect: modal.querySelector('#homeroom_teacher_id'),
        yearSelect: modal.querySelector('#academic_year_id'),
    };
    
    // Mở modal
    function setupModalFor(mode = 'add', data = {}) {
        modalElements.form.reset();
        modalElements.form.action = (mode === 'add') ? '/lt1_education/admin/classes/store' : '/lt1_education/admin/classes/update';
        modalElements.title.textContent = (mode === 'add') ? 'Thêm lớp học mới' : `Chỉnh sửa: ${data.class_name}`;
        
        if (mode === 'edit') {
            modalElements.classIdInput.value = data.class_id;
            modalElements.classNameInput.value = data.class_name;
            modalElements.teacherSelect.value = data.homeroom_teacher_id;
            modalElements.yearSelect.value = data.academic_year_id;
        }
        
        window.openModal('class-modal');
    }

    // Sự kiện nút Thêm
    addClassBtn.addEventListener('click', () => setupModalFor('add'));

    // Sự kiện nút Sửa và Xóa
    document.getElementById('classes-table-body').addEventListener('click', e => {
        const editBtn = e.target.closest('.btn-edit');
        const deleteBtn = e.target.closest('.btn-delete');

        if (editBtn) {
            const classId = editBtn.dataset.id;
            fetch(`/lt1_education/admin/classes/edit?id=${classId}`)
                .then(res => res.json())
                .then(data => {
                    if (data) {
                        setupModalFor('edit', data);
                    }
                })
                .catch(err => console.error("Fetch error:", err));
        }

        if (deleteBtn) {
            classIdToDelete = deleteBtn.dataset.id;
            const className = deleteBtn.dataset.name;
            
            // Cập nhật thông điệp trong modal và hiển thị nó
            const messageElement = deleteModal.querySelector('.confirmation-message');
            if(messageElement) {
                messageElement.innerHTML = `Bạn có chắc chắn muốn xóa lớp <strong>"${className}"</strong> không?<br><span class="warning-text">Hành động này không thể hoàn tác!</span>`;
            }
            window.openModal('delete-confirmation-modal');
        }
    });
    
    // Xử lý khi nhấn nút xác nhận xóa trong modal
    if (confirmDeleteBtn) {
        confirmDeleteBtn.addEventListener('click', () => {
            if (classIdToDelete) {
                fetch('/lt1_education/admin/classes/delete', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({ class_id: classIdToDelete })
                })
                .then(res => res.json())
                .then(data => {
                    if(data.success) {
                       document.getElementById(`class-row-${classIdToDelete}`).remove();
                       window.closeModal(deleteModal);
                       classIdToDelete = null; // Reset ID
                    } else {
                       alert('Lỗi: Không thể xóa lớp học.');
                    }
                });
            }
        });
    }
    
    // Logic tìm kiếm
    const searchInput = document.getElementById('class-search');
    const tableBody = document.getElementById('classes-table-body');
    searchInput.addEventListener('input', e => {
        const searchTerm = e.target.value.toLowerCase();
        tableBody.querySelectorAll('tr').forEach(row => {
            const rowText = row.textContent.toLowerCase();
            row.style.display = rowText.includes(searchTerm) ? '' : 'none';
        });
    });
});

