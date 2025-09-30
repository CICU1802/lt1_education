<!DOCTYPE html>
<html lang="vi"> <!-- Thuộc tính data-theme sẽ được thêm vào đây bằng JS -->
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? htmlspecialchars($pageTitle) : 'LT1 Education'; ?></title>
    
    <!-- Tải Font từ Google Fonts (Montserrat & Inter) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@500;700;800&family=Inter:wght@400;500&display=swap" rel="stylesheet">

    <!-- Tải file THEME trước tiên -->
    <link rel="stylesheet" href="/lt1_education/public/css/theme.css">
    <!-- Tải file CSS dành riêng cho trang xác thực -->
    <link rel="stylesheet" href="/lt1_education/public/css/auth.css">
    
    <!-- Tải thư viện icon -->
    <script src="https://unpkg.com/lucide@latest"></script>
    <script src="https://unpkg.com/feather-icons"></script>

    <!-- TẢI SCRIPT CHUYỂN ĐỔI THEME NGAY TRONG HEAD ĐỂ TRÁNH NHẤP NHÁY GIAO DIỆN -->
    <script src="/lt1_education/public/js/theme-switcher.js"></script>
</head>
<body>
    <div class="auth-wrapper">
        <!-- Nội dung của trang login (login.php) sẽ được hiển thị ở đây -->
        <?php echo $content; ?>
    </div>

    <!-- Tải file JS dành riêng cho trang xác thực -->
    <script src="/lt1_education/public/js/auth.js"></script>
</body>
</html>

