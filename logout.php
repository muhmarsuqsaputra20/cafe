<<<<<<< HEAD
<?php
session_start();
unset($_SESSION["kasir"], $_SESSION["csrf"]);
header("Location: login.php");
=======
<?php
session_start();
unset($_SESSION["kasir"], $_SESSION["csrf"]);
header("Location: login.php");
>>>>>>> 20d6956f6027e0854a7531c6ac73c928ec789dc7
exit;