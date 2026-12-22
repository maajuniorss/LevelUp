<?php
session_start();
include '../koneksi.php';
require_once '../csrf.php';

// Memastikan hanya admin yang bisa mengakses
if (
    !isset($_SESSION["login"]) ||
    !isset($_SESSION["role"]) ||
    $_SESSION["role"] != "admin"
) {
    header("Location: ../login/login.php");
    exit;
}

// Tabel sessions tidak pernah ikut karena berisi kunci login yang masih aktif.
// Isi file_upload (gambar) tidak ikut karena Vercel membatasi ukuran unduhan.
$tabel_export = [
    "users" => true,
    "produk" => true,
    "keranjang" => true,
    "pesanan" => true,
    "detail_pesanan" => true,
    "riwayat_status_pesanan" => true,
    "file_upload" => false
];

function buat_sql_export(mysqli $koneksi, array $tabel_export): string
{
    $sql = "-- Export database LEVELUP\n"
        . "-- Dibuat: " . date("d-m-Y H:i:s") . " WIB\n"
        . "-- Import ke database kosong. Gambar upload tidak termasuk.\n\n"
        . "SET NAMES utf8mb4;\n"
        . "SET time_zone = '+07:00';\n"
        . "SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';\n\n";

    // Semua tabel dibaca dari satu titik waktu supaya datanya konsisten
    mysqli_begin_transaction($koneksi);

    foreach ($tabel_export as $tabel => $dengan_data) {
        $struktur = mysqli_fetch_row(mysqli_query($koneksi, "SHOW CREATE TABLE `$tabel`"))[1];
        $sql .= "-- Tabel $tabel\n" . $struktur . ";\n\n";

        if (!$dengan_data) {
            continue;
        }

        $hasil = mysqli_query($koneksi, "SELECT * FROM `$tabel`");
        $kolom = array_map(fn($k) => "`" . $k->name . "`", mysqli_fetch_fields($hasil));
        $baris = [];

        while ($data = mysqli_fetch_row($hasil)) {
            $baris[] = "(" . implode(", ", array_map(
                fn($n) => $n === null ? "NULL" : "'" . mysqli_real_escape_string($koneksi, (string) $n) . "'",
                $data
            )) . ")";
        }

        foreach (array_chunk($baris, 100) as $bagian) {
            $sql .= "INSERT INTO `$tabel` (" . implode(", ", $kolom) . ") VALUES\n"
                . implode(",\n", $bagian) . ";\n\n";
        }
    }

    mysqli_commit($koneksi);

    return $sql;
}

