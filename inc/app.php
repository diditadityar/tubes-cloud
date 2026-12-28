<?php
// Bagian yang dipakai semua halaman: konfigurasi, koneksi database, status login, tampilan.
const NAMA_TOKO = 'Tubes Top Up'; // ganti nama toko di sini
$cfg = parse_ini_file(getenv('WEBAPP_INI') ?: '/etc/webapp.ini', false, INI_SCANNER_RAW);

function db(): PDO {
    global $cfg;
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO(
            "mysql:host={$cfg['db_host']};dbname={$cfg['db_name']};charset=utf8mb4",
            $cfg['db_user'], $cfg['db_pass'],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
             PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
             PDO::ATTR_TIMEOUT => 3]
        );
    }
    return $pdo;
}

// Menyimpan status login ke tabel "sesi" di database.
class SesiDatabase implements SessionHandlerInterface {
    public function open(string $path, string $name): bool { return true; }
    public function close(): bool { return true; }
    public function read(string $id): string {
        $q = db()->prepare('SELECT data FROM sesi WHERE id = ? AND diubah > ?');
        $q->execute([$id, time() - 7200]);
        return (string) $q->fetchColumn();
    }
    public function write(string $id, string $data): bool {
        return db()->prepare('REPLACE INTO sesi (id, data, diubah) VALUES (?, ?, ?)')
                   ->execute([$id, $data, time()]);
    }
    public function destroy(string $id): bool {
        return db()->prepare('DELETE FROM sesi WHERE id = ?')->execute([$id]);
    }
    public function gc(int $max): int|false {
        $q = db()->prepare('DELETE FROM sesi WHERE diubah < ?');
        $q->execute([time() - 7200]);
        return $q->rowCount();
    }
}

function e($s): string { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }

function mulai(): void {
    set_exception_handler(function (Throwable $x) {
        global $cfg;
        error_log($x->getMessage());
        http_response_code(503);
        echo '<h1>Database tidak bisa dihubungi</h1><p>Dijawab oleh server ' . e($cfg['server_id']) . '</p>';
    });
    session_set_save_handler(new SesiDatabase(), true);
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
    $_SESSION['token'] ??= bin2hex(random_bytes(16));
}

function wajib_login(): array {
    if (empty($_SESSION['user'])) {
        // Setelah login, user dikembalikan ke halaman yang tadi dibuka.
        $_SESSION['tujuan'] = $_SERVER['REQUEST_METHOD'] === 'GET' ? $_SERVER['REQUEST_URI'] : '/';
        header('Location: /login.php'); exit;
    }
    return $_SESSION['user'];
}

// Memastikan form dikirim dari web ini sendiri.
function cek_token(): void {
    if (!hash_equals($_SESSION['token'], (string) ($_POST['token'] ?? ''))) {
        http_response_code(403); exit('Form tidak valid, buka ulang halamannya.');
    }
}
function token(): string { return '<input type="hidden" name="token" value="' . e($_SESSION['token']) . '">'; }

function rupiah($n): string { return 'Rp' . number_format((int) $n, 0, ',', '.'); }

