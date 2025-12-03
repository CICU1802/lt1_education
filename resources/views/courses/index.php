<?php

$pageTitle = 'Khóa học - LT1 Education';
// Assets đã được đăng ký trong CourseController::index()
// Không cần $additionalCSS và $additionalJS nữa

ob_start();
?>

<section class="courses-hero">
    <div class="courses-hero__content">
        <p class="landing-eyebrow">Khóa học chất lượng</p>
        <h1 class="courses-hero__title">Chương trình đào tạo toàn diện</h1>
        <p class="courses-hero__subtitle">
            Từ nền tảng đến chuyên sâu, với đội ngũ giáo viên giàu kinh nghiệm và phương pháp giảng dạy hiện đại.
        </p>
    </div>
</section>

<!-- Grade Level Filter -->
<section class="courses-filter">
    <div class="courses-filter__container">
        <h3>Lọc theo khối lớp</h3>
        <div class="filter-tabs" role="tablist">
            <button class="filter-tab filter-tab--active" data-grade="all" role="tab">
                Tất cả
            </button>
            <button class="filter-tab" data-grade="6-8" role="tab">
                Khối 6-8
            </button>
            <button class="filter-tab" data-grade="9" role="tab">
                Khối 9
            </button>
            <button class="filter-tab" data-grade="10-11" role="tab">
                Khối 10-11
            </button>
            <button class="filter-tab" data-grade="12" role="tab">
                Khối 12
            </button>
            <button class="filter-tab" data-grade="tc" role="tab">
                <?= get_icon('star'); ?>
                Chuyên / TC
            </button>
        </div>
    </div>
</section>

<?php
// Course data structure based on the markdown file
$coursesData = [
    [
        'grade' => '7',
        'title' => 'Toán 7',
        'code' => '7T',
        'subjects' => ['Toán'],
        'teachers' => ['Thầy Nguyễn Gia Bảo'],
        'schedule' => [
            'Thứ 3: 17:30 - 19:30 (Lớp 7T)',
            'Thứ 5: 17:30 - 19:30 (Lớp 7T1)'
        ],
        'price' => 600000,
        'discount_info' => [
            'early' => 200000,
            'group_2' => '10%',
            'group_3plus' => '15%',
            'multi_subject_2' => '10%',
            'multi_subject_3plus' => '15%'
        ]
    ],
    [
        'grade' => '8',
        'title' => 'Toán & Văn 8',
        'code' => '8T, 8V',
        'subjects' => ['Toán', 'Văn'],
        'teachers' => ['Thầy Nguyễn Gia Bảo (Toán)', 'Thầy Chou Kiệt Hoàng (Văn)'],
        'schedule' => [
            'Toán: Thứ 2, 4, 6 (17:30 - 21:15)',
            'Văn: Thứ 7 (17:30 - 21:15)'
        ],
        'price' => 600000,
        'discount_info' => [
            'early' => 200000,
            'group_2' => '10%',
            'group_3plus' => '15%',
            'multi_subject_2' => '10%',
            'multi_subject_3plus' => '15%'
        ]
    ],
    [
        'grade' => '9',
        'title' => 'Toán & Văn 9',
        'code' => '9T, 9V',
        'subjects' => ['Toán (Đại số & Hình học)', 'Văn'],
        'teachers' => ['Thầy Võ Hữu Lê Trung (Đại số)', 'Cô Nguyễn Tường Vy (Hình học)', 'Thầy Chou Kiệt Hoàng (Văn)'],
        'schedule' => [
            'Đại số: Thứ 4 (17:30 - 21:15)',
            'Hình học: Thứ 2, 6 (17:30 - 19:30)',
            'Văn: Chủ Nhật (14:00 - 17:00)'
        ],
        'price' => 700000,
        'discount_info' => [
            'early' => 200000,
            'group_2' => '10%',
            'group_3plus' => '15%',
            'multi_subject_2' => '10%',
            'multi_subject_3plus' => '15%'
        ]
    ],
    [
        'grade' => '10',
        'title' => 'Lớp 10 - Toán, Lý, Hóa',
        'code' => '10T, 10L, 10H',
        'subjects' => ['Toán', 'Lý', 'Hóa'],
        'teachers' => [
            'Cô Phương, Thầy Đạt, Thầy Trung (Toán)',
            'Thầy Nam, Cô Oanh (Lý)',
            'Cô Vy (Hóa)'
        ],
        'schedule' => [
            'Toán: Thứ 2, 3, 5 (17:30 - 21:15)',
            'Lý: Thứ 6, CN (17:30 - 21:15)',
            'Hóa: Thứ 3, 5, CN (17:30 - 19:30)'
        ],
        'price' => 700000,
        'discount_info' => [
            'early' => 200000,
            'group_2' => '10%',
            'group_3plus' => '15%',
            'multi_subject_2' => '10%',
            'multi_subject_3plus' => '15%'
        ]
    ],
    [
        'grade' => '11',
        'title' => 'Lớp 11 - Toán, Lý, Hóa',
        'code' => '11T, 11L, 11H',
        'subjects' => ['Toán', 'Lý', 'Hóa'],
        'teachers' => [
            'Thầy Trung, Cô Phương, Thầy Đạt (Toán)',
            'Cô Oanh (Lý)',
            'Cô Vy (Hóa)'
        ],
        'schedule' => [
            'Toán: Thứ 2, 3, 5, 6 (17:30 - 21:15)',
            'Lý: Thứ 4 (17:30 - 21:15)',
            'Hóa: Thứ 3, 5 (19:30 - 21:15)'
        ],
        'price' => 700000,
        'discount_info' => [
            'early' => 200000,
            'group_2' => '10%',
            'group_3plus' => '15%',
            'multi_subject_2' => '10%',
            'multi_subject_3plus' => '15%'
        ]
    ],
    [
        'grade' => '12',
        'title' => 'Lớp 12 - Toán, Lý',
        'code' => '12T, 12L',
        'subjects' => ['Toán', 'Lý'],
        'teachers' => [
            'Thầy Trung, Thầy Quang, Thầy Đạt, Cô Phương, Thầy Nghĩa (Toán)',
            'Thầy Sơn (Lý)'
        ],
        'schedule' => [
            'Toán: Thứ 3, 4, 5, 6, 7 (17:30 - 21:15)',
            'Lý: Chủ Nhật (14:00 - 17:00)'
        ],
        'price' => ['Toán: 800.000đ', 'Lý: 700.000đ'],
        'discount_info' => [
            'early' => 200000,
            'group_2' => '10%',
            'group_3plus' => '15%',
            'multi_subject_2' => '10%',
            'multi_subject_3plus' => '15%'
        ]
    ],
    [
        'grade' => 'TC',
        'title' => 'Chuyên / Tăng cường',
        'code' => '8TC, 9TC, 10TC, 10NC',
        'subjects' => ['Toán chuyên sâu'],
        'teachers' => ['Thầy Trung, Thầy Bảo, Thầy Quang'],
        'schedule' => [
            'Lớp TC: Chủ Nhật (8:30 - 11:30 & 14:00 - 17:00)',
            'Lớp 10NC: Thứ 7 (17:30 - 21:15)'
        ],
        'price' => 1200000,
        'price_note' => '/buổi (3 tiếng)',
        'discount_info' => [
            'early' => 200000,
            'group_2' => '10%',
            'group_3plus' => '15%',
            'multi_subject_2' => '10%',
            'multi_subject_3plus' => '15%'
        ]
    ]
];
?>

