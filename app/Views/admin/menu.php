<?php
/**
 * Sidebar admin: Dashboard + grup menu sebagai dropdown (<details>) agar tidak panjang ke bawah.
 * Grup yang memuat halaman aktif terbuka otomatis; lainnya tertutup. Tanpa JS tetap berfungsi.
 *
 * @var array<string, array<string, string>> $menu  grup => [kunci => label]
 * @var Closure(string): bool $aktif
 * @var int    $antrean konfirmasi baru
 * @var string $path
 */
$kelas = static fn (bool $on): string => 'flex min-h-10 items-center gap-2 rounded-lg px-3 text-sm '
    . ($on ? 'bg-primary/10 font-bold text-primary' : 'font-medium text-ink hover:bg-surface hover:text-primary');
// Ikon per grup (icons.php); grup baru tanpa ikon memakai 'grid'
$ikonGrup = [
    'Dashboard' => 'chart', 'Donasi' => 'hand-heart', 'Zakat' => 'heart', 'Pengumpulan' => 'chart', 'Penyaluran' => 'send', 'Konten' => 'newspaper',
    'Program' => 'grid', 'Informasi' => 'document', 'Tampilan' => 'image', 'Sistem' => 'users',
];
?>
<ul class="space-y-1 px-3 pb-6 lg:pt-6">
    <?php foreach ($menu as $grup => $item): ?>
    <?php
    $grupAktif = (bool) array_filter(array_keys($item), static fn (string $kunci): bool => $kunci === 'dasbor' ? $path === '/admin' : $aktif($kunci));
    $badge = isset($item['pembayaran']) && $antrean > 0;
    ?>
    <li>
        <details class="group/grup"<?= $grupAktif ? ' open' : '' ?>>
            <summary class="flex min-h-10 cursor-pointer list-none items-center gap-2 rounded-lg px-3 text-sm font-semibold hover:bg-surface hover:text-primary [&::-webkit-details-marker]:hidden <?= $grupAktif ? 'text-primary' : 'text-ink' ?>">
                <?= icon($ikonGrup[$grup] ?? 'grid', 'size-5 shrink-0') ?>
                <span class="min-w-0 flex-1"><?= e($grup) ?></span>
                <?php if ($badge): ?>
                <span class="rounded-full bg-accent px-2 py-0.5 text-xs font-bold text-ink group-open/grup:hidden" aria-hidden="true"><?= $antrean ?></span>
                <?php endif ?>
                <?= icon('chevron-down', 'size-4 shrink-0 text-muted transition-transform group-open/grup:rotate-180') ?>
            </summary>
            <ul class="mt-0.5 mb-2 ml-5 space-y-0.5 border-l border-gray-200 pl-2">
                <?php foreach ($item as $kunci => $label): ?>
                <li>
                    <?php $isDasbor = $kunci === 'dasbor'; $isAktif = $isDasbor ? $path === '/admin' : $aktif($kunci); ?>
                    <a href="<?= e(url($isDasbor ? 'admin' : 'admin/' . $kunci)) ?>" class="<?= $kelas($isAktif) ?>"<?= $isAktif ? ' aria-current="page"' : '' ?>>
                        <?= e($label) ?>
                        <?php if ($kunci === 'pembayaran' && $antrean > 0): ?>
                        <span class="ml-auto rounded-full bg-accent px-2 py-0.5 text-xs font-bold text-ink"><?= $antrean ?><span class="sr-only"> konfirmasi baru</span></span>
                        <?php endif ?>
                    </a>
                </li>
                <?php endforeach ?>
            </ul>
        </details>
    </li>
    <?php endforeach ?>
</ul>
