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

if ($_SERVER["REQUEST_METHOD"] === "POST" && !csrf_validate($_POST["csrf_token"] ?? "")) {
    http_response_code(403);
    exit("Permintaan tidak valid. Muat ulang halaman lalu coba lagi.");
}

// Periksa ID produk
if (!isset($_GET["id"]) || !is_numeric($_GET["id"])) {
    header("Location: produk.php");
    exit;
}

$id = (int) $_GET["id"];

// Ambil data produk
$query = mysqli_prepare(
    $koneksi,
    "SELECT * FROM produk WHERE id = ?"
);

mysqli_stmt_bind_param($query, "i", $id);
mysqli_stmt_execute($query);

$hasil = mysqli_stmt_get_result($query);
$produk = mysqli_fetch_assoc($hasil);

mysqli_stmt_close($query);

// Jika produk tidak ditemukan
if (!$produk) {
    header("Location: produk.php");
    exit;
}

$pesan = "";

// Proses penghapusan
if (isset($_POST["hapus"])) {

    $hapus = mysqli_prepare(
        $koneksi,
        "DELETE FROM produk WHERE id = ?"
    );

    mysqli_stmt_bind_param($hapus, "i", $id);

    if (mysqli_stmt_execute($hapus)) {

        mysqli_stmt_close($hapus);

        // Hapus file gambar jika berasal dari folder uploads/produk
        $gambar = $produk["gambar"];

        if (strpos($gambar, "uploads/produk/") === 0) {
            hapus_file($gambar);
        }

        header("Location: produk.php?status=hapus");
        exit;

    } else {

        mysqli_stmt_close($hapus);
        $pesan = "Produk gagal dihapus.";
    }
}

// Siapkan alamat gambar
$gambar = $produk["gambar"];

