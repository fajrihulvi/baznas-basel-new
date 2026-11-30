<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\KonfirmasiPembayaran;
use App\Models\Pengumpulan;
use App\Models\PerangkatDaerah;
use App\Models\Pembayaran;
use App\Models\Testimoni;
use App\Services\StatistikZakatService as Zakat;
use DateTimeImmutable;
use PDOException;

/** Data ringkas untuk Dashboard Ketua; seluruh angka bersumber dari pencatatan yang sudah ada. */
final class DashboardKetuaService
{
    private const BULAN = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    public static function untuk(): array
    {
        $hariIni = new DateTimeImmutable('today');
        $bulanAwal = $hariIni->modify('first day of this month');
        $bulanAkhir = $bulanAwal->modify('+1 month')->modify('-1 day');
        $trenAwal = $bulanAwal->modify('-5 months');
        $tren = self::tren($trenAwal, $bulanAkhir);
        $distribusi = StatistikDistribusiService::untuk([
            'dari' => $bulanAwal,
            'sampai' => $bulanAkhir,
            'satuan' => 'bulan',
            'banding' => null,
        ], 0);

        $penghimpunanBulanIni = self::penghimpunan($bulanAwal, $bulanAkhir->modify('+1 day'));
        $saldo = self::saldoTercatat();
        $sumber = self::sumberPenghimpunan($bulanAwal, $bulanAkhir->modify('+1 day'));
        $kecamatan = self::penghimpunanKecamatan($bulanAwal, $bulanAkhir->modify('+1 day'));
        $penerima = self::penerimaBulanIni($bulanAwal);

        return [
            'bulan' => Pengumpulan::BULAN[(int) $hariIni->format('n')] . ' ' . $hariIni->format('Y'),
            'penghimpunan' => $penghimpunanBulanIni,
            'penyaluran' => $distribusi['ringkasan']['total'],
            'saldo' => $saldo,
            'penerima' => $penerima ?? $distribusi['ringkasan']['penerima'],
            'penerimaSumber' => $penerima !== null ? 'laporan penerima manfaat bulanan' : 'jumlah penerima pada catatan distribusi',
            'tren' => $tren,
            'sumber' => $sumber,
            'asnaf' => $distribusi['perAsnaf'],
            'kecamatan' => $kecamatan,
            'pilar' => $distribusi['perPilar'],
            'wilayahPenyaluran' => $distribusi['perWilayah'],
            'programAktif' => $distribusi['programAktif'],
            'terbaru' => self::transaksiTerbaru(8),
            'notifikasi' => self::notifikasi(),
        ];
    }

    private static function penghimpunan(DateTimeImmutable $dari, DateTimeImmutable $sampai): int
    {
        $pembayaran = (int) Database::fetchColumn(
            'SELECT COALESCE(SUM(nominal), 0) FROM pembayaran WHERE status = ? AND waktu >= ? AND waktu < ?',
            [Pembayaran::SELESAI, $dari->format('Y-m-d 00:00:00'), $sampai->format('Y-m-d 00:00:00')]
        );
        $pd = self::pengumpulan($dari, $sampai);

        return $pembayaran + $pd;
    }

    private static function saldoTercatat(): int
    {
        $pembayaran = (int) Database::fetchColumn('SELECT COALESCE(SUM(nominal), 0) FROM pembayaran WHERE status = ?', [Pembayaran::SELESAI]);
        $distribusi = (int) Database::fetchColumn('SELECT COALESCE(SUM(nominal), 0) FROM distribusi');
        try {
            $pengumpulan = (int) Database::fetchColumn('SELECT COALESCE(SUM(total), 0) FROM pengumpulan');
        } catch (PDOException $e) {
            if ($e->getCode() !== '42S02') {
                throw $e;
            }
            $pengumpulan = 0;
        }

        return $pembayaran + $pengumpulan - $distribusi;
    }

