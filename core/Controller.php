<?php
namespace core;

use \repositories\UserRepository;
use \services\AuthService;

class Controller
{
    protected $currentUser = null;

    public function __construct()
    {
        if (AuthService::check()) {
            $userRepo = new UserRepository();
            $this->currentUser = $userRepo->findById($_SESSION['user_id']);
        }
    }

    protected function render($view, $data = [], $layout = 'main')
    {
        // --- LOGIC MỚI: TỰ ĐỘNG XÁC ĐỊNH TRANG HIỆN TẠI ---
        $currentUri = trim($_GET['url'] ?? '', '/');
        // Lấy phần tử thứ hai của URI (ví dụ: 'users' từ 'admin/users')
        $uriParts = explode('/', $currentUri);
        $activePage = $uriParts[1] ?? 'dashboard'; // Mặc định là dashboard
        // ---------------------------------------------------

        $baseData = [
            'currentUser' => $this->currentUser,
            'activePage' => $activePage // Truyền biến này cho view
        ];

        $finalData = array_merge($baseData, $data);

        extract($finalData);

        $viewFile = BASE_PATH . "/views/pages/{$view}.php";

        if (file_exists($viewFile)) {
            ob_start();
            require $viewFile;
            $content = ob_get_clean();
            
            $layoutFile = BASE_PATH . "/views/layouts/{$layout}.php";
            if (file_exists($layoutFile)) {
                extract($finalData); 
                require $layoutFile;
            } else {
                echo "Layout file not found: {$layoutFile}";
            }
        } else {
            echo "View file not found: {$viewFile}";
        }
    }
}

