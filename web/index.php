<?php // Halaman utama: daftar game.
require __DIR__ . '/../inc/app.php'; mulai();
$game = db()->query('SELECT g.*, EXISTS(SELECT 1 FROM paket p WHERE p.game_id = g.id AND p.stok > 0) AS promo FROM game g ORDER BY g.id')->fetchAll();
$promo = array_filter($game, fn($g) => $g['promo']);
atas('Pilih game untuk top up', false); ?>
<section class="pembuka"><div><p class="redup">Mau top up apa hari ini?</p>
<h1>Pilih game, isi ID, <span class="garis">langsung top up</span></h1>
<p><?php if ($promo): ?>Flash sale sedang jalan di <?= e(implode(', ', array_column($promo, 'nama'))) ?>. Stoknya terbatas.<?php else: ?>Pilih paket yang kamu butuhkan, harganya terlihat sebelum memesan.<?php endif ?></p>
<a class="tombol" href="#game">Lihat game</a><a class="teks" href="/pesanan.php">Pesanan saya</a></div>
<div class="banner"><?= ikon('banner') ?></div></section>
<section id="game"><h2>Semua game</h2>
<p class="redup catatan">Simulasi untuk Tugas Besar Komputasi Awan. Game, harga, dan pembayaran di web ini tidak asli.</p>
<div class="daftar"><?php foreach ($game as $g): ?>
<a class="game" href="/game.php?id=<?= $g['id'] ?>"><span class="seni" style="background:<?= e($g['warna']) ?>"><?= ikon($g['id']) ?><?php if ($g['promo']): ?><em>Flash sale</em><?php endif ?></span>
<strong><?= e($g['nama']) ?></strong><span class="redup"><?= e($g['mata_uang']) ?></span></a>
<?php endforeach ?></div></section>
<section><h2 class="tengah">Cara top up</h2>
<ol class="langkah"><li><?php readfile(__DIR__ . '/../inc/cover/langkah-1.svg') ?><strong>1. Pilih game</strong>Buka game yang mau kamu isi.</li><li><?php readfile(__DIR__ . '/../inc/cover/langkah-2.svg') ?><strong>2. Isi ID dan paket</strong>Masukkan User ID, lalu pilih paketnya.</li><li><?php readfile(__DIR__ . '/../inc/cover/langkah-3.svg') ?><strong>3. Bayar</strong>Selesaikan pembayaran simulasi di halaman Pesanan.</li></ol></section>
<?php bawah();