<!-- Courses Grid -->
<section class="courses-section">
    <div class="courses-grid" id="coursesGrid">
        <?php foreach ($coursesData as $course): ?>
            <article class="course-card" data-grade="<?= htmlspecialchars($course['grade']); ?>">
                <div class="course-card__glow"></div>
                
                <!-- Badge -->
                <div class="course-card__badge">
                    <?php if ($course['grade'] === 'TC'): ?>
                        <?= get_icon('star'); ?>
                        <span>Chuyên</span>
                    <?php else: ?>
                        <span>Khối <?= htmlspecialchars($course['grade']); ?></span>
                    <?php endif; ?>
                </div>

                <!-- Header -->
                <div class="course-card__header">
                    <h3 class="course-card__title"><?= htmlspecialchars($course['title']); ?></h3>
                    <p class="course-card__code"><?= htmlspecialchars($course['code']); ?></p>
                </div>

                <!-- Subjects -->
                <div class="course-card__section">
                    <div class="course-card__icon"><?= get_icon('book-open'); ?></div>
                    <div class="course-card__content">
                        <h4>Môn học</h4>
                        <ul class="course-card__list">
                            <?php foreach ($course['subjects'] as $subject): ?>
                                <li><?= htmlspecialchars($subject); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>

                <!-- Teachers -->
                <div class="course-card__section">
                    <div class="course-card__icon"><?= get_icon('user'); ?></div>
                    <div class="course-card__content">
                        <h4>Giáo viên</h4>
                        <ul class="course-card__list course-card__list--teachers">
                            <?php foreach ($course['teachers'] as $teacher): ?>
                                <li><?= htmlspecialchars($teacher); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>

                <!-- Schedule -->
                <div class="course-card__section">
                    <div class="course-card__icon"><?= get_icon('clock'); ?></div>
                    <div class="course-card__content">
                        <h4>Lịch học</h4>
                        <ul class="course-card__list">
                            <?php foreach ($course['schedule'] as $time): ?>
                                <li><?= htmlspecialchars($time); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>

                <!-- Price -->
                <div class="course-card__price">
                    <?php if (is_array($course['price'])): ?>
                        <?php foreach ($course['price'] as $priceItem): ?>
                            <div class="price-item"><?= htmlspecialchars($priceItem); ?></div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <span class="price-amount"><?= number_format($course['price']); ?>đ</span>
                        <span class="price-period">/tháng<?= isset($course['price_note']) ? ' ' . $course['price_note'] : ''; ?></span>
                    <?php endif; ?>
                </div>

                <!-- Discounts -->
                <div class="course-card__discounts">
                    <h4><?= get_icon('tag'); ?> Ưu đãi</h4>
                    <ul class="discount-list">
                        <li>
                            <span class="discount-badge">-<?= number_format($course['discount_info']['early']); ?>đ</span>
                            Đóng trước ngày 15
                        </li>
                        <li>
                            <span class="discount-badge"><?= $course['discount_info']['group_2']; ?></span>
                            Nhóm 2 HS
                        </li>
                        <li>
                            <span class="discount-badge"><?= $course['discount_info']['group_3plus']; ?></span>
                            Nhóm 3+ HS
                        </li>
                        <li>
                            <span class="discount-badge"><?= $course['discount_info']['multi_subject_2']; ?></span>
                            Đăng ký 2 môn
                        </li>
                    </ul>
                </div>

                <!-- CTA Button -->
                <a href="#register" class="course-card__cta">
                    Đăng ký tư vấn
                    <?= get_icon('arrow-right'); ?>
                </a>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<!-- Registration Section -->