$pesan = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!csrf_validate($_POST["csrf_token"] ?? "")) {
        $pesan = "Permintaan tidak valid. Silakan coba lagi.";
    } else {
        $isi = buat_sql_export($koneksi, $tabel_export);
        $nama_file = "levelup-" . date("Y-m-d-His") . ".sql";
        $tipe = "application/sql";
        $batas = 4 * 1024 * 1024;

        if (strlen($isi) > $batas) {
            $isi = gzencode($isi, 9);
            $nama_file .= ".gz";
            $tipe = "application/gzip";
        }

        if (strlen($isi) > $batas) {
            $pesan = "Database terlalu besar untuk diunduh dari sini. Gunakan menu Export di TiDB Cloud.";
        } else {
            header("Content-Type: " . $tipe);
            header('Content-Disposition: attachment; filename="' . $nama_file . '"');
            header("Content-Length: " . strlen($isi));
            header("Cache-Control: private, no-store");
            header("X-Content-Type-Options: nosniff");
            echo $isi;
            exit;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Export Database - LevelUp Admin</title>
    <link rel="icon" type="image/png" href="../gambar/favicon.png">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #10131a;
            color: #fff;
        }

        .layout {
            display: flex;
            min-height: 100vh;
        }

        .sidebar {
            width: 240px;
            background: #171d29;
            padding: 25px 18px;
            border-right: 1px solid #2a3240;
            flex-shrink: 0;
        }

        .brand {
            font-size: 23px;
            font-weight: bold;
            color: #00d084;
            margin-bottom: 8px;
        }

        .brand-info {
            color: #8993a5;
            font-size: 12px;
            margin-bottom: 35px;
        }

        .menu-title {
            color: #687386;
            font-size: 11px;
            font-weight: bold;
            margin: 20px 0 10px;
            letter-spacing: 1px;
        }

        .menu a {
            display: block;
            text-decoration: none;
            color: #b7c0ce;
            padding: 12px 14px;
            margin-bottom: 7px;
            border-radius: 7px;
            font-size: 14px;
        }

        .menu a:hover,
        .menu a.active {
            background: #203b35;
            color: #00d084;
        }

        .sidebar-bottom {
            margin-top: 45px;
            border-top: 1px solid #303846;
            padding-top: 20px;
        }

        .sidebar-bottom a {
            display: block;
            color: #b7c0ce;
            text-decoration: none;
            padding: 11px 14px;
            font-size: 14px;
        }

        .sidebar-bottom a:hover {
            color: #00d084;
        }

        .sidebar-bottom .logout {
            color: #ff7777;
        }

        .main-content {
            flex: 1;
            min-width: 0;
            padding: 30px;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            padding-bottom: 22px;
            border-bottom: 1px solid #2a3240;
            margin-bottom: 30px;
        }

        .topbar h2 {
            font-size: 21px;
        }

        .admin-name {
            color: #aab4c3;
            font-size: 13px;
        }

        .admin-name span {
            color: #00d084;
            font-weight: bold;
        }

        .page-title {
            margin-bottom: 25px;
        }

        .page-title h1 {
            font-size: 27px;
            margin-bottom: 9px;
        }

        .page-title p {
            color: #929cac;
            font-size: 14px;
        }

        .summary-card {
            background: #19212e;
            border: 1px solid #2b3748;
            border-radius: 10px;
            padding: 22px;
            max-width: 320px;
            margin-bottom: 30px;
        }

        .summary-card p {
            color: #aab4c3;
            font-size: 13px;
            margin-bottom: 12px;
        }

        .summary-card h2 {
            font-size: 30px;
            color: #00d084;
        }

        .product-section {
            background: #19212e;
            border: 1px solid #2b3748;
            border-radius: 10px;
            overflow: hidden;
        }

        .section-header {
            padding: 20px;
            border-bottom: 1px solid #303b4c;
        }

        .section-header h3 {
            font-size: 17px;
        }

        .section-header p {
            color: #929cac;
            font-size: 12px;
            margin-top: 6px;
        }

        .filter-form {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            padding: 20px;
            border-bottom: 1px solid #303b4c;
        }

        .filter-form input,
        .filter-form select {
            background: #101722;
            color: #fff;
            border: 1px solid #364255;
            border-radius: 6px;
            padding: 11px 13px;
            font-size: 13px;
            outline: none;
        }

        .filter-form input {
            flex: 1;
            min-width: 200px;
        }

        .filter-form select {
            min-width: 150px;
        }

        .filter-form input:focus,
        .filter-form select:focus {
            border-color: #00d084;
        }

        .filter-form button {
            background: #00d084;
            color: #10131a;
            border: none;
            border-radius: 6px;
            padding: 11px 17px;
            font-weight: bold;
            cursor: pointer;
        }

        .filter-form button:hover {
            background: #00b875;
        }

        .btn-reset {
            display: inline-block;
            background: #303b4c;
            color: #fff;
            text-decoration: none;
            padding: 11px 16px;
            border-radius: 6px;
            font-size: 13px;
        }

        .btn-edit {
            display: inline-block;
            background: #00d084;
            color: #10131a;
            text-decoration: none;
            padding: 8px 13px;
            border-radius: 5px;
            font-size: 12px;
            font-weight: bold;
        }

        .btn-edit:hover {
            background: #00b875;
        }

        .btn-hapus {
            display: inline-block;
            background: #e74c3c;
            color: white;
            text-decoration: none;
            padding: 8px 13px;
            border-radius: 5px;
            font-size: 12px;
            font-weight: bold;
            margin-left: 5px;
        }

        .btn-hapus:hover {
            background: #c0392b;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1050px;
        }

        th, td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #303b4c;
            font-size: 13px;
        }

        th {
            background: #202a39;
            color: #00d084;
            font-size: 12px;
            white-space: nowrap;
        }

        td {
            color: #d4dae3;
        }

        tr:hover td {
            background: #202a39;
        }

        .role {
            display: inline-block;
            padding: 6px 11px;
            border-radius: 5px;
            font-size: 11px;
            font-weight: bold;
        }

        .role-admin {
            background: #eabf43;
            color: #171717;
        }

        .role-user {
            background: #3478f6;
            color: white;
        }

        .kosong {
            text-align: center;
            padding: 35px;
            color: #929cac;
        }

        .alert {
            padding: 13px 16px;
            border-radius: 7px;
            margin-bottom: 20px;
            font-size: 13px;
        }

        .alert-success {
            background: #203b35;
            color: #00d084;
            border: 1px solid #28634f;
        }

        .alert-error {
            background: #382326;
            color: #ff9999;
            border: 1px solid #70383e;
        }

        .footer {
            color: #687386;
            text-align: center;
            font-size: 12px;
            padding: 25px 0 5px;
        }

        @media (max-width: 768px) {
            .layout {
                display: block;
            }

            .sidebar {
                width: 100%;
                padding: 18px;
            }

            .brand-info {
                margin-bottom: 15px;
            }

            .menu {
                display: flex;
                flex-wrap: wrap;
                gap: 5px;
            }

            .menu-title {
                margin-top: 10px;
            }

            .menu a {
                margin-bottom: 0;
            }

            .sidebar-bottom {
                margin-top: 15px;
                padding-top: 10px;
            }

            .main-content {
                padding: 20px 15px;
            }

            .page-title h1 {
                font-size: 23px;
            }

            .filter-form {
                flex-direction: column;
            }

            .filter-form input,
            .filter-form select {
                width: 100%;
            }

            .filter-form button,
            .btn-reset {
                text-align: center;
            }
        }
    
        .export-box {
            max-width: 680px;
            background: #1b2230;
            border: 1px solid #303a4c;
            border-radius: 12px;
            padding: 28px;
            line-height: 1.7;
        }

        .export-box p {
            color: #c4ccd8;
            font-size: 15px;
            margin-bottom: 16px;
        }

        .export-box .error {
            color: #ff8f8f;
        }

        .export-box button {
            border: none;
            border-radius: 7px;
            padding: 13px 20px;
            background: #00d084;
            color: #10131a;
            font-size: 15px;
            font-weight: bold;
            cursor: pointer;
        }

        .export-box button:hover {
            background: #00b874;
        }
    </style>
