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
// Paket yang tadi dipilih tetap tercentang kalau form ditampilkan ulang karena ada salah isi.
$pilih = (int) ($_POST['paket_id'] ?? 0);
$total = 'sama dengan harga paket yang dipilih'; // teks ini dipakai kalau JavaScript mati
atas('Top up ' . $g['nama'], false); ?>
<p class="judul">Top Up</p><p>Isi User ID, pilih paket, lalu cek totalnya.</p>
<div class="rincian"><span class="seni" style="background:<?= e($g['warna']) ?>"><?= ikon($g['id']) ?></span>
<div class="nama"><h1><span class="sr">Top up </span><?= e($g['nama']) ?></h1><p class="redup">Isi ulang <?= e($g['mata_uang']) ?></p></div>
<form method="post" class="pesan"><?= token() ?>
<?php if ($salah): ?><p class="salah" role="alert"><?= e($salah) ?></p><?php endif ?>
<label class="kolom">User ID di game<input type="text" placeholder="5 sampai 15 angka" name="user_id_game" inputmode="numeric" pattern="[0-9]{5,15}" title="5 sampai 15 angka" required value="<?= e($userGame) ?>"></label>
<fieldset><legend>Pilih paket</legend><div class="paket"><?php foreach ($paket as $p): $habis = $p['stok'] !== null && $p['stok'] < 1;
$isi = number_format($p['jumlah'], 0, ',', '.') . ' ' . $g['mata_uang'];
$teks = rupiah($p['harga']) . ' untuk ' . $isi;
$dipilih = !$habis && $p['id'] == $pilih;
if ($dipilih) $total = $teks; ?>
<label><input type="radio" name="paket_id" value="<?= $p['id'] ?>" data-total="<?= e($teks) ?>" required<?= $habis ? ' disabled' : '' ?><?= $dipilih ? ' checked' : '' ?>>
<span><b><?= number_format($p['jumlah'], 0, ',', '.') ?> <i><?= e($g['mata_uang']) ?></i></b><span class="harga"><?= rupiah($p['harga']) ?></span>
<?php if ($p['stok'] !== null): ?><small>Flash sale, <?= $habis ? 'habis' : 'sisa ' . $p['stok'] ?></small><?php endif ?></span></label>
<?php endforeach ?></div></fieldset>
<p class="total" aria-live="polite">Total bayar <strong id="total"><?= e($total) ?></strong></p>
<button class="tombol">Buat pesanan</button></form></div>
<script>
// Menampilkan harga paket yang dipilih. "pageshow" juga jalan saat halaman dibuka lewat tombol Back.
const form = document.querySelector('.pesan');
function hitung() {
  const p = form.querySelector('[name=paket_id]:checked');
  document.getElementById('total').textContent = p ? p.dataset.total : 'Pilih paket dulu';
}
form.addEventListener('change', hitung);
addEventListener('pageshow', hitung);
</script>
<?php bawah();
