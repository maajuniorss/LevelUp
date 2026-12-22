<?php

session_start();

// Menghapus seluruh data session
$_SESSION = array();

// Menghapus session
session_destroy();

// Kembali ke halaman login
header("Location: login/login.php");
exit;

?>