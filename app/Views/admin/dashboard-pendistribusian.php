<?php
/**
 * Dashboard pendistribusian. Sumber: tabel distribusi dan agregat statistik; tidak memakai data individu mustahik.
 * @var App\Core\View $this
 * @var array $d
 * @var array $periode
 * @var string $filter
 */
use App\Core\Auth;
use App\Models\Distribusi;
use App\Services\StatistikZakatService as Statistik;

$this->layout('admin', ['title' => 'Dashboard Pendistribusian']);
$r = $d['ringkasan'];
$totalAsnaf = array_sum(array_column($d['penerimaPerAsnaf'], 'total'));
$pilarDonat = array_map(static fn (array $p): array => ['label' => $p['pilar'], 'total' => $p['total']], $d['perPilar']);
$asnafDonat = $d['penerimaPerAsnaf'];
$jumlahKecamatan = count(array_filter(array_keys(Distribusi::KECAMATAN), static fn (string $nama): bool => $nama !== 'Lintas kecamatan'));
$kelasInput = 'h-10 rounded-full border border-gray-300 bg-white px-4 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/30';
$delta = null;
if ($r['total_lalu'] !== null) {
    if ($r['total_lalu'] > 0) {
        $persen = ($r['total'] - $r['total_lalu']) / $r['total_lalu'] * 100;
        $delta = [$persen >= 0, ($persen >= 0 ? '+' : '−') . number_format(abs($persen), abs($persen) < 10 ? 1 : 0, ',', '.') . '%'];
    } elseif ($r['total'] > 0) {
        $delta = [true, 'baru'];
    }
}
?>
<div class="flex flex-wrap items-end justify-between gap-4">
    <div>
        <p class="text-sm font-semibold text-primary">Dashboard</p>
        <h1 class="mt-1 text-2xl font-bold">Dashboard Pendistribusian</h1>
        <p class="mt-1 text-sm text-muted">Monitoring penyaluran dana, penerima manfaat, program, dan jangkauan wilayah · <?= e($periode['label']) ?></p>
    </div>
    <?php if (!Auth::kepala()): ?>
    <?= $this->insert('components/button', ['label' => 'Catat penyaluran', 'href' => '/admin/distribusi/baru', 'size' => 'sm']) ?>
    <?php endif ?>
</div>

<form method="get" action="<?= e(url('admin/dashboard-pendistribusian')) ?>" class="mt-5 flex flex-wrap items-center gap-2">
    <label for="periode-distribusi" class="text-sm font-semibold">Periode</label>
    <select id="periode-distribusi" name="periode" class="<?= e($kelasInput) ?>">
        <?php foreach (['6b' => '6 bulan terakhir', '12b' => '12 bulan terakhir', 'ini' => 'Tahun ini', 'lalu' => 'Tahun lalu', '30h' => '30 hari terakhir', '90h' => '90 hari terakhir'] as $k => $label): ?>
        <option value="<?= e($k) ?>"<?= $filter === $k ? ' selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach ?>
    </select>
    <button type="submit" class="inline-flex h-10 items-center rounded-full bg-primary px-5 text-sm font-semibold text-white hover:bg-primary-dark">Terapkan</button>
</form>

<dl class="mt-5 grid gap-4 sm:grid-cols-2 2xl:grid-cols-4">
    <div class="rounded-2xl border border-gray-200 bg-white p-5">
        <dt class="text-sm text-muted">Total penyaluran</dt>
        <dd class="mt-1 text-2xl font-bold text-ink"><?= e(format_rupiah($r['total'])) ?></dd>
        <?php if ($delta !== null): ?><dd class="mt-1 text-sm"><span class="font-semibold <?= $delta[0] ? 'text-green-800' : 'text-red-700' ?>"><?= e($delta[1]) ?></span> <span class="text-muted">dari periode sebelumnya</span></dd><?php endif ?>
    </div>
    <div class="rounded-2xl border border-gray-200 bg-white p-5">
        <dt class="text-sm text-muted">Penerima manfaat tercatat</dt>
        <dd class="mt-1 text-2xl font-bold text-ink"><?= e(number_format($r['penerima'], 0, ',', '.')) ?> <span class="text-base font-semibold text-muted">jiwa</span></dd>
        <dd class="mt-1 text-sm text-muted">Jumlah penerima pada catatan penyaluran</dd>
    </div>
    <div class="rounded-2xl border border-gray-200 bg-white p-5">
        <dt class="text-sm text-muted">Program dengan penyaluran</dt>
        <dd class="mt-1 text-2xl font-bold text-ink"><?= e(number_format($d['programAktif'], 0, ',', '.')) ?> <span class="text-base font-semibold text-muted">program</span></dd>
        <dd class="mt-1 text-sm text-muted">Sub-program yang memiliki catatan pada periode ini</dd>
    </div>
    <div class="rounded-2xl border border-gray-200 bg-white p-5">
        <dt class="text-sm text-muted">Kecamatan terjangkau</dt>
        <dd class="mt-1 text-2xl font-bold text-ink"><?= e($d['kecamatanTerjangkau']) ?> / <?= e($jumlahKecamatan) ?> <span class="text-base font-semibold text-muted">kecamatan</span></dd>
        <dd class="mt-1 text-sm text-muted">Berdasarkan kecamatan pada catatan penyaluran</dd>
    </div>
