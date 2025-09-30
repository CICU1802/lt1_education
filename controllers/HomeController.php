<?php
namespace controllers; // <--- THÊM DÒNG NÀY

use core\Controller;

class HomeController extends Controller
{
    public function index()
    {
        $data = [
            'pageTitle' => 'Trang Chủ - LT1 Education',
            'welcomeMessage' => 'Chào mừng đến với hệ thống quản lý giáo dục LT1!'
        ];
        $this->render('home/index', $data);
    }
}



