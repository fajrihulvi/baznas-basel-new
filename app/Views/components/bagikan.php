<?php
/**
 * Baris "Bagikan": Facebook, X, WhatsApp, Telegram, Email (tombol bulat bergaris) + opsional "Salin tautan" & "Bagikan lainnya…"
 * (menu berbagi bawaan HP). Dua tombol terakhir tersembunyi sampai JS mendukung (app.js: [data-salin], [data-bagikan-native]).
 * Pratinjau gambar/judul di WhatsApp diambil dari meta Open Graph halaman (layout: image, imageSize, imageAlt, description).
 * Dipakai /tentang, /arsip, /donasi/{slug}.
 *
 * @var string      $tautan  URL absolut halaman yang dibagikan
 * @var string      $teks    teks/judul bagikan
 * @var string      $id      id label "Bagikan" (aria-labelledby)
 * @var string|null $teksWa  pesan WhatsApp/Telegram/Email yang lebih lengkap (tautan ditambahkan di akhir); default = $teks
 * @var bool|null   $salin   tampilkan tombol "Salin tautan" & "Bagikan lainnya…"
 */
$teksUrl = rawurlencode($teks);
$tautanUrl = rawurlencode($tautan);
$pesan = ($teksWa ?? $teks) . "\n\n" . $tautan;
$bagikan = [
    ['Facebook', 'facebook', 'https://www.facebook.com/sharer/sharer.php?u=' . $tautanUrl, 'border-[#1877f2] text-[#1877f2]'],
    ['X (Twitter)', 'twitter', 'https://twitter.com/intent/tweet?url=' . $tautanUrl . '&text=' . $teksUrl, 'border-[#111827] text-[#111827]'],
    ['WhatsApp', 'whatsapp', 'https://wa.me/?text=' . rawurlencode($pesan), 'border-[#128c7e] text-[#128c7e]'],
    ['Telegram', 'send', 'https://t.me/share/url?url=' . $tautanUrl . '&text=' . rawurlencode($teksWa ?? $teks), 'border-[#0088cc] text-[#0088cc]'],
    ['Email', 'mail', 'mailto:?subject=' . $teksUrl . '&body=' . rawurlencode($pesan), 'border-[#dc2626] text-[#dc2626]'],
];
$kelasPil = 'inline-flex h-10 items-center gap-2 rounded-full border-2 border-gray-300 bg-white px-4 text-sm font-semibold text-ink hover:border-primary hover:text-primary';
?>
<div class="mt-6 flex flex-wrap items-center justify-center gap-x-3 gap-y-3">
    <span class="text-base text-muted lg:text-lg" id="<?= e($id) ?>">Bagikan</span>
    <ul class="flex flex-wrap items-center justify-center gap-2" aria-labelledby="<?= e($id) ?>">
        <?php foreach ($bagikan as [$nama, $ikon, $link, $warna]): ?>
        <li>
            <a href="<?= e($link) ?>" target="_blank" rel="noopener" aria-label="Bagikan ke <?= e($nama) ?>"
               class="grid size-10 place-items-center rounded-full border-2 bg-white transition hover:-translate-y-0.5 hover:shadow-md <?= $warna ?>"><?= icon($ikon, 'size-5') ?></a>
        </li>
        <?php endforeach ?>
    </ul>
    <?php if (!empty($salin)): ?>
    <div class="flex w-full flex-wrap justify-center gap-2">
        <button type="button" hidden data-salin="<?= e($tautan) ?>" data-salin-pesan="Tautan disalin" class="<?= $kelasPil ?>"><?= icon('copy', 'size-4') ?>Salin tautan</button>
        <button type="button" hidden data-bagikan-native data-judul="<?= e($teks) ?>" data-teks="<?= e($teksWa ?? $teks) ?>" data-url="<?= e($tautan) ?>" class="<?= $kelasPil ?>"><?= icon('send', 'size-4') ?>Bagikan lainnya…</button>
    </div>
    <?php endif ?>
</div>
