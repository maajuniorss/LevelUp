<?php
session_start();
include 'koneksi.php';

// Pastikan pengguna sudah login
if (!isset($_SESSION["login"]) || !isset($_SESSION["id"])) {
    header("Location: login/login.php");
    exit;
}

$user_id = (int) $_SESSION["id"];

// Token keamanan upload
if (!isset($_SESSION["token_upload"])) {
    $_SESSION["token_upload"] = bin2hex(random_bytes(32));
}

// Ambil pesanan milik pengguna
$query = mysqli_prepare(
    $koneksi,
    "SELECT *
     FROM pesanan
     WHERE user_id = ?
     ORDER BY created_at DESC"
);

mysqli_stmt_bind_param($query, "i", $user_id);
mysqli_stmt_execute($query);
$hasil = mysqli_stmt_get_result($query);

// Pesan hasil upload
$pesan_upload = "";
$warna_pesan = "#00d084";

if (isset($_GET["upload"])) {
    switch ($_GET["upload"]) {
        case "berhasil":
            $pesan_upload = "Bukti pembayaran berhasil diunggah. Silakan tunggu konfirmasi admin.";
            break;

        case "ukuran":
            $pesan_upload = "Ukuran gambar terlalu besar. Maksimal 2 MB.";
            $warna_pesan = "#ff7777";
            break;

        case "tipe":
            $pesan_upload = "Format gambar tidak valid. Gunakan JPG, PNG, atau WEBP.";
            $warna_pesan = "#ff7777";
            break;

        case "cod":
            $pesan_upload = "Pesanan COD tidak memerlukan bukti pembayaran.";
            $warna_pesan = "#ff7777";
            break;

        case "status":
            $pesan_upload = "Pesanan ini tidak dapat menerima upload bukti pembayaran.";
            $warna_pesan = "#ff7777";
            break;

        case "folder":
            $pesan_upload = "Folder penyimpanan bukti pembayaran belum tersedia.";
            $warna_pesan = "#ff7777";
            break;

        case "gagal":
            $pesan_upload = "Upload gagal. Silakan coba kembali.";
            $warna_pesan = "#ff7777";
            break;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Riwayat Pesanan - LevelUp Gaming Store</title>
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
            max-width: 1100px;
            margin: 45px auto;
            min-height: 65vh;
        }

        .header {
            margin-bottom: 30px;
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

        .pesan-upload {
            background: #19212e;
            border: 1px solid #303847;
            border-left: 4px solid <?php echo $warna_pesan; ?>;
            border-radius: 7px;
            padding: 15px;
            margin-bottom: 22px;
            color: <?php echo $warna_pesan; ?>;
            font-size: 14px;
        }

        .pesanan-box {
            background: #19212e;
            border: 1px solid #303847;
            border-radius: 10px;
            padding: 24px;
            margin-bottom: 20px;
            transition: 0.2s;
        }

        .pesanan-box:hover {
            border-color: #00d084;
        }

        .pesanan-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
            padding-bottom: 18px;
            border-bottom: 1px solid #303847;
        }

        .nomor {
            color: #00d084;
            font-weight: bold;
            margin-bottom: 8px;
            font-size: 15px;
        }

        .tanggal {
            color: #aab4c3;
            font-size: 12px;
        }

        .status {
            display: inline-block;
            padding: 8px 13px;
            background: rgba(0, 208, 132, 0.12);
            color: #00d084;
            border: 1px solid rgba(0, 208, 132, 0.25);
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }

        .pesanan-info {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 22px;
            padding: 22px 0;
        }

        .info-item p {
            color: #aab4c3;
            font-size: 12px;
            margin-bottom: 8px;
        }

        .info-item strong {
            color: #ffffff;
            font-size: 14px;
            font-weight: normal;
        }

        .total {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-top: 1px solid #303847;
            padding-top: 20px;
            gap: 15px;
            flex-wrap: wrap;
        }

        .total-info span {
            display: block;
            color: #aab4c3;
            font-size: 13px;
            margin-bottom: 7px;
        }

        .total-info strong {
            color: #00d084;
            font-size: 18px;
        }

        /* TOMBOL DETAIL DAN LACAK PESANAN */
        .aksi-pesanan {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 12px;
            flex-wrap: wrap;
        }

        .btn-aksi {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            padding: 11px 20px;
            border-radius: 7px;
            text-decoration: none !important;
            font-size: 13px;
            font-weight: bold;
            transition: 0.25s;
            cursor: pointer;
            white-space: nowrap;
        }

        .btn-detail {
            background: #00d084;
            color: #10131a !important;
            border: 1px solid #00d084;
        }

        .btn-detail:hover {
            background: #00b875;
            border-color: #00b875;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 208, 132, 0.2);
        }

        .btn-lacak {
            background: transparent;
            color: #00d084 !important;
            border: 1px solid #00d084;
        }

        .btn-lacak:hover {
            background: #00d084;
            color: #10131a !important;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 208, 132, 0.2);
        }

        .upload-box {
            border-top: 1px solid #303847;
            margin-top: 20px;
            padding-top: 20px;
        }

        .upload-box h3 {
            color: #00d084;
            font-size: 15px;
            margin-bottom: 10px;
        }

        .upload-box p {
            color: #aab4c3;
            font-size: 13px;
            line-height: 1.6;
            margin-bottom: 12px;
        }

        .upload-box input[type="file"] {
            display: block;
            width: 100%;
            max-width: 450px;
            padding: 10px;
            background: #10131a;
            color: #ffffff;
            border: 1px solid #303847;
            border-radius: 6px;
            margin-bottom: 12px;
        }

        .kosong {
            background: #19212e;
            border: 1px solid #303847;
            border-radius: 10px;
            text-align: center;
            padding: 60px 20px;
        }

        .kosong h3 {
            margin-bottom: 10px;
            font-size: 20px;
        }

        .kosong p {
            color: #aab4c3;
            font-size: 14px;
        }

        .btn {
            display: inline-block;
            padding: 11px 18px;
            background: #00d084;
            color: #10131a;
            text-decoration: none;
            border-radius: 6px;
            font-weight: bold;
            font-size: 13px;
            transition: 0.2s;
            border: none;
            cursor: pointer;
        }

        .btn:hover {
            background: #00b875;
        }

        .btn-kembali {
            background: #303847;
            color: #ffffff;
            margin-top: 10px;
        }

        .btn-kembali:hover {
            background: #414c5e;
        }

        .btn-disabled {
            display: inline-block;
            padding: 10px 14px;
            background: #303847;
            color: #aab4c3;
            border-radius: 6px;
            font-size: 12px;
        }

        .bukti-link {
            color: #00d084;
            font-size: 13px;
            text-decoration: none;
        }

        .bukti-link:hover {
            text-decoration: underline;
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

        @media (max-width: 600px) {
            .navbar {
                flex-direction: column;
                padding: 16px 5%;
            }

            .nav-links {
                justify-content: center;
                flex-wrap: wrap;
                gap: 15px;
            }

            .container {
                margin: 30px auto;
            }

            .header h1 {
                font-size: 24px;
            }

            .pesanan-box {
                padding: 18px;
            }

            .pesanan-info {
                grid-template-columns: 1fr;
                gap: 18px;
            }

            .total {
                align-items: flex-start;
                flex-direction: column;
            }

            .aksi-pesanan {
                width: 100%;
                flex-direction: column;
                align-items: stretch;
            }

            .btn-aksi {
                width: 100%;
                text-align: center;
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
        <h1>Riwayat Pesanan</h1>
        <p>Lihat transaksi dan lakukan pembayaran pesananmu.</p>
    </div>

    <?php if ($pesan_upload != "") { ?>
        <div class="pesan-upload">
            <?php echo htmlspecialchars($pesan_upload); ?>
        </div>
    <?php } ?>

    <?php if (mysqli_num_rows($hasil) > 0) { ?>

        <?php while ($pesanan = mysqli_fetch_assoc($hasil)) { ?>

            <?php
            $metode = strtolower($pesanan["metode_pembayaran"]);

            $is_cod = (
                strpos($metode, "cod") !== false ||
                strpos($metode, "cash on delivery") !== false ||
                strpos($metode, "bayar di tempat") !== false
            );

            $status_pembayaran = $pesanan["status_pembayaran"] ?? "Menunggu Pembayaran";

            if ($status_pembayaran == "Diterima") {
                $warna_status_pembayaran = "#00d084";
            } elseif ($status_pembayaran == "Ditolak") {
                $warna_status_pembayaran = "#ff7777";
            } else {
                $warna_status_pembayaran = "#ffb45c";
            }
            ?>

            <div class="pesanan-box">

                <div class="pesanan-header">

                    <div>
                        <div class="nomor">
                            <?php echo htmlspecialchars($pesanan["nomor_pesanan"]); ?>
                        </div>

                        <div class="tanggal">
                            <?php
                            echo date(
                                "d-m-Y H:i",
                                strtotime($pesanan["created_at"])
                            );
                            ?>
                        </div>
                    </div>

                    <div style="text-align:right;">

                        <span class="status">
                            <?php echo htmlspecialchars($pesanan["status"]); ?>
                        </span>

                        <div style="margin-top:10px;font-size:12px;color:#aab4c3;">
                            Status Pembayaran:

                            <strong style="color:<?php echo $warna_status_pembayaran; ?>;">
                                <?php echo htmlspecialchars($status_pembayaran); ?>
                            </strong>
                        </div>

                    </div>

                </div>

                <!-- ALASAN PENOLAKAN -->
                <?php if (
                    $status_pembayaran == "Ditolak" &&
                    !empty($pesanan["catatan_pembayaran"])
                ) { ?>

                    <div style="margin-top:18px;padding:13px;background:rgba(255,119,119,0.08);border:1px solid rgba(255,119,119,0.3);border-radius:7px;color:#ff9999;font-size:13px;line-height:1.6;">

                        <strong>Alasan Penolakan:</strong>

                        <p style="margin-top:5px;">
                            <?php
                            echo nl2br(
                                htmlspecialchars($pesanan["catatan_pembayaran"])
                            );
                            ?>
                        </p>

                        <p style="margin-top:8px;color:#aab4c3;">
                            Silakan unggah ulang bukti pembayaran yang benar.
                        </p>

                    </div>

                <?php } ?>

                <!-- INFORMASI PESANAN -->
                <div class="pesanan-info">

                    <div class="info-item">
                        <p>Nama Penerima</p>
                        <strong>
                            <?php echo htmlspecialchars($pesanan["nama_penerima"]); ?>
                        </strong>
                    </div>

                    <div class="info-item">
                        <p>Metode Pengiriman</p>
                        <strong>
                            <?php echo htmlspecialchars($pesanan["metode_pengiriman"]); ?>
                        </strong>
                    </div>

                    <div class="info-item">
                        <p>Metode Pembayaran</p>
                        <strong>
                            <?php echo htmlspecialchars($pesanan["metode_pembayaran"]); ?>
                        </strong>
                    </div>

                    <div class="info-item">
                        <p>Nomor HP</p>
                        <strong>
                            <?php echo htmlspecialchars($pesanan["no_hp"]); ?>
                        </strong>
                    </div>

                </div>

                <!-- TOTAL PESANAN DAN TOMBOL AKSI -->
                <div class="total">

                    <div class="total-info">
                        <span>Total Pembayaran</span>

                        <strong>
                            Rp <?php echo number_format(
                                $pesanan["total_pembayaran"],
                                0,
                                ",",
                                "."
                            ); ?>
                        </strong>
                    </div>

                    <div class="aksi-pesanan">

                        <a
                            href="detail-pesanan.php?id=<?php echo (int) $pesanan['id']; ?>"
                            class="btn-aksi btn-detail"
                        >
                            Detail Pesanan
                        </a>

                        <a
                            href="tracking-pesanan.php?id=<?php echo (int) $pesanan['id']; ?>"
                            class="btn-aksi btn-lacak"
                        >
                            📦 Lacak Pesanan
                        </a>

                    </div>

                </div>

                <!-- UPLOAD DAN STATUS BUKTI PEMBAYARAN -->
                <div class="upload-box">

                    <?php if ($is_cod) { ?>

                        <h3>Pembayaran COD</h3>

                        <p>
                            Pesanan ini menggunakan metode COD, sehingga tidak perlu mengunggah bukti pembayaran.
                        </p>

                    <?php } elseif ($pesanan["status"] == "Menunggu Pembayaran") { ?>

                        <h3>
                            <?php
                            echo $status_pembayaran == "Ditolak"
                                ? "Upload Ulang Bukti Pembayaran"
                                : "Upload Bukti Pembayaran";
                            ?>
                        </h3>

                        <p>
                            Silakan unggah bukti transfer dalam format JPG, PNG, atau WEBP.
                            Maksimal ukuran file 2 MB.
                        </p>

                        <form
                            action="upload-bukti.php"
                            method="POST"
                            enctype="multipart/form-data"
                        >

                            <input
                                type="hidden"
                                name="pesanan_id"
                                value="<?php echo (int) $pesanan["id"]; ?>"
                            >

                            <input
                                type="hidden"
                                name="token"
                                value="<?php echo htmlspecialchars($_SESSION["token_upload"]); ?>"
                            >

                            <input
                                type="file"
                                name="bukti_pembayaran"
                                accept=".jpg,.jpeg,.png,.webp"
                                required
                            >

                            <button type="submit" class="btn">
                                Kirim Bukti Pembayaran
                            </button>

                        </form>

                    <?php } elseif ($pesanan["status"] == "Menunggu Konfirmasi") { ?>

                        <h3>Bukti Pembayaran Terkirim</h3>

                        <p>
                            Bukti pembayaran sedang diperiksa oleh admin. Mohon tunggu konfirmasi.
                        </p>

                        <?php if (!empty($pesanan["bukti_pembayaran"])) { ?>

                            <a
                                class="bukti-link"
                                href="<?php echo htmlspecialchars($pesanan["bukti_pembayaran"]); ?>"
                                target="_blank"
                                rel="noopener"
                            >
                                Lihat Bukti Pembayaran
                            </a>

                        <?php } ?>

                    <?php } elseif (!empty($pesanan["bukti_pembayaran"])) { ?>

                        <h3>Bukti Pembayaran</h3>

                        <p>
                            Bukti pembayaran untuk pesanan ini sudah tersimpan.
                        </p>

                        <a
                            class="bukti-link"
                            href="<?php echo htmlspecialchars($pesanan["bukti_pembayaran"]); ?>"
                            target="_blank"
                            rel="noopener"
                        >
                            Lihat Bukti Pembayaran
                        </a>

                    <?php } ?>

                </div>

            </div>

        <?php } ?>

    <?php } else { ?>

        <div class="kosong">
            <h3>Belum Ada Pesanan</h3>
            <p>Kamu belum memiliki riwayat transaksi.</p>

            <a href="produk.php" class="btn" style="margin-top:20px;">
                Mulai Belanja
            </a>
        </div>

    <?php } ?>

    <a href="produk.php" class="btn btn-kembali">
        Kembali Belanja
    </a>

</div>

<footer class="footer">
    &copy; <?php echo date("Y"); ?> LevelUp Gaming Store. All Rights Reserved.
</footer>

</body>
</html>
