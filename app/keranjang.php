<?php
session_start();
include 'koneksi.php';
require_once 'csrf.php';

// Memastikan pengguna sudah login
if (
    !isset($_SESSION["login"]) ||
    !isset($_SESSION["id"])
) {
    header("Location: login/login.php");
    exit;
}

$user_id = (int) $_SESSION["id"];

// Mengambil produk dalam keranjang pengguna
$query = mysqli_prepare(
    $koneksi,
    "SELECT
        keranjang.id AS keranjang_id,
        keranjang.jumlah,
        produk.id AS produk_id,
        produk.nama_produk,
        produk.harga,
        produk.gambar,
        produk.stok
    FROM keranjang
    JOIN produk ON keranjang.produk_id = produk.id
    WHERE keranjang.user_id = ?
    ORDER BY keranjang.id DESC"
);

mysqli_stmt_bind_param($query, "i", $user_id);
mysqli_stmt_execute($query);

$hasil = mysqli_stmt_get_result($query);

$total = 0;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Keranjang - LevelUp Gaming Store</title>

    <link rel="icon" type="image/png" href="gambar/favicon.png">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #10131a;
            color: #ffffff;
            min-height: 100vh;
        }

        a {
            text-decoration: none;
        }

        /* HEADER */

        .navbar {
            width: 100%;
            padding: 20px 7%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: #171d29;
            border-bottom: 1px solid #2b3748;
        }

        .logo {
            color: #ffffff;
            font-size: 23px;
            font-weight: bold;
        }

        .logo span {
            color: #00d084;
        }

        .navbar-menu {
            display: flex;
            gap: 25px;
        }

        .navbar-menu a {
            color: #c4cbd6;
            font-size: 14px;
            transition: 0.3s;
        }

        .navbar-menu a:hover {
            color: #00d084;
        }

        /* CONTAINER */

        .container {
            width: 90%;
            max-width: 1150px;
            margin: 55px auto;
        }

        .header {
            margin-bottom: 30px;
        }

        .subtitle {
            color: #00d084;
            font-size: 12px;
            font-weight: bold;
            letter-spacing: 3px;
            margin-bottom: 12px;
        }

        .header h1 {
            color: #ffffff;
            font-size: 34px;
            margin-bottom: 12px;
        }

        .header h1 span {
            color: #00d084;
        }

        .header p {
            color: #aab4c3;
            line-height: 1.7;
        }

        /* KERANJANG */

        .keranjang-box {
            background: #19212e;
            border: 1px solid #2b3748;
            border-radius: 12px;
            overflow: hidden;
        }

        .table-wrapper {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 700px;
        }

        th, td {
            padding: 20px;
            text-align: left;
            border-bottom: 1px solid #303b4c;
        }

        th {
            color: #00d084;
            background: #203b35;
            font-size: 13px;
            font-weight: bold;
        }

        td {
            color: #d4dae3;
            font-size: 14px;
        }

        tbody tr:hover {
            background: #202a39;
        }

        tbody tr:last-child td {
            border-bottom: none;
        }

        /* INFORMASI PRODUK */

        .produk-detail {
            display: flex;
            align-items: center;
            gap: 15px;
            min-width: 220px;
        }

        .gambar-produk {
            width: 75px;
            height: 65px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid #354154;
            background: #171d29;
        }

        .nama-produk {
            color: #ffffff;
            font-weight: bold;
            line-height: 1.5;
        }

        .harga {
            color: #00d084;
            font-weight: bold;
            white-space: nowrap;
        }

        /* JUMLAH PRODUK */

        .jumlah-control {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .jumlah-control form {
            margin: 0;
        }

        .btn-jumlah {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 32px;
            height: 32px;
            background: #303847;
            color: #ffffff;
            border: 1px solid #465164;
            border-radius: 6px;
            font-size: 18px;
            font-weight: bold;
            cursor: pointer;
            transition: 0.2s;
        }

        .btn-jumlah:hover {
            background: #00d084;
            color: #10131a;
            border-color: #00d084;
        }

        .angka-jumlah {
            color: #ffffff;
            font-weight: bold;
            min-width: 18px;
            text-align: center;
        }

        /* HAPUS PRODUK */

        .form-hapus {
            margin-top: 8px;
        }

        .btn-hapus {
            padding: 7px 12px;
            background: #44252c;
            color: #ff8585;
            border: 1px solid #71343d;
            border-radius: 5px;
            font-size: 12px;
            cursor: pointer;
            transition: 0.2s;
        }

        .btn-hapus:hover {
            background: #dc2626;
            color: #ffffff;
        }

        /* TOTAL BELANJA */

        .total {
            padding: 25px;
            text-align: right;
            background: #171d29;
            border-top: 1px solid #303b4c;
            font-size: 18px;
            font-weight: bold;
        }

        .total span {
            color: #00d084;
            font-size: 22px;
            margin-left: 8px;
        }

        /* KERANJANG KOSONG */

        .kosong {
            text-align: center;
            padding: 65px 20px;
        }

        .kosong-icon {
            font-size: 48px;
            margin-bottom: 15px;
        }

        .kosong h3 {
            color: #ffffff;
            margin-bottom: 12px;
            font-size: 21px;
        }

        .kosong p {
            color: #aab4c3;
            line-height: 1.7;
        }

        /* TOMBOL AKSI */

        .aksi {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            margin-top: 25px;
            flex-wrap: wrap;
        }

        .aksi-kanan {
            display: flex;
            gap: 12px;
        }

        .btn {
            display: inline-block;
            padding: 12px 20px;
            border-radius: 7px;
            font-weight: bold;
            font-size: 13px;
            text-align: center;
            transition: 0.3s;
        }

        .btn-kembali {
            background: #19212e;
            color: #c4cbd6;
            border: 1px solid #465164;
        }

        .btn-kembali:hover {
            border-color: #00d084;
            color: #00d084;
        }

        .btn-checkout {
            background: #00d084;
            color: #10131a;
            border: 1px solid #00d084;
        }

        .btn-checkout:hover {
            background: #00b875;
            transform: translateY(-2px);
        }

        /* FOOTER */

        .footer {
            margin-top: 80px;
            padding: 30px 7%;
            text-align: center;
            background: #0b0f16;
            border-top: 1px solid #2a3240;
        }

        .footer p {
            color: #aab4c3;
            font-size: 13px;
            line-height: 1.8;
        }

        .footer span {
            color: #00d084;
        }

        /* RESPONSIVE */

        @media (max-width: 650px) {
            .navbar {
                flex-direction: column;
                gap: 18px;
            }

            .navbar-menu {
                justify-content: center;
                flex-wrap: wrap;
                gap: 15px;
            }

            .container {
                margin: 35px auto;
            }

            .header h1 {
                font-size: 28px;
            }

            .aksi {
                flex-direction: column;
            }

            .aksi-kanan {
                display: flex;
            }

            .aksi .btn {
                flex: 1;
            }

            .total {
                text-align: left;
                font-size: 16px;
            }

            .total span {
                display: block;
                margin: 10px 0 0;
            }
        }
    </style>
</head>

<body>

<!-- NAVBAR -->
<header class="navbar">

    <a href="index.php" class="logo">
        🎮 LEVEL<span>UP</span>
    </a>

    <nav class="navbar-menu">
        <a href="index.php">Beranda</a>
        <a href="produk.php">Produk</a>
        <a href="keranjang.php">Keranjang</a>
    </nav>

</header>

<!-- KONTEN KERANJANG -->
<div class="container">

    <div class="header">
        <p class="subtitle">LEVELUP GAMING STORE</p>

        <h1>Keranjang <span>Belanja</span></h1>

        <p>Periksa kembali produk yang ingin kamu beli.</p>
    </div>

    <div class="keranjang-box">

        <?php if (mysqli_num_rows($hasil) > 0) { ?>

            <div class="table-wrapper">

                <table>
                    <thead>
                        <tr>
                            <th>Produk</th>
                            <th>Harga</th>
                            <th>Jumlah</th>
                            <th>Subtotal</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php while ($item = mysqli_fetch_assoc($hasil)) { ?>

                            <?php
                            $subtotal = $item["harga"] * $item["jumlah"];
                            $total += $subtotal;

                            $gambar = $item["gambar"];

                            if (!empty($gambar)) {
                                if (strpos($gambar, "uploads/") === 0) {
                                    $alamat_gambar = $gambar;
                                } else {
                                    $alamat_gambar = "gambar/" . $gambar;
                                }
                            } else {
                                $alamat_gambar = "";
                            }
                            ?>

                            <tr>

                                <td>

                                    <div class="produk-detail">

                                        <?php if ($alamat_gambar != "") { ?>

                                            <img
                                                src="<?php echo htmlspecialchars($alamat_gambar); ?>"
                                                class="gambar-produk"
                                                alt="<?php echo htmlspecialchars($item["nama_produk"]); ?>"
                                            >

                                        <?php } else { ?>

                                            <div class="gambar-produk"></div>

                                        <?php } ?>

                                        <div>
                                            <div class="nama-produk">
                                                <?php echo htmlspecialchars($item["nama_produk"]); ?>
                                            </div>

                                            <form
                                                action="ubah-keranjang.php"
                                                method="POST"
                                                class="form-hapus"
                                                onsubmit="return confirm('Yakin ingin menghapus produk ini?')"
                                            >

                                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
                                                <input
                                                    type="hidden"
                                                    name="id"
                                                    value="<?php echo (int) $item["keranjang_id"]; ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="aksi"
                                                    value="hapus"
                                                >

                                                <button type="submit" class="btn-hapus">
                                                    Hapus Produk
                                                </button>

                                            </form>
                                        </div>

                                    </div>

                                </td>

                                <td class="harga">
                                    Rp <?php echo number_format($item["harga"], 0, ",", "."); ?>
                                </td>

                                <td>

                                    <div class="jumlah-control">

                                        <?php if ($item["jumlah"] > 1) { ?>

                                            <form action="ubah-keranjang.php" method="POST">

                                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
                                                <input
                                                    type="hidden"
                                                    name="id"
                                                    value="<?php echo (int) $item["keranjang_id"]; ?>"
                                                >

                                                <input type="hidden" name="aksi" value="kurang">

                                                <button type="submit" class="btn-jumlah">
                                                    -
                                                </button>

                                            </form>

                                        <?php } ?>

                                        <span class="angka-jumlah">
                                            <?php echo (int) $item["jumlah"]; ?>
                                        </span>

                                        <?php if ($item["jumlah"] < $item["stok"]) { ?>

                                            <form action="ubah-keranjang.php" method="POST">

                                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
                                                <input
                                                    type="hidden"
                                                    name="id"
                                                    value="<?php echo (int) $item["keranjang_id"]; ?>"
                                                >

                                                <input type="hidden" name="aksi" value="tambah">

                                                <button type="submit" class="btn-jumlah">
                                                    +
                                                </button>

                                            </form>

                                        <?php } ?>

                                    </div>

                                </td>

                                <td class="harga">
                                    Rp <?php echo number_format($subtotal, 0, ",", "."); ?>
                                </td>

                            </tr>

                        <?php } ?>

                    </tbody>
                </table>

            </div>

            <div class="total">
                Total Belanja:
                <span>
                    Rp <?php echo number_format($total, 0, ",", "."); ?>
                </span>
            </div>

        <?php } else { ?>

            <div class="kosong">

                <div class="kosong-icon">🛒</div>

                <h3>Keranjang Masih Kosong</h3>

                <p>
                    Yuk, pilih produk gaming favoritmu terlebih dahulu.
                </p>

            </div>

        <?php } ?>

    </div>

    <div class="aksi">

        <a href="produk.php" class="btn btn-kembali">
            ← Kembali Belanja
        </a>

        <?php if (mysqli_num_rows($hasil) > 0) { ?>

            <div class="aksi-kanan">

                <a href="checkout.php" class="btn btn-checkout">
                    Lanjut Checkout →
                </a>

            </div>

        <?php } ?>

    </div>

</div>

<!-- FOOTER -->
<footer class="footer">

    <p>
        © 2026 <span>LevelUp Gaming Store</span>.
        All rights reserved.
    </p>

    <p>Play More. Level Higher.</p>

</footer>

</body>
</html>
