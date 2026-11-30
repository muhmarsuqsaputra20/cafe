<?php
// Memberi tahu aplikasi siapa kasir yang sedang login
session_start();
header("Content-Type: application/json");
header("Cache-Control: no-store");
echo json_encode(isset($_SESSION["kasir"]) ? [
    "nama" => ($_SESSION["nama_lengkap"] ?? "") ?: $_SESSION["kasir"],
    "id" => $_SESSION["id_pegawai"] ?? "",
] : null);