</dl>

<div class="mt-6 grid gap-6 2xl:grid-cols-5">
    <section class="min-w-0 rounded-2xl border border-gray-200 bg-white p-5 2xl:col-span-3" aria-labelledby="judul-tren-distribusi">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div><h2 id="judul-tren-distribusi" class="font-bold">Tren penyaluran</h2><p class="text-sm text-muted">Nominal disalurkan per <?= e($periode['satuan'] === 'tahun' ? 'tahun' : 'bulan') ?> · <?= e($periode['label']) ?></p></div>
            <span class="inline-flex items-center gap-2 text-sm text-muted"><span class="size-2.5 rounded-full bg-primary"></span>Penyaluran (Rp)</span>
        </div>
        <?php if (array_sum(array_column($d['tren'], 'salur')) > 0): ?>
        <div class="mt-3"><?= $this->insert('admin/grafik/tren-distribusi', ['tren' => $d['tren'], 'idJudul' => 'judul-tren-distribusi']) ?></div>
        <?php else: ?><p class="mt-8 rounded-xl bg-surface px-4 py-8 text-center text-sm text-muted">Belum ada data penyaluran pada periode ini.</p><?php endif ?>
        <details class="mt-3 text-sm">
            <summary class="cursor-pointer font-semibold text-primary">Tampilkan sebagai tabel</summary>
            <div class="relative mt-3 max-h-72 overflow-auto rounded-xl border border-gray-200" tabindex="0">
                <table class="w-full min-w-[360px] text-right"><thead class="sticky top-0 bg-surface text-xs text-muted"><tr><th scope="col" class="px-3 py-2 text-left">Periode</th><th scope="col" class="px-3 py-2">Penyaluran</th></tr></thead>
                    <tbody class="divide-y divide-gray-100"><?php foreach ($d['tren'] as $b): ?><tr><th scope="row" class="px-3 py-2 text-left font-medium"><?= e($b['judul']) ?></th><td class="px-3 py-2 font-semibold"><?= e(format_rupiah($b['salur'])) ?></td></tr><?php endforeach ?></tbody>
                </table>
            </div>
        </details>
    </section>

    <section class="rounded-2xl border border-gray-200 bg-white p-5 2xl:col-span-2" aria-labelledby="judul-wilayah-dashboard">
        <div class="flex items-start justify-between gap-3"><div><h2 id="judul-wilayah-dashboard" class="font-bold">Sebaran penyaluran per kecamatan</h2><p class="text-sm text-muted">Nominal pada periode terpilih</p></div></div>
        <?php $maksWilayah = max([1, ...array_column($d['perWilayah'], 'total')]); ?>
        <ul class="mt-4 space-y-3">
            <?php foreach ($d['perWilayah'] as $wilayah): ?>
            <li>
                <div class="flex items-baseline justify-between gap-3 text-sm"><span class="font-medium"><?= e($wilayah['label']) ?></span><span class="shrink-0 font-semibold"><?= e(rupiah_ringkas($wilayah['total'])) ?></span></div>
                <div class="mt-1 h-2 overflow-hidden rounded-full bg-gray-100"><span class="block h-full rounded-full bg-primary" style="width: <?= e(number_format($wilayah['total'] / $maksWilayah * 100, 2, '.', '')) ?>%"></span></div>
            </li>
            <?php endforeach ?>
        </ul>
        <p class="mt-4 text-xs text-muted">Lokasi mengikuti pilihan kecamatan pada data distribusi. Data koordinat dan peta wilayah belum tersedia.</p>
    </section>
