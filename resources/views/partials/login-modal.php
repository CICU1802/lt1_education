<!-- Login Modal -->
<div class="auth-modal" id="loginModal" aria-hidden="true">
    <div class="auth-modal__backdrop" data-close-modal></div>
    <div class="auth-modal__container">
        <button class="auth-modal__close" data-close-modal aria-label="Đóng">
            <?= get_icon('x'); ?>
        </button>

        <div class="auth-card auth-modal__card">
            <header class="auth-card__header">
                <div class="auth-brand__logo" style="width: 60px; height: 60px; margin-bottom: 1rem;">
                    <img src="<?= htmlspecialchars(asset_url('assets/images/logo/logo.jpg')) ?>"
                        alt="LT1 Education Logo">
                </div>
                <h2 class="auth-card__title" style="font-size: 1.5rem;">Đăng nhập</h2>
                <p class="auth-card__subtitle">Chào mừng trở lại! Vui lòng đăng nhập để tiếp tục.</p>
            </header>

            <div class="auth-card__messages" id="loginMessages"></div>

            <form class="auth-form" id="loginForm" method="post" action="<?= htmlspecialchars(url_for('auth/login')) ?>"
                novalidate>
                <div class="form-control">
                    <label for="modal_identifier">Email hoặc mã đăng nhập</label>
                    <input type="text" id="modal_identifier" name="identifier" placeholder="admin@lt1.edu.vn" required>
                </div>

                <div class="form-control">
                    <label for="modal_password">Mật khẩu</label>
                    <input type="password" id="modal_password" name="password" placeholder="••••••••" required>
                </div>

                <button type="submit" class="btn btn-primary btn-lg btn-block">Đăng nhập</button>
            </form>
        </div>
    </div>
</div>

<style>
    .auth-modal {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        z-index: 1000;
        display: flex;
        align-items: center;
        justify-content: center;
        opacity: 0;
        visibility: hidden;
        transition: all 0.3s ease;
    }

    .auth-modal.is-open {
        opacity: 1;
        visibility: visible;
    }

    .auth-modal__backdrop {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.6);
        backdrop-filter: blur(4px);
    }

    .auth-modal__container {
        position: relative;
        z-index: 1001;
        width: 100%;
        max-width: 420px;
        padding: 1rem;
        transform: translateY(20px);
        transition: transform 0.3s ease;
    }

    .auth-modal.is-open .auth-modal__container {
        transform: translateY(0);
    }

    .auth-modal__close {
        position: absolute;
        top: -40px;
        right: 0;
        background: none;
        border: none;
        color: white;
        cursor: pointer;
        padding: 0.5rem;
        opacity: 0.8;
        transition: opacity 0.2s;
    }

    .auth-modal__close:hover {
        opacity: 1;
    }

    .auth-modal__card {
        background: rgba(255, 255, 255, 0.15) !important;
        /* Slightly more opaque for modal */
        backdrop-filter: blur(20px) saturate(180%) !important;
        border: 1px solid rgba(255, 255, 255, 0.2) !important;
        box-shadow: 0 20px 50px rgba(0, 0, 0, 0.3) !important;
    }
</style>