<?php
/**
 * Dashboard Ketua di route /admin.
 * @var App\Core\View $this
 * @var array $d data DashboardKetuaService
 * @var string $nama nama pengguna yang masuk
 * @var bool $kepala peran Kepala (akses baca saja)
 */
$this->layout('admin', ['title' => 'Dashboard Ketua']);
$donasiSumber = array_map(static fn (array $b): array => ['label' => $b['label'], 'total' => (int) $b['total']], $d['sumber']);
$totalAsnaf = array_sum(array_column($d['asnaf'], 'total'));
$totalSumber = array_sum(array_column($donasiSumber, 'total'));
$maksKecamatan = max([1, ...array_column($d['kecamatan'], 'total')]);
$warnaNotifikasi = ['amber' => 'bg-amber-100 text-amber-800', 'blue' => 'bg-blue-50 text-blue-800', 'red' => 'bg-red-50 text-red-800', 'green' => 'bg-green-100 text-green-800'];
?>
<header class="mb-6">
    <h1 class="text-2xl font-bold">Dashboard Ketua</h1>
    <p class="mt-1 text-muted">Selamat datang, <?= e($nama) ?>. Ringkasan pengelolaan BAZNAS Kabupaten Bangka Selatan.</p>
</header>

<dl class="grid gap-4 sm:grid-cols-2 2xl:grid-cols-4">
    <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
        <dt class="text-sm font-semibold text-primary">Total Penghimpunan (<?= e($d['bulan']) ?>)</dt>
        <dd class="mt-1 text-2xl font-bold text-ink"><?= e(format_rupiah($d['penghimpunan'])) ?></dd>
        <dd class="mt-1 text-xs text-muted">Pembayaran terverifikasi + setoran Perangkat Daerah</dd>
    </div>
    <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
        <dt class="text-sm font-semibold text-primary">Total Penyaluran (<?= e($d['bulan']) ?>)</dt>
        <dd class="mt-1 text-2xl font-bold text-ink"><?= e(format_rupiah($d['penyaluran'])) ?></dd>
        <dd class="mt-1 text-xs text-muted">Berdasarkan catatan distribusi</dd>
    </div>
    <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
        <dt class="text-sm font-semibold text-amber-700">Saldo ZIS Tercatat</dt>
        <dd class="mt-1 text-2xl font-bold text-ink"><?= e(format_rupiah($d['saldo'])) ?></dd>
        <dd class="mt-1 text-xs text-muted">Akumulasi pemasukan tercatat dikurangi distribusi; tidak termasuk saldo awal di luar sistem.</dd>
    </div>
    <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
        <dt class="text-sm font-semibold text-blue-800">Penerima Manfaat (<?= e($d['bulan']) ?>)</dt>
        <dd class="mt-1 text-2xl font-bold text-ink"><?= e(number_format($d['penerima'], 0, ',', '.')) ?> <span class="text-base font-semibold text-muted">jiwa</span></dd>
        <dd class="mt-1 text-xs text-muted">Sumber: <?= e($d['penerimaSumber']) ?></dd>
    </div>
</dl>

