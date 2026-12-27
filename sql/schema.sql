-- Jalankan di server database: sudo mysql < sql/schema.sql
CREATE DATABASE IF NOT EXISTS topup CHARACTER SET utf8mb4;
USE topup;

-- Anggota kelompok, sekaligus akun untuk login.
CREATE TABLE IF NOT EXISTS anggota (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  nim VARCHAR(20) DEFAULT NULL,
  peran VARCHAR(100) NOT NULL,
  username VARCHAR(30) NOT NULL UNIQUE,
  password_hash VARCHAR(255) DEFAULT NULL
);

CREATE TABLE IF NOT EXISTS game (
  id INT PRIMARY KEY,
  nama VARCHAR(60) NOT NULL,
  mata_uang VARCHAR(30) NOT NULL,
  warna CHAR(7) NOT NULL
);

CREATE TABLE IF NOT EXISTS paket (
  id INT PRIMARY KEY,
  game_id INT NOT NULL,
  jumlah INT NOT NULL,
  harga INT NOT NULL,
  stok INT DEFAULT NULL,                 -- NULL = tidak dibatasi, angka = flash sale
  FOREIGN KEY (game_id) REFERENCES game(id)
);

CREATE TABLE IF NOT EXISTS pesanan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  anggota_id INT NOT NULL,
  paket_id INT NOT NULL,
  user_id_game VARCHAR(30) NOT NULL,
  harga INT NOT NULL,
  status ENUM('Menunggu bayar','Berhasil') NOT NULL DEFAULT 'Menunggu bayar',
  dibuat_server VARCHAR(10) NOT NULL,    -- server web yang menerima pesanan
  dibayar_server VARCHAR(10) DEFAULT NULL, -- server web yang memproses pembayaran
  dibuat TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (anggota_id) REFERENCES anggota(id),
  FOREIGN KEY (paket_id) REFERENCES paket(id)
);

-- Status login disimpan di sini, bukan di server web,
-- supaya login tetap berlaku walaupun load balancer memindahkan user.
CREATE TABLE IF NOT EXISTS sesi (
  id VARCHAR(128) PRIMARY KEY,
  data BLOB NOT NULL,
  diubah INT UNSIGNED NOT NULL
);

-- Data awal anggota dan NIM kelompok.
INSERT IGNORE INTO anggota (nama, nim, peran, username) VALUES
('Devrizal',                '102022400143', 'Aplikasi web',               'devrizal'),
('Dinda Juniar',            '102022400023', 'Akun AWS dan jaringan',      'dinda'),
('Didit Aditya Rahman',     '102022400066', 'Server web 1 dan 2',          'didit'),
('Muhammad Syamsul Arifin', '102022400117', 'Load balancer dan pengujian', 'syamsul'),
('Nabil Fikri Khaidar',     '102022430014', 'Server database',             'nabil');

-- Nama game dan harga di bawah ini hanya contoh, boleh diganti.
INSERT IGNORE INTO game VALUES
(1, 'Mobile Legends', 'Diamond', '#7a2e8e'),
(2, 'Valorant',       'Points',  '#b3261e'),
(3, 'Free Fire',      'Diamond', '#0f6674'),
(4, 'Roblox',         'Robux',   '#3b6b1f'),
(5, 'PUBG Mobile',    'UC',      '#8a5200'),
(6, 'eFootball',      'Coins',   '#23419b');

INSERT IGNORE INTO paket (id, game_id, jumlah, harga, stok) VALUES
(11,1,50,10000,NULL),(12,1,150,28000,NULL),(13,1,500,90000,NULL),(14,1,300,30000,10),
(21,2,100,12000,NULL),(22,2,250,29000,NULL),(23,2,700,79000,NULL),
(31,3,60,15000,NULL),(32,3,180,42000,NULL),(33,3,600,135000,NULL),
(41,4,20,5000,NULL),(42,4,60,14000,NULL),(43,4,200,45000,NULL),
(51,5,60,15000,NULL),(52,5,180,43000,NULL),(53,5,600,139000,NULL),
(61,6,100,14000,NULL),(62,6,300,39000,NULL),(63,6,750,92000,NULL);
