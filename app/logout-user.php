<?php
session_start();

// Logout khusus pengguna biasa
if (
    isset($_SESSION["login"]) &&
    $_SESSION["login"] === true &&
    isset($_SESSION["role"]) &&
    $_SESSION["role"] == "user"
) {
    session_unset();
    session_destroy();
}

// Kembali ke halaman utama
header("Location: index.php");
exit;
?>
