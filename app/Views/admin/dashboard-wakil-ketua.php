<?php
/**
 * Dashboard Wakil Ketua. Hanya menampilkan agregat dari catatan penghimpunan dan penyaluran.
 * @var App\Core\View $this
 * @var array $d data DashboardKetuaService
 * @var string $nama nama pengguna yang masuk
 */
use App\Core\Auth;

$this->layout('admin', ['title' => 'Dashboard Wakil Ketua']);
$topProgram = [];
foreach ($d['pilar'] as $pilar) {
    foreach ($pilar['sub'] as $sub) {
        $topProgram[] = $sub + ['pilar' => $pilar['pilar']];
    }
}
usort($topProgram, static fn (array $a, array $b): int => $b['total'] <=> $a['total']);
$topProgram = array_slice($topProgram, 0, 5);
$totalPilar = array_map(static fn (array $p): array => ['label' => $p['pilar'], 'total' => $p['total']], $d['pilar']);
$maksWilayah = max([1, ...array_column($d['wilayahPenyaluran'], 'total')]);
$maksPd = max([1, ...array_column($d['sumber'], 'total')]);
$rasioSalur = $d['penghimpunan'] > 0 ? $d['penyaluran'] / $d['penghimpunan'] * 100 : null;
$warnaNotifikasi = ['amber' => 'bg-amber-100 text-amber-800', 'blue' => 'bg-blue-50 text-blue-800', 'red' => 'bg-red-50 text-red-800', 'green' => 'bg-green-100 text-green-800'];
?>
<header class="mb-5 flex flex-wrap items-end justify-between gap-3">
    <div>
        <p class="text-sm font-semibold text-primary">Ringkasan kinerja BAZNAS Kabupaten Bangka Selatan</p>
        <h1 class="mt-1 text-2xl font-bold">Dashboard Wakil Ketua</h1>
        <p class="mt-1 text-sm text-muted">Selamat datang, <?= e($nama) ?> · Data <?= e($d['bulan']) ?></p>
    </div>
    <span class="inline-flex items-center gap-2 rounded-full border border-gray-200 bg-white px-3 py-2 text-sm text-muted">
        <?= icon('calendar', 'size-4') ?> Periode bulan ini
    </span>
</header>

<dl class="grid gap-4 sm:grid-cols-2 2xl:grid-cols-4">
    <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
        <dt class="text-sm font-semibold text-primary">Total Penghimpunan</dt>
        <dd class="mt-2 text-2xl font-bold tabular-nums"><?= e(format_rupiah($d['penghimpunan'])) ?></dd>
        <dd class="mt-1 text-xs text-muted">Pembayaran terverifikasi dan setoran Perangkat Daerah · <?= e($d['bulan']) ?></dd>
    </div>
    <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
        <dt class="text-sm font-semibold text-violet-800">Total Penyaluran</dt>
        <dd class="mt-2 text-2xl font-bold tabular-nums"><?= e(format_rupiah($d['penyaluran'])) ?></dd>
        <dd class="mt-1 text-xs text-muted">Berdasarkan catatan distribusi · <?= e($d['bulan']) ?></dd>
    </div>
    <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
        <dt class="text-sm font-semibold text-amber-700">Saldo ZIS Tercatat</dt>
        <dd class="mt-2 text-2xl font-bold tabular-nums"><?= e(format_rupiah($d['saldo'])) ?></dd>
        <dd class="mt-1 text-xs text-muted">Pemasukan tercatat dikurangi distribusi; tidak termasuk saldo awal di luar sistem.</dd>
    </div>
    <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
        <dt class="text-sm font-semibold text-blue-800">Penerima Manfaat</dt>
        <dd class="mt-2 text-2xl font-bold tabular-nums"><?= e(number_format($d['penerima'], 0, ',', '.')) ?> <span class="text-base font-semibold text-muted">jiwa</span></dd>
        <dd class="mt-1 text-xs text-muted"><?= e($d['penerimaSumber']) ?> · <?= e($d['bulan']) ?></dd>
    </div>
</dl>