if (!empty($gambar)) {
    if (strpos($gambar, "uploads/") === 0) {
        $alamat_gambar = "../" . $gambar;
    } else {
        $alamat_gambar = "../gambar/" . $gambar;
    }
} else {
    $alamat_gambar = "";
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Hapus Produk - LevelUp Gaming Store</title>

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

        /* SIDEBAR */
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
            transition: 0.2s;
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

        /* KONTEN UTAMA */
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

        /* KONFIRMASI HAPUS */
        .delete-section {
            background: #19212e;
            border: 1px solid #2b3748;
            border-radius: 10px;
            overflow: hidden;
            max-width: 850px;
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

        .delete-content {
            padding: 25px;
        }

        .warning {
            background: #38252b;
            border: 1px solid #693840;
            border-radius: 8px;
            padding: 16px;
            margin-bottom: 22px;
        }

        .warning h4 {
            color: #ff7777;
            font-size: 15px;
            margin-bottom: 7px;
        }

        .warning p {
            color: #d6aeb2;
            font-size: 13px;
            line-height: 1.6;
        }

        .product-info {
            display: flex;
            align-items: center;
            gap: 22px;
            background: #202a39;
            border: 1px solid #303b4c;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 25px;
        }

        .gambar-produk {
            width: 150px;
            height: 130px;
            object-fit: cover;
            border-radius: 6px;
            flex-shrink: 0;
        }

        .gambar-kosong {
            width: 150px;
            height: 130px;
            background: #303b4c;
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #929cac;
            font-size: 12px;
            flex-shrink: 0;
        }

        .product-detail h3 {
            font-size: 18px;
            margin-bottom: 12px;
            color: #fff;
        }

        .product-detail p {
            color: #aab4c3;
            font-size: 13px;
            margin-bottom: 8px;
        }

        .product-detail .harga {
            color: #00d084;
            font-weight: bold;
        }

        .pesan {
            background: #522d32;
            color: #ffb8b8;
            padding: 13px 15px;
            border-radius: 7px;
            margin-bottom: 22px;
            font-size: 14px;
        }

        .form-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .btn {
            display: inline-block;
            padding: 10px 15px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 13px;
            font-weight: bold;
            border: none;
            cursor: pointer;
        }

        .btn-delete {
            background: #d94b4b;
            color: white;
        }

        .btn-delete:hover {
            background: #bd3939;
        }

        .btn-back {
            background: #343d4c;
            color: white;
        }

        .btn-back:hover {
            background: #465164;
        }

        .footer {
            color: #687386;
            text-align: center;
            font-size: 12px;
            padding: 25px 0 5px;
        }

        /* RESPONSIVE */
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

            .delete-content {
                padding: 18px;
            }

            .product-info {
                flex-direction: column;
                align-items: flex-start;
            }

            .gambar-produk,
            .gambar-kosong {
                width: 100%;
                max-width: 220px;
            }
        }
    </style>
</head>

<body>

<div class="layout">

    <!-- SIDEBAR -->
    <aside class="sidebar">

        <div class="brand">LEVELUP.</div>

        <p class="brand-info">Gaming Store Administration</p>

        <div class="menu-title">MENU UTAMA</div>

        <nav class="menu">

            <a href="produk.php" class="active">
                Kelola Produk
            </a>

            <a href="pesanan.php">
                Data Pesanan
            </a>

            <a href="data-user.php">
                Data Pengguna
            </a>

            <a href="laporan.php">
                Laporan Transaksi
            </a>
            <a href="export-database.php">Export Database</a>

        </nav>

        <div class="sidebar-bottom">

            <a href="../index.php">
                Lihat Website
            </a>

            <a href="../logout.php" class="logout">
                Logout
            </a>

        </div>

    </aside>

    <!-- KONTEN UTAMA -->
    <main class="main-content">

        <div class="topbar">

            <h2>Dashboard Admin</h2>

            <p class="admin-name">
                Login sebagai:
                <span>
                    <?php echo htmlspecialchars($_SESSION["nama"]); ?>
                </span>
            </p>

        </div>

        <div class="page-title">

            <h1>Hapus Produk</h1>

            <p>
                Konfirmasi penghapusan produk dari LevelUp Gaming Store.
            </p>

        </div>

        <!-- KONFIRMASI HAPUS -->
        <section class="delete-section">

            <div class="section-header">

                <h3>Konfirmasi Penghapusan</h3>

                <p>
                    Periksa kembali produk sebelum melanjutkan.
                </p>

            </div>

            <div class="delete-content">

                <?php if ($pesan != "") { ?>

                    <div class="pesan">
                        <?php echo htmlspecialchars($pesan); ?>
                    </div>

                <?php } ?>

                <div class="warning">

                    <h4>Perhatian!</h4>

                    <p>
                        Apakah kamu yakin ingin menghapus produk ini?
                        Produk yang sudah dihapus tidak dapat dikembalikan.
                    </p>

                </div>

                <div class="product-info">

                    <?php if ($alamat_gambar != "") { ?>

                        <img
                            src="<?php echo htmlspecialchars($alamat_gambar); ?>"
                            class="gambar-produk"
                            alt="Gambar produk"
                        >

                    <?php } else { ?>

                        <div class="gambar-kosong">
                            Tidak ada gambar
                        </div>

                    <?php } ?>

                    <div class="product-detail">

                        <h3>
                            <?php echo htmlspecialchars($produk["nama_produk"]); ?>
                        </h3>

                        <p>
                            Kategori:
                            <?php echo htmlspecialchars($produk["kategori"]); ?>
                        </p>

                        <p class="harga">
                            Rp <?php echo number_format($produk["harga"], 0, ",", "."); ?>
                        </p>

                    </div>

                </div>

                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">

                    <div class="form-actions">

                        <button type="submit" name="hapus" class="btn btn-delete">
                            Ya, Hapus Produk
                        </button>

                        <a href="produk.php" class="btn btn-back">
                            Batal
                        </a>

                    </div>

                </form>

            </div>

        </section>

        <div class="footer">
            &copy; <?php echo date("Y"); ?> LevelUp Gaming Store. Admin Panel.
        </div>

    </main>

</div>

</body>
</html>
