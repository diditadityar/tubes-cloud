<?php // Halaman utama: daftar game.
require __DIR__ . '/../inc/app.php'; mulai();
$game = db()->query('SELECT g.*, EXISTS(SELECT 1 FROM paket p WHERE p.game_id = g.id AND p.stok > 0) AS promo FROM game g ORDER BY g.id')->fetchAll();
atas('Pilih game untuk top up'); ?>
<div class="daftar"><?php foreach ($game as $g): ?>
<a class="game" style="background:<?= e($g['warna']) ?>" href="/game.php?id=<?= $g['id'] ?>"><?= ikon($g['id']) ?>
<strong><?= e($g['nama']) ?></strong><?= e($g['mata_uang']) ?><?= $g['promo'] ? ', ada flash sale' : '' ?></a>
<?php endforeach ?></div>
<?php bawah();
