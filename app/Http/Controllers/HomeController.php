<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Core\Controller;
use App\Core\Session;

class HomeController extends Controller
{
    public function index(): void
    {
        if (Session::get('authenticated')) {
            header('Location: ' . url_for('dashboard'));
            exit;
        }

        $this->addScript('js/landing.js');
        $this->render('landing');
    }
}
