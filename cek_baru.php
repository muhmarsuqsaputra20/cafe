<<<<<<< HEAD
<?php
// Endpoint ringan: hanya kembalikan JSON berisi max ID dan jumlah pesanan baru
require "cek_login.php";
require "koneksi.php";

header("Content-Type: application/json");

$r = mysqli_fetch_row(mysqli_query($koneksi,
    "SELECT COALESCE(MAX(id), 0),
            COALESCE(SUM(status = 'baru'), 0)
     FROM pesanan"));

echo json_encode([
    "max_id" => (int) $r[0],   // ID tertinggi dari SEMUA pesanan
    "baru"   => (int) $r[1],   // Jumlah pesanan berstatus 'baru' saat ini
]);
=======
<?php
// Endpoint ringan: hanya kembalikan JSON berisi max ID dan jumlah pesanan baru
require "cek_login.php";
require "koneksi.php";

header("Content-Type: application/json");

$r = mysqli_fetch_row(mysqli_query($koneksi,
    "SELECT COALESCE(MAX(id), 0),
            COALESCE(SUM(status = 'baru'), 0)
     FROM pesanan"));

echo json_encode([
    "max_id" => (int) $r[0],   // ID tertinggi dari SEMUA pesanan
    "baru"   => (int) $r[1],   // Jumlah pesanan berstatus 'baru' saat ini
]);
>>>>>>> 20d6956f6027e0854a7531c6ac73c928ec789dc7
