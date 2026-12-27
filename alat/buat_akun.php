<?php
// Membuat password login. Jalankan di salah satu server web:
//   sudo php /var/www/alat/buat_akun.php devrizal
if (PHP_SAPI !== 'cli') exit;
require __DIR__ . '/../inc/app.php';
$user = $argv[1] ?? exit("Pakai: php buat_akun.php <username>\n");
echo "Password baru untuk $user: ";
$pass = trim((string) fgets(STDIN));
if (strlen($pass) < 8) exit("Minimal 8 karakter.\n");
$q = db()->prepare('UPDATE anggota SET password_hash = ? WHERE username = ?');
$q->execute([password_hash($pass, PASSWORD_DEFAULT), $user]);
echo $q->rowCount() ? "Berhasil.\n" : "Username tidak ditemukan.\n";
