<?php
session_start();
include 'koneksi.php';
require_once 'csrf.php';

// Mengambil ID produk dari URL
if (!isset($_GET["id"]) || !is_numeric($_GET["id"])) {
    header("Location: produk.php");
    exit;
}

$id = (int) $_GET["id"];

// Mengambil data produk dari database
$stmt = mysqli_prepare(
    $koneksi,
    "SELECT * FROM produk WHERE id = ? LIMIT 1"
);

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$produk = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

// Jika produk tidak ditemukan
if (!$produk) {
    header("Location: produk.php");
    exit;
}

// Menentukan alamat gambar
$gambar = $produk["gambar"];

if (!empty($gambar)) {
    if (
        strpos($gambar, "uploads/") === 0 ||
        strpos($gambar, "gambar/") === 0 ||
        strpos($gambar, "http://") === 0 ||
        strpos($gambar, "https://") === 0
    ) {
        $alamat_gambar = $gambar;
    } else {
        $alamat_gambar = "gambar/" . $gambar;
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

    <title>
        <?php echo htmlspecialchars($produk["nama_produk"]); ?>
        | LevelUp Gaming Store
    </title>

    <link rel="stylesheet" href="style.css">
    <link rel="icon" type="image/png" href="gambar/favicon.png">

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #10131a;
            color: #ffffff;
            font-family: Arial, sans-serif;
        }

        a {
            text-decoration: none;
        }

        /* HEADER */

        .detail-navbar {
            padding: 20px 7%;
            background: #171d29;
            border-bottom: 1px solid #2b3748;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
        }

        .logo {
            color: #ffffff;
            font-size: 23px;
            font-weight: bold;
        }

        .logo span {
            color: #00d084;
        }

        .navbar-link {
            display: flex;
            gap: 22px;
        }

        .navbar-link a {
            color: #c4cbd6;
            font-size: 14px;
            transition: 0.3s;
        }

        .navbar-link a:hover {
            color: #00d084;
        }

        /* DETAIL CONTAINER */

        .detail-container {
            width: 86%;
            max-width: 1150px;
            margin: 65px auto;
        }

        .breadcrumb {
            color: #8993a5;
            font-size: 13px;
            margin-bottom: 25px;
        }

        .breadcrumb a {
            color: #00d084;
        }

        .detail-content {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 50px;
            align-items: start;
            background: #19212e;
            border: 1px solid #2b3748;
            border-radius: 15px;
            padding: 35px;
        }

        /* GAMBAR PRODUK */

        .detail-gambar {
            width: 100%;
            height: 430px;
            background: #171d29;
            border: 1px solid #2b3748;
            border-radius: 12px;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .detail-gambar img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            padding: 15px;
        }

        .gambar-kosong {
            color: #8993a5;
        }

        /* INFORMASI PRODUK */

        .detail-info {
            padding: 10px 0;
        }

        .kategori {
            display: inline-block;
            padding: 7px 13px;
            background: #203b35;
            color: #00d084;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }

        .detail-info h1 {
            color: #ffffff;
            font-size: 32px;
            line-height: 1.4;
            margin: 20px 0 15px;
        }

        .harga {
            color: #00d084;
            font-size: 28px;
            font-weight: bold;
            margin: 15px 0;
        }

        .garis {
            border: 0;
            border-top: 1px solid #344052;
            margin: 25px 0;
        }

        .label-info {
            color: #8993a5;
            font-size: 13px;
            margin-bottom: 8px;
        }

        .deskripsi {
            color: #c4cbd6;
            font-size: 14px;
            line-height: 1.9;
        }

        .stok {
            margin: 20px 0;
            color: #00d084;
            font-size: 14px;
            font-weight: bold;
        }

        /* TOMBOL */

        .form-tambah-keranjang {
            margin: 0;
        }

        .form-tambah-keranjang button {
            font-family: inherit;
            cursor: pointer;
            border: 0;
        }

        .btn-tambah {
            display: block;
            width: 100%;
            text-align: center;
            padding: 15px;
            background: #00d084;
            color: #10131a;
            border-radius: 8px;
            font-size: 15px;
            font-weight: bold;
            transition: 0.3s;
        }

        .btn-tambah:hover {
            background: #00b875;
            transform: translateY(-2px);
        }

        .btn-habis {
            display: block;
            width: 100%;
            text-align: center;
            padding: 15px;
            background: #303847;
            color: #aab4c3;
            border-radius: 8px;
            font-weight: bold;
        }

        .btn-kembali {
            display: inline-block;
            margin-top: 25px;
            padding: 12px 20px;
            color: #00d084;
            border: 1px solid #00d084;
            border-radius: 7px;
            transition: 0.3s;
        }

        .btn-kembali:hover {
            background: #00d084;
            color: #10131a;
        }

        .btn-lihat-keranjang {
            display: block;
            width: 100%;
            text-align: center;
            padding: 14px;
            margin-top: 12px;
            background: transparent;
            border: 1px solid #00d084;
            color: #00d084;
            border-radius: 8px;
            font-weight: bold;
            transition: 0.3s;
        }

        .btn-lihat-keranjang:hover {
            background: #203b35;
        }

        /* FOOTER */

        .detail-footer {
            margin-top: 70px;
            padding: 30px 7%;
            text-align: center;
            background: #0b0f16;
            border-top: 1px solid #2a3240;
        }

        .detail-footer p {
            color: #aab4c3;
            font-size: 13px;
        }

        .detail-footer span {
            color: #00d084;
        }

        /* RESPONSIVE */

        @media (max-width: 800px) {
            .detail-content {
                grid-template-columns: 1fr;
                gap: 25px;
                padding: 22px;
            }

            .detail-gambar {
                height: 350px;
            }

            .detail-info h1 {
                font-size: 27px;
            }

            .detail-container {
                width: 90%;
                margin: 35px auto;
            }

            .detail-navbar {
                flex-direction: column;
            }

            .navbar-link {
                flex-wrap: wrap;
                justify-content: center;
            }
        }

        @media (max-width: 500px) {
            .detail-gambar {
                height: 270px;
            }

            .detail-content {
                padding: 17px;
            }

            .detail-info h1 {
                font-size: 23px;
            }

            .harga {
                font-size: 24px;
            }

            .navbar-link {
                gap: 14px;
            }

            .navbar-link a {
                font-size: 12px;
            }
        }
    </style>
</head>

<body>

<!-- HEADER -->

<header class="detail-navbar">

    <a href="index.php" class="logo">
        🎮 LEVEL<span>UP</span>
    </a>

    <nav class="navbar-link">
        <a href="index.php">Beranda</a>
        <a href="produk.php">Produk</a>
        <a href="keranjang.php">Keranjang</a>
        <a href="login/login.php">Login</a>
    </nav>

</header>

<!-- DETAIL PRODUK -->

<div class="detail-container">

    <div class="breadcrumb">
        <a href="index.php">Beranda</a>
        /
        <a href="produk.php">Produk</a>
        /
        <?php echo htmlspecialchars($produk["nama_produk"]); ?>
    </div>

    <div class="detail-content">

        <!-- GAMBAR -->

        <div class="detail-gambar">

            <?php if ($alamat_gambar != "") { ?>

                <img
                    src="<?php echo htmlspecialchars($alamat_gambar); ?>"
                    alt="<?php echo htmlspecialchars($produk["nama_produk"]); ?>"
                >

            <?php } else { ?>

                <div class="gambar-kosong">
                    Gambar tidak tersedia
                </div>

            <?php } ?>

        </div>

        <!-- INFORMASI -->

        <div class="detail-info">

            <span class="kategori">
                <?php echo htmlspecialchars($produk["kategori"]); ?>
            </span>

            <h1>
                <?php echo htmlspecialchars($produk["nama_produk"]); ?>
            </h1>

            <div class="harga">
                Rp <?php echo number_format($produk["harga"], 0, ",", "."); ?>
            </div>

            <hr class="garis">

            <p class="label-info">Deskripsi Produk</p>

            <p class="deskripsi">
                <?php echo nl2br(htmlspecialchars($produk["deskripsi"])); ?>
            </p>

            <div class="stok">
                Stok tersedia: <?php echo (int) $produk["stok"]; ?>
            </div>

            <?php if ($produk["stok"] > 0) { ?>

                <form action="tambah-keranjang.php" method="POST" class="form-tambah-keranjang">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="id" value="<?php echo (int) $produk["id"]; ?>">
                    <button type="submit" class="btn-tambah">🛒 Tambah ke Keranjang</button>
                </form>

            <?php } else { ?>

                <div class="btn-habis">
                    Stok Produk Habis
                </div>

            <?php } ?>

            <a href="keranjang.php" class="btn-lihat-keranjang">
                Lihat Keranjang
            </a>

            <a href="produk.php" class="btn-kembali">
                ← Kembali ke Produk
            </a>

        </div>

    </div>

</div>

<!-- FOOTER -->

<footer class="detail-footer">

    <p>
        © 2026 <span>LevelUp Gaming Store</span>.
        All rights reserved.
    </p>

    <p>Play More. Level Higher.</p>

</footer>

</body>
</html>
