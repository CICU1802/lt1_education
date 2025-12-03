/**
 * Courses Page JavaScript
 * Handles filtering and registration form
 */

document.addEventListener('DOMContentLoaded', function() {
    initCourseFilter();
    initRegistrationForm();
});

/**
 * Initialize course filter functionality
 */
function initCourseFilter() {
    const filterTabs = document.querySelectorAll('.filter-tab');
    const courseCards = document.querySelectorAll('.course-card');

    filterTabs.forEach(tab => {
        tab.addEventListener('click', function() {
            const gradeFilter = this.getAttribute('data-grade');

            // Update active tab
            filterTabs.forEach(t => t.classList.remove('filter-tab--active'));
            this.classList.add('filter-tab--active');

            // Filter cards with animation
            courseCards.forEach((card, index) => {
                const cardGrade = card.getAttribute('data-grade');
                
                // Add fade out
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';

                setTimeout(() => {
                    if (gradeFilter === 'all') {
                        card.style.display = 'block';
                    } else if (gradeFilter === '6-8' && ['6', '7', '8'].includes(cardGrade)) {
                        card.style.display = 'block';
                    } else if (gradeFilter === '10-11' && ['10', '11'].includes(cardGrade)) {
                        card.style.display = 'block';
                    } else if (gradeFilter === 'tc' && cardGrade === 'TC') {
                        card.style.display = 'block';
                    } else if (gradeFilter === cardGrade) {
                        card.style.display = 'block';
                    } else {
                        card.style.display = 'none';
                    }

                    // Fade in visible cards
                    if (card.style.display === 'block') {
                        setTimeout(() => {
                            card.style.opacity = '1';
                            card.style.transform = 'translateY(0)';
                        }, index * 50);
                    }
                }, 200);
            });

            // Scroll to courses grid smoothly
            setTimeout(() => {
                document.getElementById('coursesGrid').scrollIntoView({ 
                    behavior: 'smooth', 
                    block: 'start' 
                });
            }, 300);
        });
    });
}

/**
 * Initialize registration form
 */
function initRegistrationForm() {
    const form = document.getElementById('registerForm');
    const successDiv = document.getElementById('registerSuccess');

    if (!form) return;

    form.addEventListener('submit', function(e) {
        e.preventDefault();

        // Get form data
        const formData = new FormData(form);
        const data = {
            student_name: formData.get('student_name'),
            parent_name: formData.get('parent_name'),
            phone: formData.get('phone'),
            grade_level: formData.get('grade_level'),
            courses: formData.getAll('courses[]'),
            message: formData.get('message')
        };

        // Validate phone number
        const phonePattern = /^[0-9]{10}$/;
        if (!phonePattern.test(data.phone)) {
            alert('Số điện thoại không hợp lệ. Vui lòng nhập 10 chữ số.');
            return;
        }

        // Show loading state
        const submitButton = form.querySelector('button[type="submit"]');
        const originalText = submitButton.innerHTML;
        submitButton.disabled = true;
        submitButton.innerHTML = 'Đang gửi...';

        // Simulate API call (replace with actual API endpoint)
        setTimeout(() => {
            // Log data (in production, send to server)
            console.log('Registration data:', data);

            // Show success message
            form.style.display = 'none';
            successDiv.style.display = 'block';

            // Restore button state
            submitButton.disabled = false;
            submitButton.innerHTML = originalText;

            // Send to console or backend
            sendRegistration(data);
        }, 1500);
    });
}

/**
 * Send registration data to backend
 * @param {Object} data - Registration form data
 */
function sendRegistration(data) {
    // TODO: Implement actual API call
    // fetch('/api/course-registration', {
    //     method: 'POST',
    //     headers: {
    //         'Content-Type': 'application/json'
    //     },
    //     body: JSON.stringify(data)
    // })
    // .then(response => response.json())
    // .then(result => {
    //     console.log('Success:', result);
    // })
    // .catch(error => {
    //     console.error('Error:', error);
    // });

    console.log('Registration submitted:', data);
}

/**
 * Reset form and show it again
 */
function resetForm() {
    const form = document.getElementById('registerForm');
    const successDiv = document.getElementById('registerSuccess');

    form.reset();
    form.style.display = 'block';
    successDiv.style.display = 'none';

    // Scroll to form
    form.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

/**
 * Smooth scroll to anchor links
 */
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function(e) {
        const href = this.getAttribute('href');
        if (href === '#') return;

        e.preventDefault();
        const target = document.querySelector(href);
        if (target) {
            target.scrollIntoView({ 
                behavior: 'smooth', 
                block: 'start' 
            });
        }
    });
});

/**
 * Add animation on scroll
 */
const observerOptions = {
    threshold: 0.1,
    rootMargin: '0px 0px -50px 0px'
};

const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            entry.target.style.opacity = '1';
            entry.target.style.transform = 'translateY(0)';
        }
    });
}, observerOptions);

// Observe course cards
document.querySelectorAll('.course-card').forEach(card => {
    card.style.opacity = '0';
    card.style.transform = 'translateY(30px)';
    card.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
    observer.observe(card);
});
