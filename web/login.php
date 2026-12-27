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
atas('Login'); ?>
<form method="post" class="panel sempit"><?= token() ?>
<?php if ($salah): ?><p class="salah">Username atau password salah.</p><?php endif ?>
<label>Username<input name="username" required autofocus autocomplete="username"></label>
<label>Password<input name="password" type="password" required autocomplete="current-password"></label>
<button>Login</button></form>
<?php bawah();