<div class="mt-5 grid gap-5 2xl:grid-cols-5">
    <section class="min-w-0 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm 2xl:col-span-3" aria-labelledby="judul-tren-wakil">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div><h2 id="judul-tren-wakil" class="font-bold">Tren Penghimpunan &amp; Penyaluran</h2><p class="text-sm text-muted">Enam bulan terakhir</p></div>
            <ul class="flex flex-wrap gap-x-4 gap-y-1 text-sm text-muted" aria-label="Keterangan grafik">
                <li class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-full bg-primary"></span>Penghimpunan</li>
                <li class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-full bg-violet-700"></span>Penyaluran</li>
            </ul>
        </div>
        <div class="mt-3"><?= $this->insert('admin/grafik/tren-ketua', ['tren' => $d['tren'], 'idJudul' => 'judul-tren-wakil']) ?></div>
    </section>

    <section class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm 2xl:col-span-2" aria-labelledby="judul-pilar-wakil">
        <div class="flex items-start justify-between gap-3"><div><h2 id="judul-pilar-wakil" class="font-bold">Penyaluran per Pilar</h2><p class="text-sm text-muted">Porsi penyaluran bulan ini</p></div></div>
        <?= $this->insert('admin/grafik/donat-distribusi', ['item' => $totalPilar, 'judul' => 'Penyaluran per pilar', 'satuan' => 'rupiah']) ?>
        <p class="mt-2 text-xs text-muted">Target tahunan per pilar belum tersedia di sistem.</p>
    </section>
</div>

<div class="mt-5 grid gap-5 xl:grid-cols-3">
    <section class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm" aria-labelledby="judul-wilayah-wakil">
        <div class="flex items-start justify-between gap-3"><div><h2 id="judul-wilayah-wakil" class="font-bold">Sebaran Penyaluran per Kecamatan</h2><p class="text-sm text-muted"><?= e($d['bulan']) ?></p></div></div>
        <?php if ($d['wilayahPenyaluran'] === []): ?>
        <p class="mt-4 rounded-xl bg-surface px-4 py-6 text-center text-sm text-muted">Belum ada penyaluran per kecamatan pada periode ini.</p>
        <?php else: ?>
        <ul class="mt-4 space-y-3">
            <?php foreach ($d['wilayahPenyaluran'] as $wilayah): ?>
            <li><div class="flex items-baseline justify-between gap-3 text-sm"><span class="font-medium"><?= e($wilayah['label']) ?></span><span class="shrink-0 font-semibold"><?= e(rupiah_ringkas($wilayah['total'])) ?></span></div>
                <div class="mt-1 h-2 overflow-hidden rounded-full bg-gray-100"><span class="block h-full rounded-full bg-primary" style="width: <?= e(number_format($wilayah['total'] / $maksWilayah * 100, 2, '.', '')) ?>%"></span></div>
            </li>
            <?php endforeach ?>
        </ul>
        <?php endif ?>
        <p class="mt-4 text-xs text-muted">Peta wilayah belum tersedia; angka mengikuti kecamatan pada catatan distribusi.</p>
    </section>

    <section class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm" aria-labelledby="judul-program-wakil">
        <div class="flex items-start justify-between gap-3"><div><h2 id="judul-program-wakil" class="font-bold">Program dengan Penyaluran Terbesar</h2><p class="text-sm text-muted"><?= e($d['bulan']) ?></p></div></div>
        <?php if ($topProgram === []): ?>
        <p class="mt-4 rounded-xl bg-surface px-4 py-6 text-center text-sm text-muted">Belum ada penyaluran program bulan ini.</p>
        <?php else: ?>
        <ol class="mt-4 space-y-4">
            <?php foreach ($topProgram as $i => $program): ?>
            <li><div class="flex items-baseline justify-between gap-3 text-sm"><span class="min-w-0"><span class="mr-1 text-xs font-bold text-primary"><?= $i + 1 ?>.</span><span class="font-medium"><?= e($program['nama']) ?></span><span class="block pl-5 text-xs text-muted"><?= e($program['pilar']) ?></span></span><span class="shrink-0 text-right font-semibold"><?= e(rupiah_ringkas($program['total'])) ?></span></div></li>
            <?php endforeach ?>
        </ol>
        <?php endif ?>
    </section>

    <section class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm" aria-labelledby="judul-notifikasi-wakil">
        <div class="flex items-center justify-between gap-3"><h2 id="judul-notifikasi-wakil" class="font-bold">Notifikasi Penting</h2></div>
        <ul class="mt-3 divide-y divide-gray-100">
            <?php foreach ($d['notifikasi'] as $notifikasi): ?>
            <li class="flex gap-3 py-3 first:pt-1 last:pb-0">
                <span class="mt-0.5 grid size-8 shrink-0 place-items-center rounded-full <?= $warnaNotifikasi[$notifikasi['warna']] ?? 'bg-surface text-muted' ?>" aria-hidden="true">
                    <?= icon(match ($notifikasi['warna']) { 'amber' => 'alert', 'blue' => 'info', 'red' => 'document', default => 'check-circle' }, 'size-4') ?>
                </span>
                <div class="min-w-0">
                    <?php if ($notifikasi['tautan'] !== null && !Auth::kepala()): ?><a href="<?= e(url($notifikasi['tautan'])) ?>" class="text-sm font-semibold hover:text-primary"><?= e($notifikasi['judul']) ?></a>
                    <?php else: ?><p class="text-sm font-semibold"><?= e($notifikasi['judul']) ?></p><?php endif ?>
                    <p class="text-xs text-muted"><?= e($notifikasi['pesan']) ?></p>
                </div>
            </li>
            <?php endforeach ?>
        </ul>
    </section>
