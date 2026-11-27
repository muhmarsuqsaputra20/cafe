<?php
session_start();
if (!isset($_SESSION["kasir"])) {
    header("Location: login.php");
    exit;
}
if (empty($_SESSION["csrf"])) {
    $_SESSION["csrf"] = bin2hex(random_bytes(32));
}
if ($_SERVER["REQUEST_METHOD"] === "POST"
    && !hash_equals($_SESSION["csrf"], $_POST["csrf"] ?? "")) {
    http_response_code(403);
    exit("Permintaan ditolak.");
}