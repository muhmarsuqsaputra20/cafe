<?php
session_start();

if (!isset($_SESSION['kasir'])) {
    header("Location: login.php");
    exit;
}
?>