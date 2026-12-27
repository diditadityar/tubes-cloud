<?php
require __DIR__ . '/../inc/app.php'; mulai();
$salah = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_token();
    $q = db()->prepare('SELECT id, nama, password_hash FROM anggota WHERE username = ?');
    $q->execute([trim((string) ($_POST['username'] ?? ''))]);
    $u = $q->fetch();
    if ($u && $u['password_hash'] && password_verify((string) ($_POST['password'] ?? ''), $u['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = ['id' => $u['id'], 'nama' => $u['nama']];
        $tujuan = $_SESSION['tujuan'] ?? '/';
        unset($_SESSION['tujuan']);
        header('Location: ' . $tujuan); exit;
    }
    $salah = true;
}
atas('Login', false); ?>
<div class="dua"><form method="post"><h1>Login</h1><p>Masuk dulu untuk membuat pesanan.</p><?= token() ?>
<?php if ($salah): ?><p class="salah" role="alert">Username atau password salah.</p><?php endif ?>
<label class="kolom">Username<input name="username" required autofocus autocomplete="username"></label>
<label class="kolom">Password<input name="password" type="password" required autocomplete="current-password"></label>
<button class="tombol penuh">Login</button></form>
<div class="gelap"><div class="banner"><?= ikon('banner') ?></div></div></div>
<?php bawah();
