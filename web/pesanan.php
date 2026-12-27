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
<?php if (!$semua): ?>
<div class="kosong"><h2>Belum ada pesanan</h2><p>Pilih game untuk mulai top up.</p><a class="tombol" href="/">Pilih game</a></div>
<?php else: ?>
<p class="redup">Total yang sudah dibayar</p><p class="jumlah"><?= rupiah(array_sum(array_column(array_filter($semua, fn($s) => $s['status'] === 'Berhasil'), 'harga'))) ?></p>
<h2>Pesanan terakhir</h2>
<div class="gulir"><table><thead><tr><th>No</th><th>Pesanan</th><th>User ID</th><th>Harga</th><th>Status</th><th>Dibuat lewat</th><th>Dibayar lewat</th></tr></thead><tbody>
<?php foreach ($semua as $s): ?><tr><td data-label="No"><?= $s['id'] ?></td><td data-label="Pesanan"><?= e($s['nama']) ?>, <?= $s['jumlah'] . ' ' . e($s['mata_uang']) ?></td><td data-label="User ID"><?= e($s['user_id_game']) ?></td><td data-label="Harga"><?= rupiah($s['harga']) ?></td>
<td data-label="Status"><?php if ($s['status'] === 'Berhasil'): ?><span class="lunas">Berhasil</span><?php else: ?><div><span class="tunggu">Menunggu bayar</span><form method="post"><?= token() ?><input type="hidden" name="id" value="<?= $s['id'] ?>"><button class="tombol">Bayar (simulasi)</button></form></div><?php endif ?></td>
<td data-label="Dibuat lewat">Server <?= e($s['dibuat_server']) ?></td><td data-label="Dibayar lewat"><?= $s['dibayar_server'] ? 'Server ' . e($s['dibayar_server']) : '-' ?></td></tr><?php endforeach ?>
</tbody></table></div><?php endif ?>
<?php bawah();