    private static function pengumpulan(DateTimeImmutable $dari, DateTimeImmutable $sampai): int
    {
        try {
            return (int) Database::fetchColumn(
                'SELECT COALESCE(SUM(total), 0) FROM pengumpulan WHERE tgl >= ? AND tgl < ?',
                [$dari->format('Y-m-d'), $sampai->format('Y-m-d')]
            );
        } catch (PDOException $e) {
            if ($e->getCode() !== '42S02') {
                throw $e;
            }

            return 0;
        }
    }

    /** @return list<array{kunci: string, judul: string, label: string, masuk: int, salur: int}> */
    private static function tren(DateTimeImmutable $dari, DateTimeImmutable $sampai): array
    {
        $awal = $dari->format('Y-m-d 00:00:00');
        $akhir = $sampai->modify('+1 day')->format('Y-m-d 00:00:00');
        $masukBayar = array_column(Database::fetchAll(
            "SELECT DATE_FORMAT(waktu, '%Y-%m') AS bl, SUM(nominal) AS total FROM pembayaran
              WHERE status = ? AND waktu >= ? AND waktu < ? GROUP BY bl",
            [Pembayaran::SELESAI, $awal, $akhir]
        ), 'total', 'bl');
        $masukPd = [];
        try {
            $masukPd = array_column(Database::fetchAll(
                "SELECT DATE_FORMAT(tgl, '%Y-%m') AS bl, SUM(total) AS total FROM pengumpulan
                  WHERE tgl >= ? AND tgl < ? GROUP BY bl",
                [$dari->format('Y-m-d'), $akhir]
            ), 'total', 'bl');
        } catch (PDOException $e) {
            if ($e->getCode() !== '42S02') {
                throw $e;
            }
        }
        $salur = array_column(Database::fetchAll(
            "SELECT DATE_FORMAT(tgl, '%Y-%m') AS bl, SUM(nominal) AS total FROM distribusi
              WHERE tgl >= ? AND tgl < ? GROUP BY bl",
            [$dari->format('Y-m-d'), $akhir]
        ), 'total', 'bl');

        $hasil = [];
        $bulan = $dari->modify('first day of this month');
        $akhirBulan = $sampai->modify('first day of this month');
        for ($t = $bulan; $t <= $akhirBulan; $t = $t->modify('+1 month')) {
            $kunci = $t->format('Y-m');
            $hasil[] = [
                'kunci' => $kunci,
                'label' => self::BULAN[(int) $t->format('n')],
                'judul' => Pengumpulan::BULAN[(int) $t->format('n')] . ' ' . $t->format('Y'),
                'masuk' => (int) ($masukBayar[$kunci] ?? 0) + (int) ($masukPd[$kunci] ?? 0),
                'salur' => (int) ($salur[$kunci] ?? 0),
            ];
        }

        return $hasil;
    }

    /** @return list<array{label: string, total: int}> */
    private static function sumberPenghimpunan(DateTimeImmutable $dari, DateTimeImmutable $sampai): array
    {
        try {
            return Database::fetchAll(
                'SELECT d.nama AS label, SUM(p.total) AS total FROM pengumpulan p
                   JOIN perangkat_daerah d ON d.id = p.id_perangkat_daerah
                  WHERE p.tgl >= ? AND p.tgl < ? GROUP BY d.id, d.nama ORDER BY total DESC LIMIT 8',
                [$dari->format('Y-m-d'), $sampai->format('Y-m-d')]
            );
        } catch (PDOException $e) {
            if ($e->getCode() !== '42S02') {
                throw $e;
            }

            return [];
        }
    }

    /** @return list<array{label: string, total: int}> */
    private static function penghimpunanKecamatan(DateTimeImmutable $dari, DateTimeImmutable $sampai): array
    {
        try {
            $baris = Database::fetchAll(
                "SELECT REPLACE(d.nama, 'Kecamatan ', '') AS label, SUM(p.total) AS total
                   FROM pengumpulan p JOIN perangkat_daerah d ON d.id = p.id_perangkat_daerah
                  WHERE p.tgl >= ? AND p.tgl < ? AND d.nama LIKE 'Kecamatan %'
                  GROUP BY d.id, d.nama ORDER BY total DESC",
                [$dari->format('Y-m-d'), $sampai->format('Y-m-d')]
            );

            return array_map(static fn (array $b): array => ['label' => (string) $b['label'], 'total' => (int) $b['total']], $baris);
        } catch (PDOException $e) {
            if ($e->getCode() !== '42S02') {
                throw $e;
            }

            return [];
        }
    }

