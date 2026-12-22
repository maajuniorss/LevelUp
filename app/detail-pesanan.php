<?php
session_start();
include 'koneksi.php';

// Pastikan pengguna sudah login
if (
    !isset($_SESSION["login"]) ||
    !isset($_SESSION["id"])
) {
    header("Location: login/login.php");
    exit;
}

$user_id = (int) $_SESSION["id"];
$pesanan_id = isset($_GET["id"]) ? (int) $_GET["id"] : 0;

if ($pesanan_id <= 0) {
    header("Location: riwayat-pesanan.php");
    exit;
}

// Ambil data pesanan milik pengguna
$query_pesanan = mysqli_prepare(
    $koneksi,
    "SELECT *
     FROM pesanan
     WHERE id = ? AND user_id = ?"
);

mysqli_stmt_bind_param(
    $query_pesanan,
    "ii",
    $pesanan_id,
    $user_id
);

mysqli_stmt_execute($query_pesanan);

$hasil_pesanan = mysqli_stmt_get_result($query_pesanan);
$pesanan = mysqli_fetch_assoc($hasil_pesanan);

// Jika pesanan tidak ditemukan
if (!$pesanan) {
    header("Location: riwayat-pesanan.php");
    exit;
}

// Ambil produk dalam pesanan
$query_detail = mysqli_prepare(
    $koneksi,
    "SELECT *
     FROM detail_pesanan
     WHERE pesanan_id = ?
     ORDER BY id ASC"
);

mysqli_stmt_bind_param(
    $query_detail,
    "i",
    $pesanan_id
);

mysqli_stmt_execute($query_detail);

$hasil_detail = mysqli_stmt_get_result($query_detail);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Detail Pesanan - LevelUp Gaming Store</title>
    <link rel="icon" href="gambar/favicon.png">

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

        .navbar {
            background: #171d29;
            border-bottom: 1px solid #303847;
            padding: 18px 5%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
        }

        .logo {
            color: #00d084;
            font-size: 22px;
            font-weight: bold;
            text-decoration: none;
        }

        .nav-links {
            display: flex;
            align-items: center;
            gap: 22px;
        }

        .nav-links a {
            color: #aab4c3;
            text-decoration: none;
            font-size: 14px;
            transition: 0.2s;
        }

        .nav-links a:hover {
            color: #00d084;
        }

        .container {
            width: 90%;
            max-width: 1000px;
            margin: 45px auto;
            min-height: 65vh;
        }

        .header {
            margin-bottom: 25px;
        }

        .header h1 {
            color: #00d084;
            font-size: 28px;
            margin-bottom: 10px;
        }

        .header p {
            color: #aab4c3;
            font-size: 14px;
        }

        .box {
            background: #19212e;
            border: 1px solid #303847;
            border-radius: 10px;
            padding: 25px;
            margin-bottom: 20px;
        }

        .box h2 {
            color: #00d084;
            font-size: 17px;
            margin-bottom: 20px;
        }

        .status {
            display: inline-block;
            padding: 8px 14px;
            background: rgba(0, 208, 132, 0.12);
            color: #00d084;
            border: 1px solid rgba(0, 208, 132, 0.25);
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }

        .nomor {
            color: #00d084;
            font-weight: bold;
            margin-bottom: 8px;
            font-size: 15px;
        }

        .tanggal {
            color: #aab4c3;
            font-size: 13px;
            margin-bottom: 15px;
        }

        .informasi {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 22px;
        }

        .info-item p {
            color: #aab4c3;
            font-size: 12px;
            margin-bottom: 8px;
        }

        .info-item strong {
            color: #ffffff;
            font-size: 14px;
            line-height: 1.6;
            overflow-wrap: anywhere;
            font-weight: normal;
        }

        .tabel-wrapper {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 15px 12px;
            text-align: left;
            border-bottom: 1px solid #303847;
            font-size: 13px;
        }

        th {
            background: #202a39;
            color: #00d084;
        }

        td {
            color: #d4dae3;
        }

        .angka {
            white-space: nowrap;
        }

        .rincian {
            max-width: 400px;
            margin-left: auto;
            margin-top: 22px;
        }

        .rincian-baris {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            margin-bottom: 15px;
            font-size: 14px;
            color: #c5ccd7;
        }

        .rincian-baris strong {
            white-space: nowrap;
        }

        .rincian-total {
            border-top: 1px solid #303847;
            padding-top: 17px;
            color: #00d084;
            font-size: 17px;
            font-weight: bold;
        }

        .btn {
            display: inline-block;
            padding: 12px 18px;
            background: #303847;
            color: #ffffff;
            text-decoration: none;
            border-radius: 6px;
            font-size: 13px;
            font-weight: bold;
            transition: 0.2s;
        }

        .btn:hover {
            background: #00d084;
            color: #10131a;
        }

        .footer {
            background: #171d29;
            border-top: 1px solid #303847;
            text-align: center;
            padding: 22px;
            color: #aab4c3;
            font-size: 12px;
            margin-top: 50px;
        }

        @media (max-width: 650px) {
            .navbar {
                flex-direction: column;
                padding: 16px 5%;
            }

            .nav-links {
                justify-content: center;
                flex-wrap: wrap;
                gap: 15px;
            }

            .informasi {
                grid-template-columns: 1fr;
            }

            .box {
                padding: 18px;
            }

            table {
                min-width: 600px;
            }

            .rincian {
                max-width: 100%;
            }

            .header h1 {
                font-size: 24px;
            }
        }
    </style>
