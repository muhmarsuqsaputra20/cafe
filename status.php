<?php
require "cek_login.php";
require "koneksi.php";

$id = (int) ($_POST["id"] ?? 0);
$status = $_POST["status"] ?? "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && in_array($status, ["diproses", "selesai"], true)) {
    $p = mysqli_prepare($koneksi, "UPDATE pesanan SET status = ? WHERE id = ?");
    mysqli_stmt_bind_param($p, "si", $status, $id);
    mysqli_stmt_execute($p);
}

header("Location: kasir.php");
exit;