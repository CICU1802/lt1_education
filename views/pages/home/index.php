<div class="welcome-container">
    <!-- Hiển thị biến $welcomeMessage được truyền từ HomeController -->
    <h1><?php echo isset($welcomeMessage) ? htmlspecialchars($welcomeMessage) : 'Chào mừng bạn!'; ?></h1>
    <p>Đây là trang chủ của hệ thống quản lý giáo dục LT1 EDUCATION.</p>
    <a href="/lt1_education/login" class="btn">Đi đến trang Đăng nhập</a>
</div>

<style>
    .welcome-container {
        display: flex;
        flex-direction: column;
        justify-content: center;
        align-items: center;
        text-align: center;
        padding: 50px;
        min-height: 60vh;
    }
    .btn {
        display: inline-block;
        margin-top: 20px;
        padding: 12px 24px;
        background-color: #4A4CE6; /* Màu Primary */
        color: white;
        text-decoration: none;
        border-radius: 5px;
        font-weight: bold;
        transition: background-color 0.3s ease;
    }
    .btn:hover {
        background-color: #3a3cc1; /* Màu Primary đậm hơn */
    }
</style>

