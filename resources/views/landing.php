<?php

$pageTitle = 'LT1 Education - Nâng tầm học tập cá nhân hoá';
$pageScripts = isset($pageScripts) && is_array($pageScripts) ? $pageScripts : [];

ob_start();
?>

<section class="landing-hero">
	<div class="landing-hero__content">
		<p class="landing-eyebrow">Hệ sinh thái giáo dục thông minh</p>
		<h1 class="landing-hero__title">Trao tương lai vững chắc cho học trò với lộ trình học cá nhân hóa</h1>
		<p class="landing-hero__subtitle">
			LT1 Education kết nối giáo viên và học sinh qua hệ thống quản lý học tập đồng bộ, dữ liệu realtime và cố vấn
			chuyên sâu cho mỗi lộ trình.
		</p>
		<div class="landing-cta">
			<a class="btn btn-primary" href="<?= url_for('/courses'); ?>">Xem khóa học</a>
			<a class="btn btn-secondary" href="#programs">Khám phá chương trình</a>
		</div>
	</div>
	<div class="landing-hero__visual" aria-hidden="true">
		<div class="landing-hero__glow"></div>
		<img src="<?= htmlspecialchars(asset_url('assets/images/logo/logo.jpg')) ?>" alt="Biểu trưng LT1 Education">
	</div>
</section>

<section class="landing-section" id="programs">
	<div class="landing-section__header">
		<p class="landing-eyebrow">Lộ trình học tập</p>
		<h2>Chương trình luyện thi &amp; bổ trợ toàn diện</h2>
		<p>Chúng tôi thiết kế lộ trình riêng cho từng cấp độ từ nền tảng đến chuyên sâu, đảm bảo học sinh đạt mục tiêu
			quan trọng trong từng giai đoạn.</p>
	</div>
	<div class="landing-feature-grid">
		<article class="landing-feature-card">
			<h3>Luyện thi chuyển cấp THCS &amp; THPT</h3>
			<p>Ôn luyện trọng tâm theo cấu trúc đề, cập nhật nhanh thay đổi từ Sở GD&amp;ĐT cùng kho đề chuẩn hóa.</p>
		</article>
		<article class="landing-feature-card">
			<h3>Bồi dưỡng học sinh giỏi</h3>
			<p>Chuyên đề nâng cao Toán - Lý - Hóa - Sinh với đội ngũ giáo viên &quot;format&quot; tuyển chọn từ trường
				chuyên.</p>
		</article>
		<article class="landing-feature-card">
			<h3>Lộ trình cá nhân hoá</h3>
			<p>Phân tích dữ liệu học tập, đề xuất kế hoạch theo tuần và nhắc học tự động qua app &amp; Zalo.</p>
		</article>
		<article class="landing-feature-card">
			<h3>Kỹ năng mềm &amp; định hướng</h3>
			<p>Workshop kỹ năng thuyết trình, quản lý thời gian và tư vấn chọn ngành từ cố vấn giàu kinh nghiệm.</p>
		</article>
	</div>
</section>