</head>

<body>

<nav class="navbar">
    <a href="index.php" class="logo">LEVELUP</a>

    <div class="nav-links">
        <a href="index.php">Beranda</a>
        <a href="produk.php">Produk</a>
        <a href="keranjang.php">Keranjang</a>
        <a href="riwayat-pesanan.php">Riwayat Pesanan</a>
    </div>
</nav>

<div class="container">

    <div class="header">
        <h1>Detail Pesanan</h1>
        <p>Informasi lengkap transaksi LevelUp Gaming Store.</p>
    </div>

    <!-- Informasi Pesanan -->
    <div class="box">

        <div class="nomor">
            <?php echo htmlspecialchars($pesanan["nomor_pesanan"]); ?>
        </div>

        <div class="tanggal">
            <?php echo date(
                "d-m-Y H:i",
                strtotime($pesanan["created_at"])
            ); ?>
        </div>

        <span class="status">
            <?php echo htmlspecialchars($pesanan["status"]); ?>
        </span>

    </div>

    <!-- Produk Pesanan -->
    <div class="box">

        <h2>Produk yang Dibeli</h2>

        <div class="tabel-wrapper">

            <table>

                <thead>
                    <tr>
                        <th>Nama Produk</th>
                        <th>Harga</th>
                        <th>Jumlah</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>

                <tbody>

                    <?php while ($item = mysqli_fetch_assoc($hasil_detail)) { ?>

                        <tr>
                            <td>
                                <?php echo htmlspecialchars($item["nama_produk"]); ?>
                            </td>

                            <td class="angka">
                                Rp <?php echo number_format(
                                    $item["harga"], 0, ",", "."
                                ); ?>
                            </td>

                            <td>
                                <?php echo (int) $item["jumlah"]; ?>
                            </td>

                            <td class="angka">
                                Rp <?php echo number_format(
                                    $item["subtotal"], 0, ",", "."
                                ); ?>
                            </td>
                        </tr>

                    <?php } ?>

                </tbody>

            </table>

        </div>

        <div class="rincian">

            <div class="rincian-baris">
                <span>Total Belanja</span>
                <strong>
                    Rp <?php echo number_format(
                        $pesanan["total_belanja"], 0, ",", "."
                    ); ?>
                </strong>
            </div>

            <div class="rincian-baris">
                <span>Ongkos Kirim</span>
                <strong>
                    Rp <?php echo number_format(
                        $pesanan["biaya_pengiriman"], 0, ",", "."
                    ); ?>
                </strong>
            </div>

            <div class="rincian-baris rincian-total">
                <span>Total Pembayaran</span>
                <strong>
                    Rp <?php echo number_format(
                        $pesanan["total_pembayaran"], 0, ",", "."
                    ); ?>
                </strong>
            </div>

        </div>

    </div>

    <!-- Informasi Penerima -->
    <div class="box">

        <h2>Informasi Penerima</h2>

        <div class="informasi">

            <div class="info-item">
                <p>Nama Penerima</p>
                <strong><?php echo htmlspecialchars($pesanan["nama_penerima"]); ?></strong>
            </div>

            <div class="info-item">
                <p>Nomor HP</p>
                <strong><?php echo htmlspecialchars($pesanan["no_hp"]); ?></strong>
            </div>

            <div class="info-item">
                <p>Alamat Lengkap</p>
                <strong><?php echo nl2br(htmlspecialchars($pesanan["alamat_lengkap"])); ?></strong>
            </div>

            <div class="info-item">
                <p>Wilayah</p>
                <strong>
                    <?php echo htmlspecialchars(
                        $pesanan["kecamatan"] . ", " .
                        $pesanan["kota_kabupaten"] . ", " .
                        $pesanan["provinsi"] . " " .
                        $pesanan["kode_pos"]
                    ); ?>
                </strong>
            </div>

            <div class="info-item">
                <p>Metode Pengiriman</p>
                <strong><?php echo htmlspecialchars($pesanan["metode_pengiriman"]); ?></strong>
            </div>

            <div class="info-item">
                <p>Metode Pembayaran</p>
                <strong><?php echo htmlspecialchars($pesanan["metode_pembayaran"]); ?></strong>
            </div>

            <div class="info-item">
                <p>Catatan Pesanan</p>
                <strong>
                    <?php echo $pesanan["catatan"] != ""
                        ? nl2br(htmlspecialchars($pesanan["catatan"]))
                        : "-"; ?>
                </strong>
            </div>

        </div>

    </div>

    <a href="riwayat-pesanan.php" class="btn">
        Kembali ke Riwayat Pesanan
    </a>

</div>

<footer class="footer">
    &copy; <?php echo date("Y"); ?> LevelUp Gaming Store. All Rights Reserved.
</footer>

</body>
</html>
