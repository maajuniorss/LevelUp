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

// Ambil produk dalam keranjang
$query = mysqli_prepare(
    $koneksi,
    "SELECT
        keranjang.id AS keranjang_id,
        keranjang.jumlah,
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

$items = [];
$total_belanja = 0;

while ($item = mysqli_fetch_assoc($hasil)) {
    $items[] = $item;
    $total_belanja += $item["harga"] * $item["jumlah"];
}

// Jika keranjang kosong, kembali ke keranjang
if (count($items) == 0) {
    header("Location: keranjang.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Checkout - LevelUp Gaming Store</title>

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

        /* NAVBAR */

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
            margin: 45px auto 70px;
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

        /* LAYOUT CHECKOUT */

        .checkout-layout {
            display: grid;
            grid-template-columns: 1.5fr 1fr;
            gap: 25px;
            align-items: start;
        }

        .box {
            background: #19212e;
            border: 1px solid #2b3748;
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 20px;
        }

        .box h2 {
            color: #00d084;
            font-size: 18px;
            margin-bottom: 22px;
            padding-bottom: 15px;
            border-bottom: 1px solid #303b4c;
        }

        /* FORM */

        .form-group {
            margin-bottom: 18px;
        }

        .form-group label {
            display: block;
            margin-bottom: 9px;
            color: #d4dae3;
            font-size: 13px;
            font-weight: bold;
        }

        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 13px;
            background: #101722;
            border: 1px solid #354154;
            border-radius: 7px;
            color: #ffffff;
            font-size: 14px;
            outline: none;
            font-family: Arial, sans-serif;
            transition: 0.2s;
        }

        .form-group input:focus,
        .form-group textarea:focus,
        .form-group select:focus {
            border-color: #00d084;
            box-shadow: 0 0 0 2px rgba(0, 208, 132, 0.12);
        }

        .form-group input::placeholder,
        .form-group textarea::placeholder {
            color: #788598;
        }

        .form-group textarea {
            resize: vertical;
            min-height: 90px;
        }

        /* PILIHAN */

        .pilihan {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }

        .pilihan label {
            flex: 1;
            min-width: 130px;
            padding: 16px;
            background: #101722;
            border: 1px solid #354154;
            border-radius: 8px;
            cursor: pointer;
            font-size: 13px;
            color: #d4dae3;
            line-height: 1.8;
            transition: 0.2s;
        }

        .pilihan label:hover {
            border-color: #00d084;
            background: #172b29;
        }

        .pilihan input {
            margin-right: 7px;
            accent-color: #00d084;
        }

        .pilihan strong {
            color: #00d084;
        }

        /* RINGKASAN PRODUK */

        .ringkasan-box {
            position: sticky;
            top: 20px;
        }

        .produk-item {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 15px;
            padding: 14px 0;
            border-bottom: 1px solid #303b4c;
            font-size: 13px;
        }

        .produk-item:last-child {
            border-bottom: none;
        }

        .produk-item p {
            color: #aab4c3;
            margin-top: 6px;
        }

        .produk-item strong {
            color: #00d084;
            white-space: nowrap;
        }

        /* RINCIAN */

        .rincian {
            margin-top: 20px;
        }

        .rincian-baris {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 15px;
            font-size: 14px;
            color: #c5ccd7;
        }

        .rincian-baris strong {
            color: #ffffff;
        }

        .rincian-total {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            padding-top: 18px;
            margin-top: 18px;
            border-top: 1px solid #354154;
            font-size: 17px;
            font-weight: bold;
        }

        .rincian-total span {
            color: #00d084;
        }

        .info {
            color: #aab4c3;
            font-size: 12px;
            margin-top: 15px;
            line-height: 1.7;
        }

        /* TOMBOL */

        .btn-checkout {
            display: block;
            width: 100%;
            padding: 15px;
            background: #00d084;
            color: #10131a;
            border: none;
            border-radius: 7px;
            font-size: 14px;
            font-weight: bold;
            cursor: pointer;
            margin-top: 22px;
            transition: 0.3s;
        }

        .btn-checkout:hover {
            background: #00b875;
            transform: translateY(-2px);
        }

        .btn-kembali {
            display: inline-block;
            color: #aab4c3;
            margin-top: 18px;
            font-size: 13px;
            transition: 0.2s;
        }

        .btn-kembali:hover {
            color: #00d084;
        }

        /* FOOTER */

        .footer {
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

        @media (max-width: 800px) {
            .checkout-layout {
                grid-template-columns: 1fr;
            }

            .ringkasan-box {
                position: static;
            }
        }

        @media (max-width: 600px) {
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
                margin-top: 30px;
            }

            .header h1 {
                font-size: 28px;
            }

            .box {
                padding: 20px;
            }

            .pilihan label {
                min-width: 100%;
            }

            .rincian-total {
                font-size: 15px;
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

<!-- KONTEN CHECKOUT -->
<div class="container">

    <div class="header">
        <p class="subtitle">LEVELUP GAMING STORE</p>

        <h1>Checkout <span>Pesanan</span></h1>

        <p>
            Lengkapi informasi pengiriman dan pembayaran pesananmu.
        </p>
    </div>

    <form action="proses-checkout.php" method="POST">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">

        <div class="checkout-layout">

            <div>

                <!-- DATA PENERIMA -->
                <div class="box">

                    <h2>Informasi Penerima</h2>

                    <div class="form-group">
                        <label>Nama Penerima</label>

                        <input
                            type="text"
                            name="nama_penerima"
                            placeholder="Masukkan nama penerima"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label>Nomor HP</label>

                        <input
                            type="tel"
                            name="no_hp"
                            placeholder="Contoh: 081234567890"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label>Alamat Lengkap</label>

                        <textarea
                            name="alamat_lengkap"
                            placeholder="Nama jalan, nomor rumah, RT/RW, dan patokan"
                            required
                        ></textarea>
                    </div>

                    <div class="form-group">
                        <label>Provinsi</label>

                        <input
                            type="text"
                            name="provinsi"
                            placeholder="Masukkan provinsi"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label>Kota/Kabupaten</label>

                        <input
                            type="text"
                            name="kota_kabupaten"
                            placeholder="Masukkan kota atau kabupaten"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label>Kecamatan</label>

                        <input
                            type="text"
                            name="kecamatan"
                            placeholder="Masukkan kecamatan"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label>Kode Pos</label>

                        <input
                            type="text"
                            name="kode_pos"
                            placeholder="Masukkan kode pos"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label>Catatan Pesanan (Opsional)</label>

                        <textarea
                            name="catatan"
                            placeholder="Catatan tambahan untuk pesanan"
                        ></textarea>
                    </div>

                </div>

                <!-- METODE PENGIRIMAN -->
                <div class="box">

                    <h2>Metode Pengiriman</h2>

                    <div class="pilihan">

                        <label>
                            <input
                                type="radio"
                                name="metode_pengiriman"
                                value="Reguler"
                                checked
                            >

                            Reguler
                            <br>
                            <strong>Rp10.000</strong>
                        </label>

                        <label>
                            <input
                                type="radio"
                                name="metode_pengiriman"
                                value="Express"
                            >

                            Express
                            <br>
                            <strong>Rp20.000</strong>
                        </label>

                    </div>

                </div>

                <!-- METODE PEMBAYARAN -->
                <div class="box">

                    <h2>Metode Pembayaran</h2>

                    <div class="pilihan">

                        <label>
                            <input
                                type="radio"
                                name="metode_pembayaran"
                                value="Transfer Bank"
                                checked
                            >

                            Transfer Bank
                        </label>

                        <label>
                            <input
                                type="radio"
                                name="metode_pembayaran"
                                value="COD"
                            >

                            COD
                        </label>

                        <label>
                            <input
                                type="radio"
                                name="metode_pembayaran"
                                value="QRIS"
                            >

                            QRIS
                        </label>

                    </div>

                </div>

            </div>

            <!-- RINGKASAN PESANAN -->
            <div>

                <div class="box ringkasan-box">

                    <h2>Ringkasan Pesanan</h2>

                    <?php foreach ($items as $item) { ?>

                        <div class="produk-item">

                            <div>
                                <strong>
                                    <?php echo htmlspecialchars($item["nama_produk"]); ?>
                                </strong>

                                <p>
                                    <?php echo (int) $item["jumlah"]; ?> produk
                                </p>
                            </div>

                            <strong>
                                Rp <?php echo number_format(
                                    $item["harga"] * $item["jumlah"],
                                    0, ",", "."
                                ); ?>
                            </strong>

                        </div>

                    <?php } ?>

                    <div class="rincian">

                        <div class="rincian-baris">
                            <span>Total Belanja</span>

                            <strong>
                                Rp <?php echo number_format($total_belanja, 0, ",", "."); ?>
                            </strong>
                        </div>

                        <div class="rincian-baris">
                            <span>Ongkos Kirim</span>
                            <span>Sesuai pilihan</span>
                        </div>

                        <p class="info">
                            Ongkos kirim Reguler Rp10.000 dan Express Rp20.000.
                            Total akhir dihitung saat pesanan diproses.
                        </p>

                        <button type="submit" class="btn-checkout">
                            Buat Pesanan →
                        </button>

                        <a href="keranjang.php" class="btn-kembali">
                            ← Kembali ke Keranjang
                        </a>

                    </div>

                </div>

            </div>

        </div>

    </form>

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
