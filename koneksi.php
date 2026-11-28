<<<<<<< HEAD
<?php
$host = "localhost";
$user = "root";
$pass = "";
$db   = "cafe";

$koneksi = mysqli_connect($host, $user, $pass, $db);

if (!$koneksi) {
    die("Koneksi gagal: " . mysqli_connect_error());
}
=======
<?php
$host = "localhost";
$user = "root";
$pass = "";
$db   = "cafe";

$koneksi = mysqli_connect($host, $user, $pass, $db);

if (!$koneksi) {
    die("Koneksi gagal: " . mysqli_connect_error());
}
>>>>>>> 20d6956f6027e0854a7531c6ac73c928ec789dc7
?>