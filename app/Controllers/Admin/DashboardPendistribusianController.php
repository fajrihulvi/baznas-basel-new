<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Services\StatistikDistribusiService;
use App\Services\StatistikZakatService;
use DateTimeImmutable;

final class DashboardPendistribusianController extends Controller
{
    public function index(Request $request): Response
    {
        $pilihan = ['6b', '12b', 'ini', 'lalu', '30h', '90h'];
        $filter = (string) $request->query('periode', '6b');

        if ($filter === '6b') {
            $hariIni = new DateTimeImmutable('today');
            $dari = $hariIni->modify('first day of this month')->modify('-5 months');
            $periode = StatistikZakatService::periode('', $dari->format('Y-m-d'), $hariIni->format('Y-m-d'));
            $periode['label'] = '6 bulan terakhir';
        } else {
            if (!in_array($filter, $pilihan, true)) {
                $filter = '6b';
                $hariIni = new DateTimeImmutable('today');
                $dari = $hariIni->modify('first day of this month')->modify('-5 months');
                $periode = StatistikZakatService::periode('', $dari->format('Y-m-d'), $hariIni->format('Y-m-d'));
                $periode['label'] = '6 bulan terakhir';
            } else {
                $periode = StatistikZakatService::periode($filter, '', '');
            }
        }

        $statistik = StatistikDistribusiService::untuk($periode, 0);

        return $this->view('admin/dashboard-pendistribusian', [
            'd' => $statistik,
            'periode' => $periode,
            'filter' => $filter,
        ]);
    }
}
