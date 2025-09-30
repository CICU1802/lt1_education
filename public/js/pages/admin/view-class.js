/**
 * JavaScript for Class Details Page
 */
document.addEventListener('DOMContentLoaded', function() {
    // Kích hoạt icon
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }

    const studentList = document.getElementById('student-list-tbody');
    if (!studentList) return; // Chỉ chạy code trên trang chi tiết lớp

    // Lấy modal xác nhận xóa chung
    const deleteModal = document.getElementById('delete-confirmation-modal');
    const confirmDeleteBtn = deleteModal ? deleteModal.querySelector('#confirm-delete-btn') : null;
    
    let studentIdToRemove = null;
    let classIdContext = null;

    studentList.addEventListener('click', function(e) {
        const removeBtn = e.target.closest('.btn-remove-student');
        if (removeBtn) {
            studentIdToRemove = removeBtn.dataset.studentId;
            classIdContext = removeBtn.dataset.classId;
            const studentName = removeBtn.dataset.studentName;

            // Tùy chỉnh nội dung modal
            const messageElement = deleteModal.querySelector('.confirmation-message');
            const titleElement = deleteModal.querySelector('.confirmation-title');
            if(messageElement && titleElement) {
                titleElement.textContent = "Xác nhận xóa học sinh";
                messageElement.innerHTML = `Bạn có chắc chắn muốn xóa học sinh <strong>"${studentName}"</strong> ra khỏi lớp không?`;
            }

            // Mở modal
            window.openModal('delete-confirmation-modal');
        }
    });

    // Xử lý khi nhấn nút xác nhận trong modal
    if (confirmDeleteBtn) {
        confirmDeleteBtn.addEventListener('click', function() {
            if (studentIdToRemove && classIdContext) {
                
                fetch('/lt1_education/admin/classes/remove-student', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        student_id: studentIdToRemove,
                        class_id: classIdContext
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Xóa hàng khỏi bảng trên giao diện
                        const rowToRemove = document.getElementById(`student-row-${studentIdToRemove}`);
                        if (rowToRemove) {
                            rowToRemove.remove();
                        }
                        // Cập nhật lại sĩ số
                        const studentCountEl = document.getElementById('student-count');
                        if(studentCountEl){
                            studentCountEl.textContent = parseInt(studentCountEl.textContent) - 1;
                        }

                        window.closeModal(deleteModal);
                    } else {
                        alert('Lỗi: Không thể xóa học sinh. Vui lòng thử lại.');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Đã có lỗi xảy ra.');
                })
                .finally(() => {
                    // Reset biến
                    studentIdToRemove = null;
                    classIdContext = null;
                });
            }
        });
    }
});