</div>

<div class="mt-6 grid gap-6 xl:grid-cols-2">
    <section class="min-w-0 rounded-2xl border border-gray-200 bg-white p-5" aria-labelledby="judul-pilar-dashboard">
        <h2 id="judul-pilar-dashboard" class="font-bold">Penyaluran per pilar</h2>
        <p class="text-sm text-muted">Proporsi nominal penyaluran · <?= e($periode['label']) ?></p>
        <?= $this->insert('admin/grafik/donat-distribusi', ['item' => $pilarDonat, 'judul' => 'Penyaluran per pilar', 'satuan' => 'rupiah']) ?>
    </section>
    <section class="min-w-0 rounded-2xl border border-gray-200 bg-white p-5" aria-labelledby="judul-asnaf-dashboard">
        <h2 id="judul-asnaf-dashboard" class="font-bold">Penerima manfaat per asnaf</h2>
        <p class="text-sm text-muted">Jumlah jiwa pada penyaluran dana zakat · <?= e($periode['label']) ?></p>
        <?= $this->insert('admin/grafik/donat-distribusi', ['item' => $asnafDonat, 'judul' => 'Penerima manfaat per asnaf', 'satuan' => 'jiwa']) ?>
        <?php if ($totalAsnaf === 0): ?><p class="mt-2 text-xs text-muted">Belum ada jumlah penerima yang tercatat per asnaf. Asnaf tersedia untuk distribusi dana zakat.</p><?php endif ?>
    </section>
</div>

<section class="mt-6 rounded-2xl border border-gray-200 bg-white p-5" aria-labelledby="judul-aktivitas-distribusi">
    <div class="flex flex-wrap items-center justify-between gap-3"><div><h2 id="judul-aktivitas-distribusi" class="font-bold">Penyaluran terbaru</h2><p class="text-sm text-muted">Catatan pada periode terpilih</p></div>
        <?php if (!Auth::kepala()): ?><a href="<?= e(url('admin/distribusi')) ?>" class="text-sm font-semibold text-primary underline">Semua penyaluran</a><?php endif ?>
    </div>
    <?php if ($d['terbaru'] === []): ?><p class="mt-4 rounded-xl bg-surface px-4 py-8 text-center text-sm text-muted">Belum ada penyaluran pada periode ini.</p>
    <?php else: ?>
    <div class="relative mt-3 overflow-x-auto" tabindex="0"><table class="w-full min-w-[650px] text-left text-sm">
        <thead class="border-b border-gray-200 text-xs uppercase tracking-wide text-muted"><tr><th scope="col" class="py-2 pr-4">Tanggal</th><th scope="col" class="py-2 pr-4">Nama kegiatan</th><th scope="col" class="py-2 pr-4">Pilar / sub-program</th><th scope="col" class="py-2 pr-4 text-right">Penerima</th><th scope="col" class="py-2 text-right">Nominal</th></tr></thead>
        <tbody class="divide-y divide-gray-100"><?php foreach ($d['terbaru'] as $baris): ?><tr>
            <td class="whitespace-nowrap py-3 pr-4 text-muted"><?= e(tgl_id($baris['tgl'])) ?></td>
            <td class="py-3 pr-4 font-semibold"><?php if (Auth::kepala()): ?><?= e($baris['nama_program']) ?><?php else: ?><a class="hover:text-primary hover:underline" href="<?= e(url('admin/distribusi/' . (int) $baris['id'] . '/ubah')) ?>"><?= e($baris['nama_program']) ?></a><?php endif ?></td>
            <td class="py-3 pr-4 text-muted"><?= e($baris['pilar'] . ' — ' . $baris['sub']) ?></td><td class="py-3 pr-4 text-right text-muted"><?= $baris['penerima'] !== null ? e(number_format((int) $baris['penerima'], 0, ',', '.')) : '—' ?></td><td class="whitespace-nowrap py-3 text-right font-semibold"><?= e(format_rupiah($baris['nominal'])) ?></td>
        </tr><?php endforeach ?></tbody>
    </table></div>
    <?php endif ?>
</section>
