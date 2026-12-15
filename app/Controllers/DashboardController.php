<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\Dashboard;

final class DashboardController extends Controller
{
    public function index(): void
    {
        $user = $this->requireAuth();
        $data = (new Dashboard())->overview($user);
        $this->view('dashboard/index', ['u' => $user] + $data);
    }
}