</div>

<div class="mt-5 grid gap-5 xl:grid-cols-3">
    <section class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm xl:col-span-1" aria-labelledby="judul-pd-wakil">
        <div class="flex items-start justify-between gap-3"><div><h2 id="judul-pd-wakil" class="font-bold">Perangkat Daerah Penyumbang Terbesar</h2><p class="text-sm text-muted">Setoran bulan ini</p></div></div>
        <?php if ($d['sumber'] === []): ?>
        <p class="mt-4 rounded-xl bg-surface px-4 py-6 text-center text-sm text-muted">Belum ada setoran Perangkat Daerah bulan ini.</p>
        <?php else: ?>
        <ol class="mt-4 space-y-3">
            <?php foreach ($d['sumber'] as $i => $pd): ?>
            <li><div class="flex items-baseline justify-between gap-3 text-sm"><span class="min-w-0"><span class="mr-1 text-xs font-bold text-primary"><?= $i + 1 ?>.</span><?= e($pd['label']) ?></span><span class="shrink-0 font-semibold"><?= e(rupiah_ringkas($pd['total'])) ?></span></div><div class="mt-1 ml-5 h-1.5 overflow-hidden rounded-full bg-gray-100"><span class="block h-full rounded-full bg-primary" style="width: <?= e(number_format($pd['total'] / $maksPd * 100, 2, '.', '')) ?>%"></span></div></li>
            <?php endforeach ?>
        </ol>
        <?php endif ?>
    </section>

    <section class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm" aria-labelledby="judul-indikator-wakil">
        <div class="flex items-start justify-between gap-3"><div><h2 id="judul-indikator-wakil" class="font-bold">Indikator Kinerja</h2><p class="text-sm text-muted">Ringkasan bulan ini</p></div></div>
        <dl class="mt-4 grid grid-cols-2 gap-3">
            <div class="rounded-xl bg-surface p-4"><dt class="text-xs text-muted">Rasio penyaluran terhadap penghimpunan</dt><dd class="mt-1 text-xl font-bold"><?= $rasioSalur !== null ? e(number_format($rasioSalur, 1, ',', '.') . '%') : '—' ?></dd></div>
            <div class="rounded-xl bg-surface p-4"><dt class="text-xs text-muted">Program dengan penyaluran</dt><dd class="mt-1 text-xl font-bold"><?= e(number_format($d['programAktif'], 0, ',', '.')) ?></dd></div>
            <div class="rounded-xl bg-surface p-4"><dt class="text-xs text-muted">Kecamatan terjangkau</dt><dd class="mt-1 text-xl font-bold"><?= e(number_format(count($d['wilayahPenyaluran']), 0, ',', '.')) ?></dd></div>
            <div class="rounded-xl bg-surface p-4"><dt class="text-xs text-muted">Penerima manfaat</dt><dd class="mt-1 text-xl font-bold"><?= e(number_format($d['penerima'], 0, ',', '.')) ?> <span class="text-sm font-semibold text-muted">jiwa</span></dd></div>
        </dl>
        <p class="mt-3 text-xs text-muted">Rasio dihitung dari penghimpunan dan penyaluran yang tercatat selama bulan ini.</p>
    </section>

    <section class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm" aria-labelledby="judul-transaksi-wakil">
        <div class="flex items-start justify-between gap-3"><div><h2 id="judul-transaksi-wakil" class="font-bold">Aktivitas Terbaru</h2><p class="text-sm text-muted">Penghimpunan terverifikasi dan penyaluran</p></div></div>
        <?php if ($d['terbaru'] === []): ?>
        <p class="mt-4 rounded-xl bg-surface px-4 py-6 text-center text-sm text-muted">Belum ada aktivitas tercatat.</p>
        <?php else: ?>
        <ul class="mt-3 divide-y divide-gray-100">
            <?php foreach (array_slice($d['terbaru'], 0, 5) as $transaksi): ?>
            <li class="py-3 first:pt-1"><div class="flex items-baseline justify-between gap-3"><span class="text-xs text-muted"><?= e(tgl_id(substr((string) $transaksi['tanggal'], 0, 10))) ?> · <?= e($transaksi['jenis']) ?></span><span class="shrink-0 text-sm font-semibold"><?= e(rupiah_ringkas($transaksi['nominal'])) ?></span></div><p class="mt-1 truncate text-sm font-medium" title="<?= e($transaksi['detail']) ?>"><?= e($transaksi['detail']) ?></p></li>
            <?php endforeach ?>
        </ul>
        <?php endif ?>
    </section>
</div>
