<?php // Pilih paket dan buat pesanan.
require __DIR__ . '/../inc/app.php'; mulai(); $u = wajib_login();
$q = db()->prepare('SELECT * FROM game WHERE id = ?'); $q->execute([(int) ($_GET['id'] ?? 0)]);
$g = $q->fetch();
if (!$g) { http_response_code(404); atas('Game tidak ditemukan'); echo '<p><a href="/">Kembali ke daftar game</a></p>'; bawah(); exit; }

$salah = '';
$userGame = trim((string) ($_POST['user_id_game'] ?? ''));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_token();
    $q = db()->prepare('SELECT * FROM paket WHERE id = ? AND game_id = ?');
    $q->execute([(int) ($_POST['paket_id'] ?? 0), $g['id']]);
    $p = $q->fetch();
    if (!$p) { $salah = 'Pilih paket dulu.'; }
    elseif (!preg_match('/^[0-9]{5,15}$/', $userGame)) { $salah = 'User ID harus 5 sampai 15 angka.'; }
    else {
        // Stok dikurangi dan pesanan disimpan dalam satu transaksi. Syarat "stok > 0"
        // membuat stok tidak bisa minus walaupun dua server web memproses pesanan bersamaan.
        db()->beginTransaction();
        $ada = true;
        if ($p['stok'] !== null) {
            $q = db()->prepare('UPDATE paket SET stok = stok - 1 WHERE id = ? AND stok > 0');
            $q->execute([$p['id']]);
            $ada = $q->rowCount() === 1;
        }
        if ($ada) {
            db()->prepare('INSERT INTO pesanan (anggota_id, paket_id, user_id_game, harga, dibuat_server) VALUES (?, ?, ?, ?, ?)')
                ->execute([$u['id'], $p['id'], $userGame, $p['harga'], $cfg['server_id']]);
            db()->commit();
            header('Location: /pesanan.php'); exit;
        }
        db()->rollBack();
        $salah = 'Stok flash sale sudah habis.';
    }
}
$q = db()->prepare('SELECT * FROM paket WHERE game_id = ? ORDER BY stok IS NULL, harga'); $q->execute([$g['id']]);
$paket = $q->fetchAll();
atas('Top up ' . $g['nama']); ?>
<form method="post"><?= token() ?>
<?php if ($salah): ?><p class="salah" role="alert"><?= e($salah) ?></p><?php endif ?>
<div class="panel"><label class="kolom sempit">User ID di game<input type="text" name="user_id_game" inputmode="numeric" pattern="[0-9]{5,15}" title="5 sampai 15 angka" required value="<?= e($userGame) ?>"></label></div>
<div class="panel"><h2>Pilih paket</h2><fieldset class="paket"><?php foreach ($paket as $p): $habis = $p['stok'] !== null && $p['stok'] < 1; ?>
<label><input type="radio" name="paket_id" value="<?= $p['id'] ?>" required<?= $habis ? ' disabled' : '' ?>>
<b><?= number_format($p['jumlah'], 0, ',', '.') . ' ' . e($g['mata_uang']) ?></b><?= rupiah($p['harga']) ?>
<?php if ($p['stok'] !== null): ?><small>Flash sale, <?= $habis ? 'habis' : 'sisa ' . $p['stok'] ?></small><?php endif ?></label>
<?php endforeach ?></fieldset></div>
<button class="tombol">Buat pesanan</button></form>
<?php bawah();
