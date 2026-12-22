<?php
session_start();
include 'koneksi.php';
require_once 'csrf.php';

// Pastikan pengguna sudah login
if (
    !isset($_SESSION["login"]) ||
    !isset($_SESSION["id"])
) {
    header("Location: login/login.php");
    exit;
}

// Hanya menerima POST agar perubahan keranjang tidak dipicu oleh tautan GET.
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: produk.php");
    exit;
}

if (!csrf_validate($_POST["csrf_token"] ?? "")) {
    http_response_code(403);
    exit("Permintaan tidak valid. Muat ulang halaman produk lalu coba lagi.");
}

// Ambil ID pengguna dan produk
$user_id = (int) $_SESSION["id"];
$produk_id = isset($_POST["id"]) ? (int) $_POST["id"] : 0;

if ($produk_id <= 0) {
    header("Location: produk.php");
    exit;
}

// Periksa produk dan stok
$query_produk = mysqli_prepare(
    $koneksi,
    "SELECT id, stok FROM produk WHERE id = ?"
);

mysqli_stmt_bind_param($query_produk, "i", $produk_id);
mysqli_stmt_execute($query_produk);

$hasil_produk = mysqli_stmt_get_result($query_produk);
$produk = mysqli_fetch_assoc($hasil_produk);

if (!$produk) {
    header("Location: produk.php");
    exit;
}

if ($produk["stok"] <= 0) {
    header("Location: keranjang.php?status=stok_habis");
    exit;
}

// Periksa apakah produk sudah ada di keranjang
$query_keranjang = mysqli_prepare(
    $koneksi,
    "SELECT id, jumlah FROM keranjang
     WHERE user_id = ? AND produk_id = ?"
);

mysqli_stmt_bind_param(
    $query_keranjang,
    "ii",
    $user_id,
    $produk_id
);

mysqli_stmt_execute($query_keranjang);

$hasil_keranjang = mysqli_stmt_get_result($query_keranjang);
$item = mysqli_fetch_assoc($hasil_keranjang);

// Periksa batas stok
if ($item) {

    if ($item["jumlah"] >= $produk["stok"]) {
        header("Location: keranjang.php?status=stok_maksimal");
        exit;
    }

    // Tambahkan jumlah produk
    $jumlah_baru = $item["jumlah"] + 1;

    $update = mysqli_prepare(
        $koneksi,
        "UPDATE keranjang SET jumlah = ? WHERE id = ?"
    );

    mysqli_stmt_bind_param(
        $update,
        "ii",
        $jumlah_baru,
        $item["id"]
    );

    mysqli_stmt_execute($update);

} else {

    // Masukkan produk baru ke keranjang
    $insert = mysqli_prepare(
        $koneksi,
        "INSERT INTO keranjang (user_id, produk_id, jumlah)
         VALUES (?, ?, 1)"
    );

    mysqli_stmt_bind_param(
        $insert,
        "ii",
        $user_id,
        $produk_id
    );

    mysqli_stmt_execute($insert);
}

// Kembali ke halaman keranjang
header("Location: keranjang.php?status=berhasil");
exit;
?>
