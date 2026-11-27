<?php
session_start();
require "koneksi.php";
require "fungsi.php";

$meja = (int) ($_POST["meja"] ?? 0);
$jumlah = $_POST["jumlah"] ?? [];

if ($_SERVER["REQUEST_METHOD"] !== "POST" || $meja < 1 || $meja > 10 || !is_array($jumlah)) {
    exit("Pesanan tidak valid.");
}

$nama = mb_substr(trim((string) ($_POST["nama"] ?? "")), 0, 50);
$catatan = mb_substr(trim((string) ($_POST["catatan"] ?? "")), 0, 200);
$pembayaran = ($_POST["pembayaran"] ?? "") === "QRIS" ? "QRIS" : "Tunai";

// Kumpulkan item yang dipesan, harga selalu diambil dari database
$items = [];
$subtotal = 0;
$cari = mysqli_prepare($koneksi, "SELECT harga FROM menu WHERE id = ? AND aktif = 1");

foreach ($jumlah as $menu_id => $qty) {
    $menu_id = (int) $menu_id;
    $qty = (int) $qty;
    if ($qty < 1 || $qty > 20) continue;

    mysqli_stmt_bind_param($cari, "i", $menu_id);
    mysqli_stmt_execute($cari);
    $menu = mysqli_fetch_assoc(mysqli_stmt_get_result($cari));
    if (!$menu) continue;

    $items[] = ["id" => $menu_id, "qty" => $qty, "harga" => (int) $menu["harga"]];
    $subtotal += $qty * $menu["harga"];
}

if (!$items) {
    exit("Belum ada menu yang dipilih.");
}

$pajak = (int) round($subtotal * PAJAK_PERSEN / 100);
$total = $subtotal + $pajak;

// Simpan pesanan dan rinciannya sekaligus
mysqli_begin_transaction($koneksi);
try {
    $p = mysqli_prepare($koneksi,
        "INSERT INTO pesanan (meja, total, pajak, nama, catatan, pembayaran) VALUES (?, ?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($p, "iiisss", $meja, $total, $pajak, $nama, $catatan, $pembayaran);
    mysqli_stmt_execute($p);
    $pesanan_id = mysqli_insert_id($koneksi);

    $d = mysqli_prepare($koneksi, "INSERT INTO detail_pesanan (pesanan_id, menu_id, jumlah, harga) VALUES (?, ?, ?, ?)");
    foreach ($items as $i) {
        mysqli_stmt_bind_param($d, "iiii", $pesanan_id, $i["id"], $i["qty"], $i["harga"]);
        mysqli_stmt_execute($d);
    }
    mysqli_commit($koneksi);
} catch (Exception $e) {
    mysqli_rollback($koneksi);
    exit("Pesanan gagal disimpan. Silakan coba lagi.");
}

$_SESSION["pesanan"] = ["id" => $pesanan_id, "meja" => $meja];
header("Location: sukses.php?baru=1");
exit;
