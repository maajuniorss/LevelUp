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

$user_id = (int) $_SESSION["id"];

// Hanya menerima permintaan POST
if ($_SERVER["REQUEST_METHOD"] != "POST") {
    header("Location: keranjang.php");
    exit;
}

if (!csrf_validate($_POST["csrf_token"] ?? "")) {
    http_response_code(403);
    exit("Permintaan tidak valid. Muat ulang halaman keranjang lalu coba lagi.");
}

$keranjang_id = isset($_POST["id"]) ? (int) $_POST["id"] : 0;
$aksi = isset($_POST["aksi"]) ? $_POST["aksi"] : "";

// Ambil data keranjang milik pengguna
$query = mysqli_prepare(
    $koneksi,
    "SELECT
        keranjang.id,
        keranjang.jumlah,
        produk.stok
     FROM keranjang
     JOIN produk ON keranjang.produk_id = produk.id
     WHERE keranjang.id = ? AND keranjang.user_id = ?"
);

mysqli_stmt_bind_param($query, "ii", $keranjang_id, $user_id);
mysqli_stmt_execute($query);

$hasil = mysqli_stmt_get_result($query);
$item = mysqli_fetch_assoc($hasil);

if (!$item) {
    header("Location: keranjang.php");
    exit;
}

// Tambah jumlah produk
if ($aksi == "tambah") {

    if ($item["jumlah"] < $item["stok"]) {

        $jumlah = $item["jumlah"] + 1;

        $update = mysqli_prepare(
            $koneksi,
            "UPDATE keranjang
             SET jumlah = ?
             WHERE id = ? AND user_id = ?"
        );

        mysqli_stmt_bind_param(
            $update,
            "iii",
            $jumlah,
            $keranjang_id,
            $user_id
        );

        mysqli_stmt_execute($update);
    }

// Kurangi jumlah produk
} elseif ($aksi == "kurang") {

    if ($item["jumlah"] > 1) {

        $jumlah = $item["jumlah"] - 1;

        $update = mysqli_prepare(
            $koneksi,
            "UPDATE keranjang
             SET jumlah = ?
             WHERE id = ? AND user_id = ?"
        );

        mysqli_stmt_bind_param(
            $update,
            "iii",
            $jumlah,
            $keranjang_id,
            $user_id
        );

        mysqli_stmt_execute($update);
    }

// Hapus produk
} elseif ($aksi == "hapus") {

    $hapus = mysqli_prepare(
        $koneksi,
        "DELETE FROM keranjang
         WHERE id = ? AND user_id = ?"
    );

    mysqli_stmt_bind_param(
        $hapus,
        "ii",
        $keranjang_id,
        $user_id
    );

    mysqli_stmt_execute($hapus);
}

header("Location: keranjang.php");
exit;
?>
