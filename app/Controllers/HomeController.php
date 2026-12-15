<?php
namespace App\Controllers;

use App\Core\Controller;

class HomeController extends Controller
{
    public function index(): void
    {
        if(!empty($_SESSION['user'])) {
            (new DashboardController())->index();
            return;
        }
        $this->view('home/index',[],false);
    }
}
