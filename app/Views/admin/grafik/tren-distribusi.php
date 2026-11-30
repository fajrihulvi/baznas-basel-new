<?php
/**
 * @var list<array{kunci: string, label: string, judul: string, salur: int}> $tren
 * @var string $idJudul
 */
$W = 720;
$kiri = 62;
$kanan = 12;
$atas = 14;
$tinggi = 205;
$H = $atas + $tinggi + 32;
$lebarPlot = $W - $kiri - $kanan;
$nilai = array_column($tren, 'salur');
$ticks = App\Services\StatistikZakatService::skala(max([...$nilai, 0]));
$maks = max(1, end($ticks));
$n = max(1, count($tren));
$step = $lebarPlot / max(1, $n - 1);
$y = static fn (float $v): float => $atas + $tinggi - $v / $maks * $tinggi;
$x = static fn (int $i): float => $n === 1 ? $kiri + $lebarPlot / 2 : $kiri + $i * $step;
$angka = static fn (float $v): string => rtrim(rtrim(number_format($v, 1, '.', ''), '0'), '.');
$points = implode(' ', array_map(static fn (array $b, int $i): string => $angka($x($i)) . ',' . $angka($y($b['salur'])), $tren, array_keys($tren)));
$setiap = max(1, (int) ceil($n / 8));
?>
<div class="relative overflow-x-auto" data-grafik-wadah>
    <svg viewBox="0 0 <?= $W ?> <?= $H ?>" class="w-full min-w-[520px]" role="img" aria-labelledby="<?= e($idJudul) ?>" data-grafik tabindex="0">
        <?php foreach ($ticks as $t): ?>
        <line x1="<?= $kiri ?>" x2="<?= $W - $kanan ?>" y1="<?= $angka($y($t)) ?>" y2="<?= $angka($y($t)) ?>" stroke="<?= $t === 0 ? '#c3c2b7' : '#e5e7eb' ?>" stroke-width="1"/>
        <text x="<?= $kiri - 8 ?>" y="<?= $angka($y($t) + 4) ?>" text-anchor="end" font-size="11" fill="#6b7280"><?= e(rupiah_ringkas($t)) ?></text>
        <?php endforeach ?>
        <?php if (array_sum($nilai) > 0): ?>
        <polygon points="<?= $kiri ?>,<?= $atas + $tinggi ?> <?= $points ?> <?= $W - $kanan ?>,<?= $atas + $tinggi ?>" fill="#0b6b3a" fill-opacity=".10"/>
        <polyline points="<?= $points ?>" fill="none" stroke="#0b6b3a" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
        <?php endif ?>
        <?php foreach ($tren as $i => $b): ?>
        <?php $cx = $x($i); $cy = $y($b['salur']); ?>
        <circle cx="<?= $angka($cx) ?>" cy="<?= $angka($cy) ?>" r="4" fill="#0b6b3a"/>
        <rect x="<?= $angka(max($kiri, $cx - $step / 2)) ?>" y="<?= $atas ?>" width="<?= $angka($n === 1 ? $lebarPlot : $step) ?>" height="<?= $tinggi ?>" fill="#0b6b3a" fill-opacity="0" class="grafik-sentuh"
              data-judul="<?= e($b['judul']) ?>" data-baris="<?= e((string) json_encode([['Penyaluran', '#0b6b3a', format_rupiah($b['salur'])]], JSON_UNESCAPED_UNICODE)) ?>"/>
        <?php if ($i % $setiap === 0 || $i === $n - 1): ?>
        <text x="<?= $angka($cx) ?>" y="<?= $atas + $tinggi + 20 ?>" text-anchor="middle" font-size="11" fill="#6b7280"><?= e($b['label']) ?></text>
        <?php endif ?>
        <?php endforeach ?>
    </svg>
</div>
