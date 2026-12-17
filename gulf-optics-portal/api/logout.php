<?php
session_name('GULFOPTICS_SESSION_V3');
session_start();
$_SESSION = [];
session_destroy();
header('Location: ../login.php');
exit;
