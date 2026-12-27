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

// Gambar sederhana untuk tiap game, dipilih dari id game.
function ikon(int $id): string {
    $bentuk = [
        1 => '<path d="M32 8l20 8v14c0 13-8 21-20 26C20 51 12 43 12 30V16z"/><path d="M32 20v24M22 30h20" stroke-width="4"/>',
        2 => '<circle cx="32" cy="32" r="22"/><circle cx="32" cy="32" r="6"/><path d="M10 32h16M38 32h16M32 38v16"/>',
        3 => '<path d="M8 42h48l-7 12H15zM32 8v34M32 12l18 22H32M28 18L14 34h14"/>',
        4 => '<path d="M32 56V30M32 38C18 38 12 30 12 18c12 0 20 6 20 20zM32 32c0-12 8-18 20-18 0 12-6 18-20 18z"/>',
    ][$id] ?? '<circle cx="32" cy="32" r="20"/>';
    return '<svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="3" stroke-linejoin="round" stroke-linecap="round" aria-hidden="true">' . $bentuk . '</svg>';
}

function atas(string $judul): void {
    global $cfg;
    $u = $_SESSION['user'] ?? null;
    header('Cache-Control: no-store');
    ?><!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($judul) ?> - <?= NAMA_TOKO ?></title><link rel="icon" href="data:,">
<style><?php readfile(__DIR__ . '/style.css') ?></style></head><body>
<header><div class="isi"><a class="merek" href="/"><?= NAMA_TOKO ?></a>
<nav><a href="/">Game</a><a href="/pesanan.php">Pesanan</a><a href="/anggota.php">Kelompok</a>
<?php if ($u): ?><form method="post" action="/logout.php"><?= token() ?><button class="link">Keluar</button></form><?php else: ?><a href="/login.php">Login</a><?php endif ?></nav>
<span class="server s<?= e($cfg['server_id']) ?>">Server <?= e($cfg['server_id']) ?></span></div></header>
<main class="isi"><h1><?= e($judul) ?></h1><?php
}
function bawah(): void {
    global $cfg;
    echo '</main><footer class="isi">Simulasi untuk Tugas Besar Komputasi Awan. Game, harga, dan pembayaran di web ini tidak asli.<br>'
       . 'Halaman ini dijawab oleh server ' . e($cfg['server_id']) . ' (' . e(gethostname()) . ').</footer></body></html>';
}
