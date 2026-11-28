<<<<<<< HEAD
# Pemesanan Cafe dengan Kode QR

Pelanggan memindai QR di meja, memilih menu, lalu pesanan masuk ke halaman kasir.

## Fitur
- Menu pelanggan untuk 10 meja dengan total harga otomatis
- Halaman kasir: pesanan baru, diproses, selesai
- Kelola menu dan ketersediaan
- Kode QR per meja yang bisa dicetak
- Login kasir dan token CSRF
- Laporan penjualan harian

## Teknologi
PHP, MySQL (MariaDB), HTML, CSS, JavaScript, QRCode.js, XAMPP

## Cara Menjalankan
1. Salin folder ke `C:\xampp\htdocs\cafe`, jalankan Apache dan MySQL.
2. Jalankan isi `database.sql` di tab SQL phpMyAdmin.
3. Buat hash password:
   `C:\xampp\php\php.exe -r "echo password_hash('GantiPasswordIni', PASSWORD_DEFAULT);"`
4. Jalankan di database `cafe`:
   `INSERT INTO pengguna (username, password) VALUES ('kasir', 'TEMPEL_HASH');`
5. Buka `http://ALAMAT-IP/cafe/login.php`, lalu buka menu QR Meja.

## Pembuat
=======
# Pemesanan Cafe dengan Kode QR

Pelanggan memindai QR di meja, memilih menu, lalu pesanan masuk ke halaman kasir.

## Fitur
- Menu pelanggan untuk 10 meja dengan total harga otomatis
- Halaman kasir: pesanan baru, diproses, selesai
- Kelola menu dan ketersediaan
- Kode QR per meja yang bisa dicetak
- Login kasir dan token CSRF
- Laporan penjualan harian

## Teknologi
PHP, MySQL (MariaDB), HTML, CSS, JavaScript, QRCode.js, XAMPP

## Cara Menjalankan
1. Salin folder ke `C:\xampp\htdocs\cafe`, jalankan Apache dan MySQL.
2. Jalankan isi `database.sql` di tab SQL phpMyAdmin.
3. Buat hash password:
   `C:\xampp\php\php.exe -r "echo password_hash('GantiPasswordIni', PASSWORD_DEFAULT);"`
4. Jalankan di database `cafe`:
   `INSERT INTO pengguna (username, password) VALUES ('kasir', 'TEMPEL_HASH');`
5. Buka `http://ALAMAT-IP/cafe/login.php`, lalu buka menu QR Meja.

## Pembuat
>>>>>>> 20d6956f6027e0854a7531c6ac73c928ec789dc7
Muh. Marsuq Saputra