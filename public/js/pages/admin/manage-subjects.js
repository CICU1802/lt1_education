/**
 * JavaScript for Subject Management Page
 */
document.addEventListener('DOMContentLoaded', function() {
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }

    const addSubjectBtn = document.getElementById('add-subject-btn');
    const modal = document.getElementById('subject-modal');
    const tableBody = document.getElementById('subjects-table-body');
    if (!addSubjectBtn || !modal || !tableBody) return;

    // Common modal elements
    const deleteModal = document.getElementById('delete-confirmation-modal');
    const confirmDeleteBtn = deleteModal ? deleteModal.querySelector('#confirm-delete-btn') : null;
    let subjectIdToDelete = null;

    const modalElements = {
        title: modal.querySelector('#subject-modal-title'),
        form: modal.querySelector('#subject-form'),
        subjectIdInput: modal.querySelector('#subject_id'),
        subjectNameInput: modal.querySelector('#subject_name'),
    };

    function setupModalFor(mode = 'add', data = {}) {
        modalElements.form.reset();
        modalElements.form.action = (mode === 'add') ? '/lt1_education/admin/subjects/store' : '/lt1_education/admin/subjects/update';
        modalElements.title.textContent = (mode === 'add') ? 'Thêm môn học mới' : `Chỉnh sửa: ${data.subject_name}`;
        
        if (mode === 'edit') {
            modalElements.subjectIdInput.value = data.subject_id;
            modalElements.subjectNameInput.value = data.subject_name;
        }
        
        window.openModal('subject-modal');
        setTimeout(() => modalElements.subjectNameInput.focus(), 100);
    }

    // Event listener for Add button
    addSubjectBtn.addEventListener('click', () => setupModalFor('add'));

    // Event listeners for Edit and Delete buttons
    tableBody.addEventListener('click', e => {
        const editBtn = e.target.closest('.btn-edit-subject');
        const deleteBtn = e.target.closest('.btn-delete-subject');

        if (editBtn) {
            const subjectId = editBtn.dataset.id;
            fetch(`/lt1_education/admin/subjects/edit?id=${subjectId}`)
                .then(res => res.json())
                .then(data => {
                    if (data) {
                        setupModalFor('edit', data);
                    }
                })
                .catch(err => console.error("Fetch error:", err));
        }

        if (deleteBtn) {
            subjectIdToDelete = deleteBtn.dataset.id;
            const subjectName = deleteBtn.dataset.name;
            
            const messageElement = deleteModal.querySelector('.confirmation-message');
            if(messageElement) {
                messageElement.innerHTML = `Bạn có chắc chắn muốn xóa môn học <strong>"${subjectName}"</strong> không?<br><span class="warning-text">Hành động này không thể hoàn tác!</span>`;
            }
            window.openModal('delete-confirmation-modal');
        }
    });

    // Handle delete confirmation
    if (confirmDeleteBtn) {
        confirmDeleteBtn.addEventListener('click', () => {
            if (subjectIdToDelete) {
                fetch('/lt1_education/admin/subjects/delete', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({ subject_id: subjectIdToDelete })
                })
                .then(res => res.json())
                .then(data => {
                    if(data.success) {
                       document.getElementById(`subject-row-${subjectIdToDelete}`).remove();
                       window.closeModal(deleteModal);
                       subjectIdToDelete = null; // Reset
                    } else {
                       alert('Lỗi: Không thể xóa môn học.');
                    }
                });
            }
        });
    }
});
