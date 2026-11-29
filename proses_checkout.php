<?php
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
require "koneksi.php";
require "fungsi.php";
require "pengaturan.php";

header('Content-Type: application/json');

function gagal($pesan) {
    echo json_encode(['status' => 'error', 'message' => $pesan]);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
if (!is_array($data) || empty($data['keranjang']) || !is_array($data['keranjang'])) {
    gagal('Data tidak valid atau keranjang kosong.');
}

$meja = max(0, (int) ($data['meja'] ?? 0));

$tipe_order = $data['tipe_order'] ?? 'Dine In';
if (!in_array($tipe_order, ['Dine In', 'Take Away', 'Delivery'], true)) {
    gagal('Tipe pesanan tidak valid.');
}
// Meja hanya wajib untuk makan di tempat
if ($tipe_order === 'Dine In' && $meja < 1) gagal('Nomor meja tidak valid.');
if ($tipe_order === 'Delivery') $meja = 0;

$pembayaran = ($data['pembayaran'] ?? '') === 'QRIS' ? 'QRIS' : 'Tunai';

$catatan = mb_substr(trim((string) ($data['catatan'] ?? '')), 0, 200);

// Nama wajib untuk semua pesanan (dicetak di stiker)
$nama = mb_substr(trim((string) ($data['nama'] ?? '')), 0, 50);
if ($nama === '') gagal('Isi nama pemesan.');

// Data pengantaran hanya disimpan untuk pesanan Delivery
$no_hp = $alamat = '';
if ($tipe_order === 'Delivery') {
    $no_hp = preg_replace('/[\s-]/', '', (string) ($data['no_hp'] ?? ''));
    $alamat = mb_substr(trim((string) ($data['alamat'] ?? '')), 0, 255);
    if (!preg_match('/^\+?[0-9]{9,15}$/D', $no_hp)) gagal('Nomor HP tidak valid.');
    if (mb_strlen($alamat) < 10) gagal('Alamat belum lengkap.');
}

try {
    // Harga selalu diambil dari database, bukan dari HP pelanggan
    $cari = mysqli_prepare($koneksi, "SELECT nama, harga, habis FROM menu WHERE id = ?");
    $items = [];
    $subtotal = 0;
    foreach ($data['keranjang'] as $item) {
        $id = (int) ($item['id'] ?? 0);
        $jumlah = (int) ($item['jumlah'] ?? 0);
        if ($jumlah < 1 || $jumlah > 100) gagal('Jumlah pesanan tidak valid.');

        mysqli_stmt_bind_param($cari, "i", $id);
        mysqli_stmt_execute($cari);
        $menu = mysqli_fetch_assoc(mysqli_stmt_get_result($cari));
        if (!$menu) gagal('Menu tidak ditemukan.');
        if (!empty($menu['habis'])) gagal($menu['nama'] . ' sedang habis. Hapus dari keranjang.');

        $harga = (int) $menu['harga'];
        $items[] = [$id, $jumlah, $harga];
        $subtotal += $harga * $jumlah;
    }
    $pajak = (int) round($subtotal * 0.1);
    $ongkir = $tipe_order === 'Delivery' ? ONGKIR : 0;
    $total = $subtotal + $pajak + $ongkir;

    mysqli_begin_transaction($koneksi);

    $stmt = mysqli_prepare($koneksi, "INSERT INTO pesanan (meja, total, pajak, status, dibuat, pembayaran, tipe_order, nama, no_hp, alamat, catatan, ongkir) VALUES (?, ?, ?, 'baru', NOW(), ?, ?, ?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "iiissssssi", $meja, $total, $pajak, $pembayaran, $tipe_order, $nama, $no_hp, $alamat, $catatan, $ongkir);
    mysqli_stmt_execute($stmt);
    $id_pesanan = mysqli_insert_id($koneksi);

    $stmt_detail = mysqli_prepare($koneksi, "INSERT INTO detail_pesanan (pesanan_id, menu_id, jumlah, harga) VALUES (?, ?, ?, ?)");
    foreach ($items as [$id, $jumlah, $harga]) {
        mysqli_stmt_bind_param($stmt_detail, "iiii", $id_pesanan, $id, $jumlah, $harga);
        mysqli_stmt_execute($stmt_detail);
    }

    mysqli_commit($koneksi);
} catch (Throwable $e) {
    @mysqli_rollback($koneksi);
    gagal('Pesanan gagal disimpan. Silakan coba lagi.');
}

// Dicatat agar hanya pemesan ini yang bisa melihat status pesanannya
$_SESSION['pesanan_saya'][] = (int) $id_pesanan;

echo json_encode(['status' => 'success', 'id_pesanan' => $id_pesanan]);