<?php
session_start();
setcookie('logged_in', '', time() - 3600, '/');
setcookie('username', '', time() - 3600, '/');
setcookie('attempts', '', time() - 3600, '/');
$_SESSION = [];
if (session_id()) session_destroy();
header('Location: login.php');
exit;