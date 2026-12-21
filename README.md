# Sistem Manajemen Aset Pipa

Aplikasi web untuk mengelola aset pipa, laporan kebocoran, dan pekerjaan pemeliharaan. Setiap aset dapat memiliki kode QR; pelanggan dapat memindai QR untuk melaporkan kebocoran, lalu teknisi menindaklanjuti laporan sampai selesai dengan bukti foto sebelum dan sesudah perbaikan.

Proyek ini dibuat dalam konteks magang di PT PDAM Tirtanadi. Versi publik ini hanya berisi kode sumber dan skema database; foto laporan, foto bukti perbaikan, dan data operasional tidak disertakan.

## Fitur

- Login berdasarkan peran: admin, teknisi, dan pelanggan
- Dashboard admin dan dashboard teknisi
- Manajemen aset pipa beserta kode QR tiap aset
- Pemindaian QR untuk melihat aset dan melaporkan kebocoran
- Laporan kebocoran oleh pelanggan, lengkap dengan foto dan catatan
- Persetujuan, penugasan, dan pembaruan status laporan
- Alur pemeliharaan dengan bukti foto sebelum/sesudah perbaikan
- Riwayat pemeliharaan dan notifikasi
- Cetak laporan

## Teknologi

- PHP (PDO)
- MySQL / MariaDB
- HTML, CSS, dan JavaScript
- Composer
- Library QR code (endroid/qr-code, chillerlan/php-qrcode, phpqrcode)

## Cara Menjalankan Secara Lokal

1. Pastikan PHP, Composer, dan MySQL/MariaDB sudah terpasang, misalnya melalui Laragon atau XAMPP.
2. Clone repository ini ke folder web server lokal.
3. Install dependensi:

   ```bash
   composer install
   ```

4. Buat database bernama `lapmag`, lalu import skema dari `database.sql`.
5. Secara bawaan aplikasi memakai host `127.0.0.1`, user `root`, dan password kosong untuk pengembangan lokal. Untuk konfigurasi lain, atur environment variable `DB_HOST`, `DB_NAME`, `DB_USER`, dan `DB_PASS` di web server.
6. Pastikan folder `uploads/` dan `assets/uploads/` dapat ditulis oleh web server.
7. Buka aplikasi melalui web server lokal.

## Catatan Keamanan

Jangan mengunggah foto laporan/bukti perbaikan, dump database operasional, atau kredensial database ke repository. Folder unggahan dan cache QR sudah dikecualikan melalui `.gitignore`.
