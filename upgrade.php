<?php
// Jalankan sekali dari komputer ini: http://localhost/cafe/upgrade.php
if (!in_array($_SERVER["REMOTE_ADDR"] ?? "", ["127.0.0.1", "::1"], true)) {
    http_response_code(403);
    exit("Hanya bisa dibuka dari komputer kasir (localhost).");
}
require "koneksi.php";

$perintah = [
    "ALTER TABLE menu ADD COLUMN IF NOT EXISTS deskripsi VARCHAR(200) NOT NULL DEFAULT ''",
    "ALTER TABLE pesanan ADD COLUMN IF NOT EXISTS nama VARCHAR(50) NOT NULL DEFAULT ''",
    "ALTER TABLE pesanan ADD COLUMN IF NOT EXISTS catatan VARCHAR(200) NOT NULL DEFAULT ''",
    "ALTER TABLE pesanan ADD COLUMN IF NOT EXISTS pembayaran VARCHAR(20) NOT NULL DEFAULT 'Tunai'",
    "ALTER TABLE pesanan ADD COLUMN IF NOT EXISTS pajak INT NOT NULL DEFAULT 0",
];
foreach ($perintah as $sql) {
    mysqli_query($koneksi, $sql);
}

// Isi deskripsi hanya untuk menu yang masih kosong
$contoh = [
    "Es Kopi Susu" => "Espresso dengan susu segar dan gula aren, disajikan dingin.",
    "Es Teh Manis" => "Teh seduh pilihan dengan es batu, segar dan manis.",
    "Nasi Goreng" => "Nasi goreng bumbu khas dengan telur mata sapi dan acar.",
    "Kentang Goreng" => "Kentang goreng renyah, disajikan dengan saus sambal.",
];
$p = mysqli_prepare($koneksi, "UPDATE menu SET deskripsi = ? WHERE nama = ? AND deskripsi = ''");
foreach ($contoh as $nama => $teks) {
    mysqli_stmt_bind_param($p, "ss", $teks, $nama);
    mysqli_stmt_execute($p);
}

// Salin gambar contoh hanya jika belum ada gambar
if (!is_dir(__DIR__ . "/img")) mkdir(__DIR__ . "/img");
foreach (glob(__DIR__ . "/img_contoh/*.jpg") ?: [] as $asal) {
    $tujuan = __DIR__ . "/img/" . basename($asal);
    if (!file_exists($tujuan)) copy($asal, $tujuan);
}
?>
<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><title>Upgrade Selesai</title></head>
<body style="font-family: sans-serif; text-align: center; padding: 40px">
  <h1>Upgrade berhasil ✅</h1>
  <p><a href="menu.php?meja=1">Buka menu meja 1</a></p>
</body>
</html>