    private static function penerimaBulanIni(DateTimeImmutable $bulan): ?int
    {
        try {
            $total = Database::fetchColumn('SELECT total FROM penerima_manfaat WHERE periode = ?', [$bulan->format('Y-m-d')]);

            return $total === null || $total === false ? null : (int) $total;
        } catch (PDOException $e) {
            if ($e->getCode() !== '42S02') {
                throw $e;
            }

            return null;
        }
    }

    /** @return list<array{tanggal: string, jenis: string, detail: string, nominal: int, status: string}> */
    private static function transaksiTerbaru(int $limit): array
    {
        return Database::fetchAll(
            "SELECT * FROM (
                SELECT p.waktu AS tanggal, 'Penghimpunan' AS jenis, CONCAT('Pembayaran ', TRIM(j.jenis_zakat)) AS detail,
                       p.nominal, 'Selesai' AS status, p.id_pembayaran AS urut
                  FROM pembayaran p JOIN jenis_zakat j ON j.id_jenis_zakat = p.jenis_zakat WHERE p.status = ?
                UNION ALL
                SELECT CONCAT(d.tgl, ' 00:00:00') AS tanggal, 'Penyaluran' AS jenis, d.nama_program AS detail,
                       d.nominal, 'Tercatat' AS status, d.id AS urut FROM distribusi d
            ) transaksi ORDER BY tanggal DESC, urut DESC LIMIT " . max(1, $limit),
            [Pembayaran::SELESAI]
        );
    }

    /** @return list<array{judul: string, pesan: string, tautan: ?string, warna: string}> */
    private static function notifikasi(): array
    {
        $hasil = [];
        $konfirmasi = KonfirmasiPembayaran::hitungBaru();
        if ($konfirmasi > 0) {
            $hasil[] = ['judul' => 'Konfirmasi menunggu verifikasi', 'pesan' => $konfirmasi . ' konfirmasi pembayaran perlu diperiksa.', 'tautan' => '/admin/pembayaran?konfirmasi=baru', 'warna' => 'amber'];
        }
        $testimoni = Testimoni::menunggu();
        if ($testimoni > 0) {
            $hasil[] = ['judul' => 'Testimoni menunggu moderasi', 'pesan' => $testimoni . ' kiriman menunggu ditinjau.', 'tautan' => '/admin/testimoni', 'warna' => 'blue'];
        }
        try {
            $pdAktif = PerangkatDaerah::aktif();
            $awal = new DateTimeImmutable('first day of this month');
            $sudahSetor = array_flip(array_column(Database::fetchAll(
                'SELECT DISTINCT id_perangkat_daerah AS id FROM pengumpulan WHERE periode = ?',
                [$awal->format('Y-m-d')]
            ), 'id'));
            $belum = count(array_filter($pdAktif, static fn (array $pd): bool => !isset($sudahSetor[$pd['id']])));
            if ($belum > 0) {
                $hasil[] = ['judul' => 'Laporan setoran belum lengkap', 'pesan' => $belum . ' dari ' . count($pdAktif) . ' perangkat daerah belum tercatat menyetor bulan ini.', 'tautan' => '/admin/pengumpulan', 'warna' => 'red'];
            }
        } catch (PDOException $e) {
            if ($e->getCode() !== '42S02') {
                throw $e;
            }
        }

        if ($hasil === []) {
            $hasil[] = ['judul' => 'Tidak ada notifikasi tertunda', 'pesan' => 'Data verifikasi dan moderasi terbaru sudah ditangani.', 'tautan' => null, 'warna' => 'green'];
        }

        return array_slice($hasil, 0, 4);
    }
}
