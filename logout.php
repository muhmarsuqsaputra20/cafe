<?php
session_start();
unset($_SESSION["kasir"], $_SESSION["csrf"]);
header("Location: login.php");
exit;