// Cover game: taruh gambar di inc/cover/ dengan nama sesuai id game, misalnya 1.webp, 2.jpg, atau 3.png.
// Isi gambar ditulis langsung di halaman (base64), jadi browser tidak meminta file terpisah ke load balancer.
// Kalau gambarnya belum ada, yang tampil pola sederhana di atas warna game.
// Selain id game, bisa juga dipanggil ikon('banner') untuk gambar inc/cover/banner.*
function ikon(int|string $id): string {
    foreach (['webp' => 'webp', 'jpg' => 'jpeg', 'png' => 'png'] as $akhiran => $jenis) {
        $file = __DIR__ . "/cover/$id.$akhiran";
        if (is_file($file)) return "<img alt=\"\" src=\"data:image/$jenis;base64," . base64_encode(file_get_contents($file)) . '">';
    }
    $pola = [
        // batu permata
        1 => '<path d="M0 0h200L0 160z" opacity=".1"/><path d="M60 95h80l25 35-65 80-65-80z" opacity=".9"/><path d="M60 95l15 35h50l15-35-40 35z" fill="#000" opacity=".18"/><path d="M75 130h50l-25 80z" fill="#000" opacity=".1"/><path d="M160 40l8 16-8 16-8-16zM35 50l6 12-6 12-6-12zM170 215l6 12-6 12-6-12z"/>',
        // tumpukan koin
        2 => '<circle cx="100" cy="135" r="130" opacity=".08"/><circle cx="100" cy="135" r="95" opacity=".1"/><g stroke="#000" stroke-opacity=".25" stroke-width="3"><ellipse cx="100" cy="190" rx="52" ry="18"/><ellipse cx="100" cy="170" rx="52" ry="18"/><ellipse cx="100" cy="150" rx="52" ry="18"/><ellipse cx="100" cy="130" rx="52" ry="18"/><ellipse cx="100" cy="110" rx="52" ry="18"/></g>',
        // matahari dan ombak
        3 => '<circle cx="100" cy="115" r="48" opacity=".9"/><circle cx="100" cy="115" r="75" opacity=".12"/><circle cx="100" cy="115" r="105" opacity=".1"/><path d="M0 150q25-20 50 0t50 0 50 0 50 0v120H0z" opacity=".35"/><path d="M0 185q25-20 50 0t50 0 50 0 50 0v90H0z" opacity=".4"/><path d="M0 222q25-20 50 0t50 0 50 0 50 0v60H0z" opacity=".6"/>',
        // susunan kubus
        4 => '<g><path d="M100 70l40 23-40 23-40-23z"/><path d="M60 93l40 23v46l-40-23z" opacity=".55"/><path d="M140 93l-40 23v46l40-23z" opacity=".3"/><path d="M60 139l40 23-40 23-40-23z"/><path d="M20 162l40 23v46l-40-23z" opacity=".55"/><path d="M100 162l-40 23v46l40-23z" opacity=".3"/><path d="M140 139l40 23-40 23-40-23z"/><path d="M100 162l40 23v46l-40-23z" opacity=".55"/><path d="M180 162l-40 23v46l40-23z" opacity=".3"/></g>',
        // pegunungan
        5 => '<circle cx="145" cy="75" r="24" opacity=".9"/><path d="M0 170l55-75 45 60 35-40 65 80v75H0z" opacity=".35"/><path d="M0 215l70-90 60 75 25-28 45 48v50H0z" opacity=".7"/><path d="M70 125l-23 30 13-4 10 9 11-9 12 3z"/>',
        // lapangan bola dilihat dari atas
        6 => '<path d="M0 0h40v270H0zM80 0h40v270H80zM160 0h40v270h-40z" opacity=".08"/><g fill="none" stroke="#fff" stroke-width="5" opacity=".85"><path d="M-5 135h210M55 0v45h90V0M55 270v-45h90v45"/><circle cx="100" cy="135" r="46"/></g><circle cx="100" cy="135" r="15"/>',
    ][$id] ?? '<circle cx="100" cy="135" r="70" opacity=".3"/>';
    return '<svg viewBox="0 0 200 270" preserveAspectRatio="xMidYMid slice" fill="#fff" aria-hidden="true">' . $pola . '</svg>';
}

// $h1 = false dipakai halaman yang menulis judulnya sendiri.
function atas(string $judul, bool $h1 = true): void {
    global $cfg;
    $u = $_SESSION['user'] ?? null;
    header('Cache-Control: no-store');
    // Menandai menu halaman yang sedang dibuka.
    $hal = basename($_SERVER['SCRIPT_NAME']);
    $aktif = fn(string $file): string => $hal === $file ? ' aria-current="page"' : '';
    ?><!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($judul) ?> - <?= NAMA_TOKO ?></title><link rel="icon" href="data:,">
<style><?php readfile(__DIR__ . '/style.css') ?></style></head><body class="hal-<?= basename($hal, '.php') ?>">
<header><div class="isi"><a class="merek" href="/"><?php readfile(__DIR__ . '/cover/logo.svg') ?><?= NAMA_TOKO ?></a>
<span class="server s<?= e($cfg['server_id']) ?>">Server <?= e($cfg['server_id']) ?></span>
<nav><a href="/"<?= $hal === 'game.php' ? ' aria-current="true"' : $aktif('index.php') ?>>Game</a><a href="/pesanan.php"<?= $aktif('pesanan.php') ?>>Pesanan</a><a href="/anggota.php"<?= $aktif('anggota.php') ?>>Kelompok</a>
<?php if ($u): ?><form method="post" action="/logout.php"><?= token() ?><button class="masuk">Keluar</button></form><?php else: ?><a class="masuk" href="/login.php"<?= $aktif('login.php') ?>>Login</a><?php endif ?></nav></div></header>
<main class="isi"><?php if ($h1): ?><h1><?= e($judul) ?></h1><?php endif ?><?php
}
function bawah(): void { echo '</main></body></html>'; }
