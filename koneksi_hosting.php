<?php
$host = "sql300.infinityfree.com";
$user = "if0_43554073";
$pass = "Qd4cKVLYJBzrg"; // Password MySQL Anda
$db   = "if0_43554073_cafe";
$koneksi = mysqli_connect($host, $user, $pass, $db);
if (!$koneksi) {
    die("Koneksi gagal: " . mysqli_connect_error());
}
?>