<div class="mt-6 grid gap-6 2xl:grid-cols-5">
    <section class="min-w-0 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm 2xl:col-span-3" aria-labelledby="judul-tren-ketua">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div><h2 id="judul-tren-ketua" class="font-bold">Tren Penghimpunan &amp; Penyaluran</h2><p class="text-sm text-muted">Enam bulan terakhir</p></div>
            <ul class="flex flex-wrap gap-x-4 gap-y-1 text-sm text-muted" aria-label="Keterangan grafik">
                <li class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-full bg-primary"></span>Penghimpunan (Rp)</li>
                <li class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-full bg-violet-700"></span>Penyaluran (Rp)</li>
            </ul>
        </div>
        <div class="mt-3"><?= $this->insert('admin/grafik/tren-ketua', ['tren' => $d['tren'], 'idJudul' => 'judul-tren-ketua']) ?></div>
    </section>

    <section class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm" aria-labelledby="judul-pilar-ketua">
        <div class="flex items-start justify-between gap-3"><div><h2 id="judul-pilar-ketua" class="font-bold">Penyaluran per Pilar</h2><p class="text-sm text-muted">Porsi dari total bulan ini</p></div></div>
        <?php $maksPilar = max([1, ...array_column($d['pilar'], 'total')]); ?>
        <ul class="mt-5 space-y-4">
            <?php foreach ($d['pilar'] as $pilar): ?>
            <?php $porsi = $d['penyaluran'] > 0 ? $pilar['total'] / $d['penyaluran'] * 100 : 0; ?>
            <li>
                <div class="flex items-baseline justify-between gap-2 text-sm"><span class="min-w-0 truncate font-medium"><?= e($pilar['pilar']) ?></span><span class="shrink-0 font-semibold"><?= e(number_format($porsi, 0, ',', '.')) ?>%</span></div>
                <div class="mt-1 h-2 overflow-hidden rounded-full bg-gray-100"><span class="block h-full rounded-full bg-primary" style="width: <?= e(number_format($pilar['total'] / $maksPilar * 100, 2, '.', '')) ?>%"></span></div>
                <p class="mt-1 text-xs text-muted"><?= e(format_rupiah($pilar['total'])) ?></p>
            </li>
            <?php endforeach ?>
        </ul>
        <p class="mt-4 text-xs text-muted">Persentase menunjukkan porsi penyaluran, bukan capaian terhadap target. Target per pilar belum dicatat di sistem.</p>
    </section>

    <section class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm" aria-labelledby="judul-notifikasi-ketua">
        <div class="flex items-center justify-between gap-3"><h2 id="judul-notifikasi-ketua" class="font-bold">Notifikasi Penting</h2></div>
        <ul class="mt-3 divide-y divide-gray-100">
            <?php foreach ($d['notifikasi'] as $notifikasi): ?>
            <li class="flex gap-3 py-3 first:pt-1 last:pb-0">
                <span class="mt-0.5 grid size-8 shrink-0 place-items-center rounded-full <?= $warnaNotifikasi[$notifikasi['warna']] ?? 'bg-surface text-muted' ?>" aria-hidden="true">
                    <?= icon(match ($notifikasi['warna']) { 'amber' => 'alert', 'blue' => 'info', 'red' => 'document', default => 'check-circle' }, 'size-4') ?>
                </span>
                <div class="min-w-0">
                    <?php if ($notifikasi['tautan'] !== null && !$kepala): ?><a href="<?= e(url($notifikasi['tautan'])) ?>" class="text-sm font-semibold hover:text-primary"><?= e($notifikasi['judul']) ?></a>
                    <?php else: ?><p class="text-sm font-semibold"><?= e($notifikasi['judul']) ?></p><?php endif ?>
                    <p class="text-xs text-muted"><?= e($notifikasi['pesan']) ?></p>
                </div>
            </li>
            <?php endforeach ?>
        </ul>
    </section>
</div>

<div class="mt-6 grid gap-6 xl:grid-cols-2">
    <section class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm" aria-labelledby="judul-sumber-ketua">
        <h2 id="judul-sumber-ketua" class="font-bold">Penghimpunan per Perangkat Daerah</h2>
        <p class="text-sm text-muted">Setoran bulan ini · kontribusi menurut sumber tercatat</p>
        <?= $this->insert('admin/grafik/donat-distribusi', ['item' => $donasiSumber, 'judul' => 'Penghimpunan per Perangkat Daerah', 'satuan' => 'rupiah']) ?>
        <?php if ($totalSumber === 0): ?><p class="mt-2 text-xs text-muted">Belum ada setoran Perangkat Daerah bulan ini.</p><?php endif ?>
    </section>
    <section class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm" aria-labelledby="judul-asnaf-ketua">
        <h2 id="judul-asnaf-ketua" class="font-bold">Penyaluran per Asnaf</h2>
        <p class="text-sm text-muted">Penyaluran dana zakat bulan ini</p>
        <?= $this->insert('admin/grafik/donat-distribusi', ['item' => $d['asnaf'], 'judul' => 'Penyaluran per Asnaf', 'satuan' => 'rupiah']) ?>
        <?php if ($totalAsnaf === 0): ?><p class="mt-2 text-xs text-muted">Belum ada penyaluran dana zakat yang tercatat per asnaf bulan ini.</p><?php endif ?>
    </section>