<section class="landing-section landing-section--accent" id="team">
	<div class="landing-section__header">
		<p class="landing-eyebrow">Đội ngũ giáo viên</p>
		<h2>Những người truyền cảm hứng tại LT1 Education</h2>
		<p>Hơn 30 giáo viên chuyên môn cao, luôn đồng hành cùng học sinh trong từng cột mốc học tập.</p>
	</div>

	<!-- Glassmorphism Grid -->
	<div class="teacher-grid" role="list">
		<article class="teacher-glass-card" data-teacher="1" tabindex="0" role="listitem">
			<div class="teacher-glass-card__glow"></div>
			<figure class="teacher-glass-card__avatar">
				<img src="<?= htmlspecialchars(asset_url('assets/images/teachers/teacher-1.svg')) ?>"
					alt="Thầy Võ Hữu Lê Trung">
			</figure>
			<div class="teacher-glass-card__info">
				<h3>Thầy Võ Hữu Lê Trung</h3>
				<p class="teacher-glass-card__title">Giáo viên Chuyên Toán</p>
				<div class="teacher-glass-card__rating">
					<?= get_icon('star'); ?>
					<span>5.0</span>
				</div>
			</div>
		</article>

		<article class="teacher-glass-card" data-teacher="2" tabindex="0" role="listitem">
			<div class="teacher-glass-card__glow"></div>
			<figure class="teacher-glass-card__avatar">
				<img src="<?= htmlspecialchars(asset_url('assets/images/teachers/teacher-2.svg')) ?>"
					alt="Cô Lê Nguyễn Uyên Phương">
			</figure>
			<div class="teacher-glass-card__info">
				<h3>Cô Lê Nguyễn Uyên Phương</h3>
				<p class="teacher-glass-card__title">Giáo viên Toán học</p>
				<div class="teacher-glass-card__rating">
					<?= get_icon('star'); ?>
					<span>5.0</span>
				</div>
			</div>
		</article>

		<article class="teacher-glass-card" data-teacher="3" tabindex="0" role="listitem">
			<div class="teacher-glass-card__glow"></div>
			<figure class="teacher-glass-card__avatar">
				<img src="<?= htmlspecialchars(asset_url('assets/images/teachers/teacher-3.svg')) ?>"
					alt="Thầy Trần Nhật Quang">
			</figure>
			<div class="teacher-glass-card__info">
				<h3>Thầy Trần Nhật Quang</h3>
				<p class="teacher-glass-card__title">Giáo viên Chuyên Toán</p>
				<div class="teacher-glass-card__rating">
					<?= get_icon('star'); ?>
					<span>5.0</span>
				</div>
			</div>
		</article>

		<article class="teacher-glass-card" data-teacher="4" tabindex="0" role="listitem">
			<div class="teacher-glass-card__glow"></div>
			<figure class="teacher-glass-card__avatar">
				<img src="<?= htmlspecialchars(asset_url('assets/images/teachers/teacher-4.svg')) ?>"
					alt="Thầy Hà Văn Phước">
			</figure>
			<div class="teacher-glass-card__info">
				<h3>Thầy Hà Văn Phước</h3>
				<p class="teacher-glass-card__title">Giáo viên Chuyên Sinh</p>
				<div class="teacher-glass-card__rating">
					<?= get_icon('star'); ?>
					<span>5.0</span>
				</div>
			</div>
		</article>

		<article class="teacher-glass-card" data-teacher="5" tabindex="0" role="listitem">
			<div class="teacher-glass-card__glow"></div>
			<figure class="teacher-glass-card__avatar">
				<img src="<?= htmlspecialchars(asset_url('assets/images/teachers/teacher-1.svg')) ?>"
					alt="Thầy Nguyễn Gia Bảo">
			</figure>
			<div class="teacher-glass-card__info">
				<h3>Thầy Nguyễn Gia Bảo</h3>
				<p class="teacher-glass-card__title">Giáo viên Toán học</p>
				<div class="teacher-glass-card__rating">
					<?= get_icon('star'); ?>
					<span>5.0</span>
				</div>
			</div>
		</article>

		<article class="teacher-glass-card" data-teacher="6" tabindex="0" role="listitem">
			<div class="teacher-glass-card__glow"></div>
			<figure class="teacher-glass-card__avatar">
				<img src="<?= htmlspecialchars(asset_url('assets/images/teachers/teacher-2.svg')) ?>"
					alt="Thầy Nguyễn Sĩ Đạt">
			</figure>
			<div class="teacher-glass-card__info">
				<h3>Thầy Nguyễn Sĩ Đạt</h3>
				<p class="teacher-glass-card__title">Giáo viên Toán học</p>
				<div class="teacher-glass-card__rating">
					<?= get_icon('star'); ?>
					<span>5.0</span>
				</div>
			</div>
		</article>

		<article class="teacher-glass-card" data-teacher="7" tabindex="0" role="listitem">
			<div class="teacher-glass-card__glow"></div>
			<figure class="teacher-glass-card__avatar">
				<img src="<?= htmlspecialchars(asset_url('assets/images/teachers/teacher-3.svg')) ?>"
					alt="Cô Định Thị Kiều Oanh">
			</figure>
			<div class="teacher-glass-card__info">
				<h3>Cô Định Thị Kiều Oanh</h3>
				<p class="teacher-glass-card__title">Giáo viên Vật Lý</p>
				<div class="teacher-glass-card__rating">
					<?= get_icon('star'); ?>
					<span>5.0</span>
				</div>
			</div>
		</article>

		<article class="teacher-glass-card" data-teacher="8" tabindex="0" role="listitem">
			<div class="teacher-glass-card__glow"></div>
			<figure class="teacher-glass-card__avatar">
				<img src="<?= htmlspecialchars(asset_url('assets/images/teachers/teacher-4.svg')) ?>"
					alt="Cô Nguyễn Tường Vy">
			</figure>
			<div class="teacher-glass-card__info">
				<h3>Cô Nguyễn Tường Vy</h3>
				<p class="teacher-glass-card__title">Giáo viên Toán học</p>
				<div class="teacher-glass-card__rating">
					<?= get_icon('star'); ?>
					<span>5.0</span>
				</div>
			</div>
		</article>

		<article class="teacher-glass-card" data-teacher="9" tabindex="0" role="listitem">
			<div class="teacher-glass-card__glow"></div>
			<figure class="teacher-glass-card__avatar">
				<img src="<?= htmlspecialchars(asset_url('assets/images/teachers/teacher-1.svg')) ?>"
					alt="Cô Trần Thị Thúy Vy">
			</figure>
			<div class="teacher-glass-card__info">
				<h3>Cô Trần Thị Thúy Vy</h3>
				<p class="teacher-glass-card__title">Giáo viên Hóa học</p>
				<div class="teacher-glass-card__rating">
					<?= get_icon('star'); ?>
					<span>5.0</span>
				</div>
			</div>
		</article>

		<article class="teacher-glass-card" data-teacher="10" tabindex="0" role="listitem">
			<div class="teacher-glass-card__glow"></div>
			<figure class="teacher-glass-card__avatar">
				<img src="<?= htmlspecialchars(asset_url('assets/images/teachers/teacher-2.svg')) ?>"
					alt="Thầy Chou Kiệt Hoàng">
			</figure>
			<div class="teacher-glass-card__info">
				<h3>Thầy Chou Kiệt Hoàng</h3>
				<p class="teacher-glass-card__title">Giáo viên Ngữ Văn</p>
				<div class="teacher-glass-card__rating">
					<?= get_icon('star'); ?>
					<span>5.0</span>
				</div>
			</div>
		</article>
	</div>

	<!-- Modal Overlay -->
	<div class="teacher-modal" data-modal hidden>
		<div class="teacher-modal__backdrop"></div>
		<div class="teacher-modal__container">
			<button class="teacher-modal__close" aria-label="Đóng">
				<?= get_icon('x'); ?>
			</button>
			<div class="teacher-modal__content">
				<div class="teacher-modal__header">
					<figure class="teacher-modal__avatar">
						<img src="" alt="">
					</figure>
					<div class="teacher-modal__meta">
						<h3 class="teacher-modal__name"></h3>
						<p class="teacher-modal__title"></p>
						<div class="teacher-modal__rating">
							<?= get_icon('star'); ?>
							<span></span>
						</div>
					</div>
				</div>

				<div class="teacher-modal__tabs">
					<button class="teacher-modal__tab teacher-modal__tab--active" data-tab="bio">Giới thiệu</button>
					<button class="teacher-modal__tab" data-tab="achievements">Thành tích</button>
					<button class="teacher-modal__tab" data-tab="schedule">Lịch dạy</button>
				</div>

				<div class="teacher-modal__body">
					<div class="teacher-modal__panel teacher-modal__panel--active" data-panel="bio"></div>
					<div class="teacher-modal__panel" data-panel="achievements"></div>
					<div class="teacher-modal__panel" data-panel="schedule"></div>
				</div>
			</div>
		</div>
	</div>