<section class="courses-register" id="register">
    <div class="register-card">
        <div class="register-card__header">
            <h2>Đăng ký tư vấn ngay</h2>
            <p>Để lại thông tin, chúng tôi sẽ liên hệ tư vấn chi tiết về chương trình học phù hợp</p>
        </div>
        
        <form class="register-form" id="registerForm">
            <div class="form-row">
                <div class="form-group">
                    <label for="studentName">Họ tên học sinh <span class="required">*</span></label>
                    <input 
                        type="text" 
                        id="studentName" 
                        name="student_name" 
                        placeholder="Nguyễn Văn A" 
                        required
                    >
                </div>
                
                <div class="form-group">
                    <label for="parentName">Họ tên phụ huynh <span class="required">*</span></label>
                    <input 
                        type="text" 
                        id="parentName" 
                        name="parent_name" 
                        placeholder="Trần Thị B" 
                        required
                    >
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="phone">Số điện thoại (Zalo) <span class="required">*</span></label>
                    <input 
                        type="tel" 
                        id="phone" 
                        name="phone" 
                        placeholder="09xxxxxxxx" 
                        pattern="[0-9]{10}"
                        required
                    >
                </div>
                
                <div class="form-group">
                    <label for="gradeLevel">Khối lớp quan tâm</label>
                    <select id="gradeLevel" name="grade_level">
                        <option value="">-- Chọn khối lớp --</option>
                        <option value="7">Lớp 7</option>
                        <option value="8">Lớp 8</option>
                        <option value="9">Lớp 9</option>
                        <option value="10">Lớp 10</option>
                        <option value="11">Lớp 11</option>
                        <option value="12">Lớp 12</option>
                        <option value="TC">Chuyên / Tăng cường</option>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label for="courses">Khóa học quan tâm</label>
                <div class="checkbox-group">
                    <?php foreach ($coursesData as $course): ?>
                        <label class="checkbox-label">
                            <input 
                                type="checkbox" 
                                name="courses[]" 
                                value="<?= htmlspecialchars($course['code']); ?>"
                            >
                            <span><?= htmlspecialchars($course['title']); ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="form-group">
                <label for="message">Lời nhắn hoặc câu hỏi</label>
                <textarea 
                    id="message" 
                    name="message" 
                    rows="4" 
                    placeholder="Vui lòng tư vấn thêm về lộ trình học cho con..."
                ></textarea>
            </div>

            <button type="submit" class="btn btn-primary btn-large">
                Gửi đăng ký ngay
                <?= get_icon('send'); ?>
            </button>
        </form>

        <div class="register-success" id="registerSuccess" style="display: none;">
            <div class="success-icon"><?= get_icon('check-circle'); ?></div>
            <h3>Đăng ký thành công!</h3>
            <p>Cảm ơn bạn đã quan tâm đến LT1 Education. Chúng tôi sẽ liên hệ lại trong thời gian sớm nhất.</p>
            <button class="btn btn-secondary" onclick="resetForm()">Đăng ký thêm</button>
        </div>
    </div>
</section>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/landing-shell.php';
?>
