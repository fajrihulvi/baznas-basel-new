<?php
/** @var list<array{label: string, total: int, jumlah?: int}> $item */
/** @var string $judul */
/** @var string $satuan */
$warna = ['#0b6b3a', '#6b35b5', '#2778cf', '#ed8b00', '#28a9a2', '#bb4b99', '#829b28', '#53687c'];
$total = array_sum(array_column($item, 'total'));
$r = 42;
$keliling = 2 * M_PI * $r;
$offset = 0.0;
?>
<div class="grid items-center gap-5 sm:grid-cols-[150px_1fr]">
    <div class="mx-auto">
        <svg viewBox="0 0 120 120" class="size-36" role="img" aria-label="<?= e($judul) ?>">
            <circle cx="60" cy="60" r="<?= $r ?>" fill="none" stroke="#e5e7eb" stroke-width="17"/>
            <?php if ($total > 0): foreach ($item as $i => $baris): if ($baris['total'] < 1) continue; $panjang = $keliling * $baris['total'] / $total; ?>
            <circle cx="60" cy="60" r="<?= $r ?>" fill="none" stroke="<?= $warna[$i % count($warna)] ?>" stroke-width="17"
                    stroke-dasharray="<?= number_format($panjang, 3, '.', '') ?> <?= number_format($keliling - $panjang, 3, '.', '') ?>"
                    stroke-dashoffset="<?= number_format(-$offset, 3, '.', '') ?>" transform="rotate(-90 60 60)"/>
            <?php $offset += $panjang; endforeach; endif ?>
            <text x="60" y="56" text-anchor="middle" font-size="8" fill="#6b7280">Total</text>
            <text x="60" y="68" text-anchor="middle" font-size="9" font-weight="700" fill="#15251e"><?= e(number_format($total, 0, ',', '.')) ?></text>
            <text x="60" y="79" text-anchor="middle" font-size="7" fill="#6b7280"><?= e($satuan) ?></text>
        </svg>
    </div>
    <ul class="space-y-2 text-sm">
        <?php foreach ($item as $i => $baris): ?>
        <li class="grid grid-cols-[10px_minmax(0,1fr)_auto] items-center gap-2">
            <span class="size-2.5 rounded-full" style="background: <?= e($warna[$i % count($warna)]) ?>"></span>
            <span class="min-w-0 truncate"><?= e($baris['label']) ?></span>
            <span class="text-right font-medium tabular-nums"><?= e(number_format($baris['total'], 0, ',', '.')) ?> <span class="font-normal text-muted">(<?= e(number_format($total > 0 ? $baris['total'] / $total * 100 : 0, 1, ',', '.')) ?>%)</span></span>
        </li>
        <?php endforeach ?>
        <?php if ($item === [] || $total === 0): ?><li class="text-muted">Belum ada data pada periode ini.</li><?php endif ?>
    </ul>
</div>