</head>
<body>

<div class="layout">

    <aside class="sidebar">

        <div class="brand">LEVELUP.</div>
        <p class="brand-info">Gaming Store Administration</p>

        <div class="menu-title">MENU UTAMA</div>

        <nav class="menu">
            <a href="produk.php">Kelola Produk</a>
            <a href="pesanan.php">Data Pesanan</a>
            <a href="data-user.php">Data Pengguna</a>
            <a href="laporan.php">Laporan Transaksi</a>
            <a href="export-database.php" class="active">Export Database</a>
        </nav>

        <div class="sidebar-bottom">
            <a href="../index.php">Lihat Website</a>
            <a href="../logout.php" class="logout">Logout</a>
        </div>

    </aside>

    <main class="main-content">

        <div class="topbar">
            <h2>Dashboard Admin</h2>

            <p class="admin-name">
                Login sebagai:
                <span><?php echo htmlspecialchars($_SESSION["nama"]); ?></span>
            </p>
        </div>

        <div class="page-title">
            <h1>Export Database</h1>
            <p>Unduh salinan database LevelUp dalam satu file SQL.</p>
        </div>

        <div class="export-box">

            <?php if ($pesan !== "") { ?>
                <p class="error"><?php echo htmlspecialchars($pesan); ?></p>
            <?php } ?>

            <p>
                File berisi data pengguna, produk, keranjang, dan pesanan.
                Gambar yang di-upload tidak termasuk.
            </p>

            <p>
                Simpan file ini baik-baik karena berisi data pribadi pelanggan.
            </p>

            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
                <button type="submit">Download Database (.sql)</button>
            </form>

        </div>

    </main>

</div>

</body>
</html>
