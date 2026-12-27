# Tubes Top Up

Simulasi web top up game untuk Tugas Besar Komputasi Awan (BBK3CAB3).

- `web/`: halaman web, disalin ke `/var/www/html`
- `inc/`: kode yang dipakai semua halaman, disalin ke `/var/www/inc`
- `alat/buat_akun.php`: membuat password login anggota
- `sql/schema.sql`: tabel database, data anggota, game, dan paket. Isi NIM di sini sebelum dijalankan.

Konfigurasi tiap server web ada di `/etc/webapp.ini` dan tidak ikut ke GitHub, karena berisi password database:

```
server_id=1
db_host=IP_PRIVATE_DB
db_name=topup
db_user=webapp
db_pass=PASSWORD_DB
```

Isi `server_id` dengan 1 di web-1 dan 2 di web-2.
