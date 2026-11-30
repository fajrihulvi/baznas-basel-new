<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Services\DashboardKetuaService;

final class DashboardWakilKetuaController extends Controller
{
    public function index(Request $request): Response
    {
        return $this->view('admin/dashboard-wakil-ketua', [
            'd' => DashboardKetuaService::untuk(),
            'nama' => (string) (Auth::user()['nama'] ?? ''),
        ]);
    }
}
