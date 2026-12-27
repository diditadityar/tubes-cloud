<?php // Profil anggota kelompok, wajib menurut panduan tugas.
require __DIR__ . '/../inc/app.php'; mulai();
$semua = db()->query('SELECT nama, nim, peran FROM anggota ORDER BY id')->fetchAll();
atas('Anggota kelompok'); ?>
<div class="gulir panel"><table><tr><th>Nama</th><th>NIM</th><th>Peran</th></tr>
<?php foreach ($semua as $a): ?><tr><td><?= e($a['nama']) ?></td><td><?= e($a['nim'] ?? 'Belum diisi') ?></td><td><?= e($a['peran']) ?></td></tr><?php endforeach ?>
</table></div>
<?php bawah();
