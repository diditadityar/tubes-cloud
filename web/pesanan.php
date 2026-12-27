<?php // Riwayat pesanan milik user yang login, dan pembayaran simulasi.
require __DIR__ . '/../inc/app.php'; mulai(); $u = wajib_login();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_token();
    db()->prepare("UPDATE pesanan SET status = 'Berhasil', dibayar_server = ? WHERE id = ? AND anggota_id = ? AND status = 'Menunggu bayar'")
        ->execute([$cfg['server_id'], (int) ($_POST['id'] ?? 0), $u['id']]);
    header('Location: /pesanan.php'); exit;
}
$q = db()->prepare('SELECT s.*, p.jumlah, g.nama, g.mata_uang FROM pesanan s JOIN paket p ON p.id = s.paket_id JOIN game g ON g.id = p.game_id WHERE s.anggota_id = ? ORDER BY s.id DESC');
$q->execute([$u['id']]); $semua = $q->fetchAll();
atas('Pesanan ' . $u['nama']); ?>
<?php if (!$semua): ?><p>Belum ada pesanan. <a href="/">Pilih game</a> untuk mulai top up.</p><?php else: ?>
<div class="gulir panel"><table><tr><th>No</th><th>Pesanan</th><th>User ID</th><th>Harga</th><th>Status</th><th>Dibuat lewat</th><th>Dibayar lewat</th></tr>
<?php foreach ($semua as $s): ?><tr><td><?= $s['id'] ?></td><td><?= e($s['nama']) ?>, <?= $s['jumlah'] . ' ' . e($s['mata_uang']) ?></td><td><?= e($s['user_id_game']) ?></td><td><?= rupiah($s['harga']) ?></td>
<td><?php if ($s['status'] === 'Berhasil'): ?>Berhasil<?php else: ?><form method="post"><?= token() ?><input type="hidden" name="id" value="<?= $s['id'] ?>"><button class="tombol">Bayar (simulasi)</button></form><?php endif ?></td>
<td>Server <?= e($s['dibuat_server']) ?></td><td><?= $s['dibayar_server'] ? 'Server ' . e($s['dibayar_server']) : '-' ?></td></tr><?php endforeach ?>
</table></div><?php endif ?>
<?php bawah();
