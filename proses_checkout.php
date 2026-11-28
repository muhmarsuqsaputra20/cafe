<<<<<<< HEAD
<?php
require "koneksi.php";
require "fungsi.php";

header('Content-Type: application/json');
$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (!$data || !isset($data['meja']) || !isset($data['keranjang']) || empty($data['keranjang'])) {
    echo json_encode(['status' => 'error', 'message' => 'Data tidak valid atau keranjang kosong.']);
    exit;
}

$meja = (int) $data['meja'];
$keranjang = $data['keranjang'];

$subtotal = 0;
foreach ($keranjang as $item) {
    $subtotal += $item['harga'] * $item['jumlah'];
}
$pajak = $subtotal * 0.1;
$total = $subtotal + $pajak;

$stmt = mysqli_prepare($koneksi, "INSERT INTO pesanan (meja, total, pajak, status, dibuat, pembayaran) VALUES (?, ?, ?, 'baru', NOW(), 'Tunai')");
mysqli_stmt_bind_param($stmt, "idd", $meja, $total, $pajak);
mysqli_stmt_execute($stmt);
$id_pesanan = mysqli_insert_id($koneksi);

$stmt_detail = mysqli_prepare($koneksi, "INSERT INTO detail_pesanan (pesanan_id, menu_id, jumlah, harga) VALUES (?, ?, ?, ?)");
foreach ($keranjang as $item) {
    mysqli_stmt_bind_param($stmt_detail, "iiid", $id_pesanan, $item['id'], $item['jumlah'], $item['harga']);
    mysqli_stmt_execute($stmt_detail);
}

echo json_encode(['status' => 'success', 'id_pesanan' => $id_pesanan]);
=======
<?php
require "koneksi.php";
require "fungsi.php";

header('Content-Type: application/json');
$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (!$data || !isset($data['meja']) || !isset($data['keranjang']) || empty($data['keranjang'])) {
    echo json_encode(['status' => 'error', 'message' => 'Data tidak valid atau keranjang kosong.']);
    exit;
}

$meja = (int) $data['meja'];
$keranjang = $data['keranjang'];

$subtotal = 0;
foreach ($keranjang as $item) {
    $subtotal += $item['harga'] * $item['jumlah'];
}
$pajak = $subtotal * 0.1;
$total = $subtotal + $pajak;

$stmt = mysqli_prepare($koneksi, "INSERT INTO pesanan (meja, total, pajak, status, dibuat, pembayaran) VALUES (?, ?, ?, 'baru', NOW(), 'Tunai')");
mysqli_stmt_bind_param($stmt, "idd", $meja, $total, $pajak);
mysqli_stmt_execute($stmt);
$id_pesanan = mysqli_insert_id($koneksi);

$stmt_detail = mysqli_prepare($koneksi, "INSERT INTO detail_pesanan (pesanan_id, menu_id, jumlah, harga) VALUES (?, ?, ?, ?)");
foreach ($keranjang as $item) {
    mysqli_stmt_bind_param($stmt_detail, "iiid", $id_pesanan, $item['id'], $item['jumlah'], $item['harga']);
    mysqli_stmt_execute($stmt_detail);
}

echo json_encode(['status' => 'success', 'id_pesanan' => $id_pesanan]);
>>>>>>> 85002a2d2793d06c79727209ed5d5756f46379c4
?>