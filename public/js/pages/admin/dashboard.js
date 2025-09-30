document.addEventListener('DOMContentLoaded', function() {
    // Kích hoạt icon
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }

    // Animate cards on load
    const cards = document.querySelectorAll('.stat-card, .widget-card');
    cards.forEach((card, index) => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(20px)';
        
        setTimeout(() => {
            card.style.transition = 'opacity 0.5s ease-out, transform 0.5s ease-out';
            card.style.opacity = '1';
            card.style.transform = 'translateY(0)';
        }, index * 80);
    });
    
    // Logic xóa hoạt động
    document.querySelectorAll('.dismiss-activity').forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            const activityItem = this.closest('.activity-item');
            const logId = this.dataset.logId;

            activityItem.style.transition = 'all 0.4s ease';
            activityItem.style.opacity = '0.5';
            
            fetch('/lt1_education/admin/activities/delete', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ log_id: logId })
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Server responded with an error.');
                }
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    activityItem.style.transform = 'translateX(20px)';
                    setTimeout(() => {
                        activityItem.remove();
                    }, 400);
                } else {
                    alert('Không thể xóa hoạt động. Vui lòng thử lại.');
                    activityItem.style.opacity = '1';
                }
            })
            .catch(error => {
                console.error('Error deleting activity:', error);
                alert('Đã có lỗi xảy ra khi xóa hoạt động.');
                activityItem.style.opacity = '1';
            });
        });
    });
});
