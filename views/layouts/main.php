<!DOCTYPE html>
<html lang="vi"> <!-- Thuộc tính data-theme sẽ được thêm vào đây bằng JS -->
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? htmlspecialchars($pageTitle) : 'LT1 Education'; ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/lt1_education/public/css/theme.css">
    <link rel="stylesheet" href="/lt1_education/public/css/style.css">
    <script src="https://unpkg.com/lucide@latest"></script>
    <script src="/lt1_education/public/js/theme-switcher.js"></script>
</head>
<body class="app-container">
    <?php
        $role = $_SESSION['role'] ?? null;
        $sidebarFile = match($role) {
            'admin' => 'sidebar_admin.php',
            'teacher' => 'sidebar_teacher.php',
            'student' => 'sidebar_student.php',
            default => null
        };
        if ($sidebarFile) {
            include_once BASE_PATH . "/views/partials/{$sidebarFile}";
        }
    ?>
    
    <?php include_once BASE_PATH . '/views/partials/header.php'; ?>
    
    <div class="main-content">
        <main class="content-wrapper">
            <div class="content-area">
                <?php echo $content; ?>
            </div>
        </main>
        <?php include_once BASE_PATH . '/views/partials/footer.php'; ?>
    </div>
    
    <div id="sidebar-overlay" class="sidebar-overlay"></div>

    <!-- MODAL ĐĂNG XUẤT -->
    <div id="logout-confirm-modal" class="modal">
        <div class="modal-overlay"></div>
        <div class="modal-content confirmation-modal">
            <div class="confirmation-icon">
                <div class="icon-wrapper danger">
                    <i data-lucide="alert-triangle" class="warning-icon"></i>
                </div>
            </div>
            <h3 class="confirmation-title">Xác nhận Đăng xuất</h3>
            <p class="confirmation-message">Bạn có chắc chắn muốn kết thúc phiên làm việc này không?</p>
            <div class="confirmation-actions">
                <button type="button" class="btn btn-secondary cancel-btn">Hủy bỏ</button>
                <a href="/lt1_education/logout" id="confirm-logout-btn" class="btn btn-danger">Xác nhận</a>
            </div>
        </div>
    </div>
    
    <!-- MODAL XÁC NHẬN XÓA CHUNG -->
    <div id="delete-confirmation-modal" class="modal">
        <div class="modal-overlay"></div>
        <div class="modal-content confirmation-modal">
            <div class="confirmation-icon">
                <div class="icon-wrapper danger">
                    <i data-lucide="alert-triangle" class="warning-icon"></i>
                </div>
            </div>
            <h3 class="confirmation-title">Xác nhận xóa</h3>
            <p class="confirmation-message">
                Bạn có chắc chắn muốn xóa mục này không?
                <br><span class="warning-text">Hành động này không thể hoàn tác!</span>
            </p>
            <div class="confirmation-actions">
                <button type="button" class="btn btn-secondary cancel-btn">Hủy</button>
                <button type="button" class="btn btn-danger confirm-btn" id="confirm-delete-btn">Xác nhận xóa</button>
            </div>
        </div>
    </div>


    <script src="/lt1_education/public/js/main.js"></script>
    <script>
        lucide.createIcons();
    </script>
</body>
</html>
