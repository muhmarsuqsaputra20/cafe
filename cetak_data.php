<?php
// Data pesanan untuk struk dan stiker. Hanya kasir yang sudah login.
require "cek_login.php";
require_once "koneksi.php";
require_once "fungsi.php";

// Ganti sesuai cafe Anda
$nama_cafe = "POS CAFE";
$alamat_cafe = "";   // contoh: "Jl. Contoh No. 1, Makassar"

$id = (int) ($_GET["id"] ?? 0);
$cari = mysqli_prepare($koneksi, "SELECT * FROM pesanan WHERE id = ?");
mysqli_stmt_bind_param($cari, "i", $id);
mysqli_stmt_execute($cari);
$p = mysqli_fetch_assoc(mysqli_stmt_get_result($cari));
if (!$p) {
    http_response_code(404);
    exit("Pesanan tidak ditemukan.");
}

$ambil = mysqli_prepare($koneksi, "SELECT m.nama, m.kategori, d.jumlah, d.harga FROM detail_pesanan d JOIN menu m ON m.id = d.menu_id WHERE d.pesanan_id = ?");
mysqli_stmt_bind_param($ambil, "i", $id);
mysqli_stmt_execute($ambil);
$detail = mysqli_fetch_all(mysqli_stmt_get_result($ambil), MYSQLI_ASSOC);

$tipe = $p["tipe_order"] ?? "Dine In";
$meja = (int) $p["meja"];
$tempat = $meja > 0 ? "Meja $meja" . ($tipe !== "Dine In" ? " - $tipe" : "") : ($tipe === "Take Away" ? "Dibungkus" : $tipe);
$waktu = date("d/m/Y H:i", strtotime($p["dibuat"]));