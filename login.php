<<<<<<< HEAD
<?php
session_start();
require "koneksi.php";
$pesan = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $p = mysqli_prepare($koneksi, "SELECT * FROM pengguna WHERE username = ?");
    mysqli_stmt_bind_param($p, "s", $_POST["username"]);
    mysqli_stmt_execute($p);
    $user = mysqli_fetch_assoc(mysqli_stmt_get_result($p));

    if ($user && password_verify($_POST["password"], $user["password"])) {
        session_regenerate_id(true);
        $_SESSION["kasir"] = $user["username"];
        header("Location: kasir.php");
        exit;
    }
    $pesan = "Username atau password salah";
}
?>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="style.css">
<h1>Login Kasir</h1>
<p><?= $pesan ?></p>
<form method="post" class="form">
  <input type="text" name="username" placeholder="Username" required>
  <input type="password" name="password" placeholder="Password" required>
  <button type="submit">Masuk</button>
=======
<?php
session_start();
require "koneksi.php";
$pesan = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $p = mysqli_prepare($koneksi, "SELECT * FROM pengguna WHERE username = ?");
    mysqli_stmt_bind_param($p, "s", $_POST["username"]);
    mysqli_stmt_execute($p);
    $user = mysqli_fetch_assoc(mysqli_stmt_get_result($p));

    if ($user && password_verify($_POST["password"], $user["password"])) {
        session_regenerate_id(true);
        $_SESSION["kasir"] = $user["username"];
        header("Location: kasir.php");
        exit;
    }
    $pesan = "Username atau password salah";
}
?>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="style.css">
<h1>Login Kasir</h1>
<p><?= $pesan ?></p>
<form method="post" class="form">
  <input type="text" name="username" placeholder="Username" required>
  <input type="password" name="password" placeholder="Password" required>
  <button type="submit">Masuk</button>
>>>>>>> 20d6956f6027e0854a7531c6ac73c928ec789dc7
</form>