</div>

<section class="mt-6 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm" aria-labelledby="judul-kecamatan-ketua">
    <div class="flex flex-wrap items-start justify-between gap-3"><div><h2 id="judul-kecamatan-ketua" class="font-bold">Penghimpunan per Kecamatan</h2><p class="text-sm text-muted">Setoran Perangkat Daerah kecamatan bulan ini</p></div></div>
    <?php if ($d['kecamatan'] === []): ?>
    <p class="mt-4 rounded-xl bg-surface px-4 py-6 text-center text-sm text-muted">Belum ada setoran kecamatan tercatat bulan ini.</p>
    <?php else: ?>
    <ul class="mt-4 grid gap-x-8 gap-y-4 sm:grid-cols-2 lg:grid-cols-4">
        <?php foreach ($d['kecamatan'] as $wilayah): ?>
        <li><div class="flex items-baseline justify-between gap-2 text-sm"><span class="font-medium"><?= e($wilayah['label']) ?></span><span class="font-semibold"><?= e(rupiah_ringkas($wilayah['total'])) ?></span></div>
            <div class="mt-1 h-2 overflow-hidden rounded-full bg-gray-100"><span class="block h-full rounded-full bg-primary" style="width: <?= e(number_format($wilayah['total'] / $maksKecamatan * 100, 2, '.', '')) ?>%"></span></div>
        </li>
        <?php endforeach ?>
    </ul>
    <?php endif ?>
    <p class="mt-4 text-xs text-muted">Project belum memiliki data koordinat/geometri wilayah, sehingga sebaran ditampilkan sebagai perbandingan nominal, bukan peta.</p>
</section>

<section class="mt-6 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm" aria-labelledby="judul-transaksi-ketua">
    <div class="flex flex-wrap items-center justify-between gap-3"><div><h2 id="judul-transaksi-ketua" class="font-bold">Transaksi Terbaru</h2><p class="text-sm text-muted">Penghimpunan terverifikasi dan penyaluran yang tercatat</p></div></div>
    <?php if ($d['terbaru'] === []): ?><p class="mt-4 rounded-xl bg-surface px-4 py-6 text-center text-sm text-muted">Belum ada transaksi tercatat.</p>
    <?php else: ?>
    <div class="relative mt-3 overflow-x-auto" tabindex="0"><table class="w-full min-w-[620px] text-left text-sm">
        <thead class="border-b border-gray-200 text-xs uppercase tracking-wide text-muted"><tr><th scope="col" class="py-2 pr-4">Tanggal</th><th scope="col" class="py-2 pr-4">Jenis</th><th scope="col" class="py-2 pr-4">Keterangan</th><th scope="col" class="py-2 pr-4 text-right">Nominal</th><th scope="col" class="py-2 text-right">Status</th></tr></thead>
        <tbody class="divide-y divide-gray-100">
            <?php foreach ($d['terbaru'] as $transaksi): ?>
            <tr><td class="whitespace-nowrap py-3 pr-4 text-muted"><?= e(tgl_id(substr((string) $transaksi['tanggal'], 0, 10))) ?> <span class="text-xs"><?= e(substr((string) $transaksi['tanggal'], 11, 5)) ?></span></td><td class="py-3 pr-4"><?= e($transaksi['jenis']) ?></td><td class="py-3 pr-4 font-medium"><?= e($transaksi['detail']) ?></td><td class="whitespace-nowrap py-3 pr-4 text-right font-semibold"><?= e(format_rupiah($transaksi['nominal'])) ?></td><td class="py-3 text-right"><span class="rounded-full bg-green-100 px-2.5 py-1 text-xs font-semibold text-green-800"><?= e($transaksi['status']) ?></span></td></tr>
            <?php endforeach ?>
        </tbody>
    </table></div>
    <?php endif ?>
</section>
