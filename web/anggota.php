<?php // Profil anggota kelompok, wajib menurut panduan tugas.
require __DIR__ . '/../inc/app.php'; mulai();
$semua = db()->query('SELECT nama, nim, peran FROM anggota ORDER BY id')->fetchAll();
atas('Anggota kelompok'); ?>
<p class="redup catatan">Tugas Besar Komputasi Awan (BBK3CAB3)</p>
<div class="gulir"><table><thead><tr><th>Nama</th><th>NIM</th><th>Peran</th></tr></thead><tbody>
<?php foreach ($semua as $a): ?><tr><td data-label="Nama"><?= e($a['nama']) ?></td><td data-label="NIM"><?= e($a['nim'] ?? 'Belum diisi') ?></td><td data-label="Peran"><?= e($a['peran']) ?></td></tr><?php endforeach ?>
</tbody></table></div>
<?php bawah();