</section>

<section class="landing-section" id="register">
	<div class="landing-section__header">
		<p class="landing-eyebrow">Cách thức ghi danh</p>
		<h2>Đăng ký học dễ dàng trong 03 bước</h2>
		<p>Đội ngũ tư vấn LT1 luôn sẵn sàng đồng hành cùng phụ huynh và học sinh trong toàn bộ hành trình học tập.</p>
	</div>
	<div class="landing-register">
		<div class="landing-register__card">
			<h3>1. Nhắn tin fanpage</h3>
			<p>Liên hệ Fanpage LT1 Education để được tư vấn nhanh và xét trình độ đầu vào.</p>
		</div>
		<div class="landing-register__card">
			<h3>2. Hotline &amp; Zalo</h3>
			<p>
				Hotline/Zalo 1: <a href="tel:0799468281">0799 468 281</a><br>
				Hotline/Zalo 2: <a href="tel:0907090552">0907 090 552</a>
			</p>
		</div>
		<div class="landing-register__card">
			<h3>3. Gặp trực tiếp</h3>
			<p>
				382/7 Nguyễn Thị Minh Khai, Phường Bàn Cờ, Quận 3, TP.HCM<br>
				Thời gian: 16h00 - 21h00 (Thứ 2 đến Thứ 7)
			</p>
		</div>
	</div>
	<div class="landing-register__cta">
		<p>Chỉ cần chia sẻ mục tiêu học tập, chúng tôi sẽ đề xuất lộ trình phù hợp và gửi chi tiết khóa học trong 24
			giờ.</p>
		<a class="btn btn-primary" href="mailto:hocthem.lt1education@gmail.com">Nhận tư vấn ngay</a>
	</div>
</section>

<?php
$content = ob_get_clean();
include __DIR__ . '/layouts/landing-shell.php';
?>