<?php
/**
 * Tren enam bulan penghimpunan tercatat dan penyaluran.
 * @var list<array{kunci: string, judul: string, label: string, masuk: int, salur: int}> $tren
 * @var string $idJudul
 */
use App\Services\StatistikZakatService as Statistik;

$W = 720;
$kiri = 62;
$kanan = 12;
$atas = 14;
$tinggi = 205;
$H = $atas + $tinggi + 32;
$lebarPlot = $W - $kiri - $kanan;
$maksData = max([...array_column($tren, 'masuk'), ...array_column($tren, 'salur'), 0]);
$ticks = Statistik::skala($maksData);
$maks = max(1, end($ticks));
$n = max(1, count($tren));
$step = $lebarPlot / max(1, $n - 1);
$x = static fn (int $i): float => $n === 1 ? $kiri + $lebarPlot / 2 : $kiri + $i * $step;
$y = static fn (float $v): float => $atas + $tinggi - $v / $maks * $tinggi;
$angka = static fn (float $v): string => rtrim(rtrim(number_format($v, 1, '.', ''), '0'), '.');
$pointsMasuk = implode(' ', array_map(static fn (array $b, int $i): string => $angka($x($i)) . ',' . $angka($y($b['masuk'])), $tren, array_keys($tren)));
$pointsSalur = implode(' ', array_map(static fn (array $b, int $i): string => $angka($x($i)) . ',' . $angka($y($b['salur'])), $tren, array_keys($tren)));
$setiap = max(1, (int) ceil($n / 8));
?>
<div class="relative overflow-x-auto" data-grafik-wadah>
    <svg viewBox="0 0 <?= $W ?> <?= $H ?>" class="w-full min-w-[520px]" role="img" aria-labelledby="<?= e($idJudul) ?>" data-grafik tabindex="0">
        <defs>
            <linearGradient id="isi-masuk-ketua" x1="0" x2="0" y1="0" y2="1"><stop offset="0" stop-color="#0b6b3a" stop-opacity=".18"/><stop offset="1" stop-color="#0b6b3a" stop-opacity="0"/></linearGradient>
            <linearGradient id="isi-salur-ketua" x1="0" x2="0" y1="0" y2="1"><stop offset="0" stop-color="#6d32b5" stop-opacity=".16"/><stop offset="1" stop-color="#6d32b5" stop-opacity="0"/></linearGradient>
        </defs>
        <?php foreach ($ticks as $t): ?>
        <line x1="<?= $kiri ?>" x2="<?= $W - $kanan ?>" y1="<?= $angka($y($t)) ?>" y2="<?= $angka($y($t)) ?>" stroke="<?= $t === 0 ? '#c3c2b7' : '#e5e7eb' ?>" stroke-width="1"/>
        <text x="<?= $kiri - 8 ?>" y="<?= $angka($y($t) + 4) ?>" text-anchor="end" font-size="11" fill="#6b7280"><?= e(rupiah_ringkas($t)) ?></text>
        <?php endforeach ?>
        <?php if (array_sum(array_column($tren, 'masuk')) + array_sum(array_column($tren, 'salur')) > 0): ?>
        <polygon points="<?= $kiri ?>,<?= $atas + $tinggi ?> <?= $pointsMasuk ?> <?= $W - $kanan ?>,<?= $atas + $tinggi ?>" fill="url(#isi-masuk-ketua)"/>
        <polygon points="<?= $kiri ?>,<?= $atas + $tinggi ?> <?= $pointsSalur ?> <?= $W - $kanan ?>,<?= $atas + $tinggi ?>" fill="url(#isi-salur-ketua)"/>
        <polyline points="<?= $pointsMasuk ?>" fill="none" stroke="#0b6b3a" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
        <polyline points="<?= $pointsSalur ?>" fill="none" stroke="#6d32b5" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
        <?php endif ?>
        <?php foreach ($tren as $i => $b): ?>
        <?php $cx = $x($i); $cy1 = $y($b['masuk']); $cy2 = $y($b['salur']); ?>
        <circle cx="<?= $angka($cx) ?>" cy="<?= $angka($cy1) ?>" r="4" fill="#0b6b3a"/>
        <circle cx="<?= $angka($cx) ?>" cy="<?= $angka($cy2) ?>" r="4" fill="#6d32b5"/>
        <rect x="<?= $angka(max($kiri, $cx - $step / 2)) ?>" y="<?= $atas ?>" width="<?= $angka($n === 1 ? $lebarPlot : $step) ?>" height="<?= $tinggi ?>" fill="#0b6b3a" fill-opacity="0" class="grafik-sentuh"
              data-judul="<?= e($b['judul']) ?>" data-baris="<?= e((string) json_encode([
                  ['Penghimpunan', '#0b6b3a', format_rupiah($b['masuk'])],
                  ['Penyaluran', '#6d32b5', format_rupiah($b['salur'])],
              ], JSON_UNESCAPED_UNICODE)) ?>"/>
        <?php if ($i % $setiap === 0 || $i === $n - 1): ?><text x="<?= $angka($cx) ?>" y="<?= $atas + $tinggi + 20 ?>" text-anchor="middle" font-size="11" fill="#6b7280"><?= e($b['label']) ?></text><?php endif ?>
        <?php endforeach ?>
    </svg>
</div>
