<?php
session_start();
include '../koneksi.php';

// Pastikan login sebagai admin
if (
    !isset($_SESSION["login"]) ||
    !isset($_SESSION["id"]) ||
    !isset($_SESSION["role"]) ||
    $_SESSION["role"] != "admin"
) {
    header("Location: ../login/login.php");
    exit;
}

// Token keamanan
if (!isset($_SESSION["token_admin"])) {
    $_SESSION["token_admin"] = bin2hex(random_bytes(32));
}

// Ambil ID pesanan
$pesanan_id = isset($_GET["id"]) ? (int) $_GET["id"] : 0;

if ($pesanan_id <= 0) {
    header("Location: pesanan.php");
    exit;
}

// Ambil data pesanan
$query = mysqli_prepare($koneksi, "SELECT * FROM pesanan WHERE id = ?");
mysqli_stmt_bind_param($query, "i", $pesanan_id);
mysqli_stmt_execute($query);
$hasil = mysqli_stmt_get_result($query);
$pesanan = mysqli_fetch_assoc($hasil);

if (!$pesanan) {
    header("Location: pesanan.php");
    exit;
}

// Ambil detail produk
$query_detail = mysqli_prepare(
    $koneksi,
    "SELECT * FROM detail_pesanan WHERE pesanan_id = ? ORDER BY id ASC"
);
mysqli_stmt_bind_param($query_detail, "i", $pesanan_id);
mysqli_stmt_execute($query_detail);
$hasil_detail = mysqli_stmt_get_result($query_detail);

// Deteksi metode COD
$metode = strtolower($pesanan["metode_pembayaran"]);

$is_cod = (
    strpos($metode, "cod") !== false ||
    strpos($metode, "cash on delivery") !== false ||
    strpos($metode, "bayar di tempat") !== false
);

// Status verifikasi pembayaran
$menunggu_verifikasi = (
    $pesanan["status"] == "Menunggu Konfirmasi" &&
    !empty($pesanan["bukti_pembayaran"])
);

// Notifikasi
$pesan = "";
$warna_pesan = "#00d084";

if (isset($_GET["status"])) {
    if ($_GET["status"] == "berhasil") {
        $pesan = "Status pesanan berhasil diperbarui.";
    } elseif ($_GET["status"] == "gagal") {
        $pesan = "Gagal memperbarui status pesanan. Periksa alur status pembayaran.";
        $warna_pesan = "#ff7777";
    }
}

if (isset($_GET["verifikasi"])) {
    if ($_GET["verifikasi"] == "berhasil") {
        $pesan = "Verifikasi pembayaran berhasil diperbarui.";
        $warna_pesan = "#00d084";
    } elseif ($_GET["verifikasi"] == "gagal") {
        $pesan = "Verifikasi gagal. Pesanan mungkin sudah diperbarui.";
        $warna_pesan = "#ff7777";
    } elseif ($_GET["verifikasi"] == "catatan") {
        $pesan = "Alasan penolakan wajib diisi maksimal 1000 karakter.";
        $warna_pesan = "#ff7777";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Pesanan - Admin LevelUp</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #10131a;
            color: white;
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

        .header {
            margin-bottom: 25px;
        }

        .header h1 {
            color: #fff;
            margin-bottom: 8px;
            font-size: 27px;
        }

        .header p {
            color: #aab4c3;
            font-size: 14px;
        }

        .box {
            background: #19212e;
            border: 1px solid #2b3748;
            border-radius: 10px;
            padding: 25px;
            margin-bottom: 20px;
        }

        .box h2 {
            color: #00d084;
            font-size: 17px;
            margin-bottom: 20px;
        }

        .nomor {
            color: #00d084;
            font-weight: bold;
            margin-bottom: 10px;
        }

        .tanggal {
            color: #aab4c3;
            font-size: 13px;
            margin-bottom: 15px;
        }

        .status {
            display: inline-block;
            padding: 8px 13px;
            background: #303847;
            color: #00d084;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }

        .informasi {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 22px;
        }

        .info-item p {
            color: #aab4c3;
            font-size: 12px;
            margin-bottom: 7px;
        }

        .info-item strong {
            font-size: 14px;
            line-height: 1.6;
            overflow-wrap: anywhere;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 550px;
        }

        th, td {
            padding: 14px 12px;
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

        .rincian {
            max-width: 400px;
            margin-left: auto;
            margin-top: 20px;
        }

        .rincian-baris {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            margin-bottom: 15px;
            font-size: 14px;
            color: #c5ccd7;
        }

        .total {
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
            color: white;
            text-decoration: none;
            border-radius: 6px;
            font-size: 13px;
            font-weight: bold;
            border: none;
            cursor: pointer;
        }

        .btn:hover {
            background: #00d084;
            color: #10131a;
        }

        .btn-invoice {
            background: #00d084;
            color: #10131a;
        }

        .btn-invoice:hover {
            background: #00b875;
            color: #10131a;
        }

        .btn-setuju {
            background: #00d084;
            color: #10131a;
        }

        .btn-tolak {
            background: #b83b48;
            color: white;
        }

        .btn-tolak:hover {
            background: #e04b5a;
            color: white;
        }

        .tombol-aksi {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 20px;
        }

        .bukti-gambar {
            display: block;
            width: 100%;
            max-width: 550px;
            max-height: 550px;
            object-fit: contain;
            object-position: left;
            background: #10131a;
            border: 1px solid #303847;
            border-radius: 8px;
            margin: 15px 0;
        }

        .pesan {
            padding: 13px 15px;
            background: #10131a;
            border-left: 4px solid;
            border-radius: 5px;
            margin-bottom: 18px;
            font-size: 13px;
        }

        .keterangan {
            color: #aab4c3;
            font-size: 13px;
            line-height: 1.7;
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

            .header h1 {
                font-size: 23px;
            }

            .informasi {
                grid-template-columns: 1fr;
            }

            .box {
                padding: 18px;
            }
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
            <a href="pesanan.php" class="active">Data Pesanan</a>
            <a href="data-user.php">Data Pengguna</a>
            <a href="laporan.php">Laporan Transaksi</a>
            <a href="export-database.php">Export Database</a>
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

        <div class="header">
            <h1>Detail Pesanan</h1>
            <p>Informasi lengkap transaksi pelanggan.</p>
        </div>

        <?php if ($pesan != "") { ?>
            <div class="pesan" style="color:<?php echo $warna_pesan; ?>;border-color:<?php echo $warna_pesan; ?>;">
                <?php echo htmlspecialchars($pesan); ?>
            </div>
        <?php } ?>

        <!-- INFORMASI PESANAN -->
        <div class="box">

            <div class="nomor">
                <?php echo htmlspecialchars($pesanan["nomor_pesanan"]); ?>
            </div>

            <div class="tanggal">
                <?php echo date("d-m-Y H:i", strtotime($pesanan["created_at"])); ?>
            </div>

            <span class="status">
                <?php echo htmlspecialchars($pesanan["status"]); ?>
            </span>

            <p class="keterangan" style="margin-top:12px;">
                Status Pembayaran:
                <strong style="color:<?php
                    echo ($pesanan["status_pembayaran"] ?? "") == "Diterima"
                        ? "#00d084"
                        : (($pesanan["status_pembayaran"] ?? "") == "Ditolak" ? "#ff7777" : "#ffb45c");
                ?>;">
                    <?php echo htmlspecialchars($pesanan["status_pembayaran"] ?? "Menunggu Pembayaran"); ?>
                </strong>
            </p>

            <?php if (
                ($pesanan["status_pembayaran"] ?? "") == "Ditolak" &&
                !empty($pesanan["catatan_pembayaran"])
            ) { ?>
                <p class="keterangan" style="margin-top:8px;color:#ff9999;">
                    Alasan penolakan:
                    <?php echo nl2br(htmlspecialchars($pesanan["catatan_pembayaran"])); ?>
                </p>
            <?php } ?>

        </div>

        <!-- PRODUK PESANAN -->
        <div class="box">

            <h2>Produk Pesanan</h2>

            <div class="table-wrapper">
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
                                <td><?php echo htmlspecialchars($item["nama_produk"]); ?></td>
                                <td>Rp <?php echo number_format($item["harga"], 0, ",", "."); ?></td>
                                <td><?php echo (int) $item["jumlah"]; ?></td>
                                <td>Rp <?php echo number_format($item["subtotal"], 0, ",", "."); ?></td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>

            <div class="rincian">

                <div class="rincian-baris">
                    <span>Total Belanja</span>
                    <strong>
                        Rp <?php echo number_format($pesanan["total_belanja"], 0, ",", "."); ?>
                    </strong>
                </div>

                <div class="rincian-baris">
                    <span>Ongkos Kirim</span>
                    <strong>
                        Rp <?php echo number_format($pesanan["biaya_pengiriman"], 0, ",", "."); ?>
                    </strong>
                </div>

                <div class="rincian-baris total">
                    <span>Total Pembayaran</span>
                    <strong>
                        Rp <?php echo number_format($pesanan["total_pembayaran"], 0, ",", "."); ?>
                    </strong>
                </div>

            </div>

        </div>

        <!-- INFORMASI PENERIMA -->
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
                    <p>Catatan</p>
                    <strong>
                        <?php
                        echo !empty($pesanan["catatan"])
                            ? nl2br(htmlspecialchars($pesanan["catatan"]))
                            : "-";
                        ?>
                    </strong>
                </div>

            </div>

        </div>

        <!-- BUKTI PEMBAYARAN -->
        <div class="box">

            <h2>Bukti Pembayaran</h2>

            <?php if ($is_cod) { ?>

                <p class="keterangan">
                    Pesanan ini menggunakan metode COD. Tidak diperlukan bukti transfer.
                </p>

            <?php } elseif (!empty($pesanan["bukti_pembayaran"])) { ?>

                <p class="keterangan">Bukti pembayaran pelanggan:</p>

                <?php
                $nama_bukti = basename($pesanan["bukti_pembayaran"]);
                $path_bukti = "../uploads/bukti_pembayaran/" . $nama_bukti;
                ?>

                <?php if (
                    strpos($pesanan["bukti_pembayaran"], "uploads/bukti_pembayaran/") === 0 &&
                    file_ada($pesanan["bukti_pembayaran"])
                ) { ?>

                    <a href="<?php echo htmlspecialchars($path_bukti); ?>" target="_blank" rel="noopener">
                        <img
                            src="<?php echo htmlspecialchars($path_bukti); ?>"
                            alt="Bukti Pembayaran Pelanggan"
                            class="bukti-gambar"
                        >
                    </a>

                    <p class="keterangan">
                        Tanggal upload:
                        <?php
                        echo !empty($pesanan["tanggal_pembayaran"])
                            ? date("d-m-Y H:i", strtotime($pesanan["tanggal_pembayaran"]))
                            : "-";
                        ?>
                    </p>

                <?php } else { ?>

                    <p style="color:#ff7777;">
                        File bukti pembayaran tidak ditemukan.
                    </p>

                <?php } ?>

                <?php if ($menunggu_verifikasi) { ?>

                    <div class="tombol-aksi" style="align-items:flex-start;">

                        <!-- SETUJUI -->
                        <form action="verifikasi-pembayaran.php" method="POST">

                            <input type="hidden" name="id" value="<?php echo (int) $pesanan["id"]; ?>">
                            <input type="hidden" name="token" value="<?php echo htmlspecialchars($_SESSION["token_admin"]); ?>">
                            <input type="hidden" name="aksi" value="setujui">

                            <button type="submit" class="btn btn-setuju">
                                Setujui Pembayaran
                            </button>

                        </form>

                        <!-- TOLAK -->
                        <form
                            action="verifikasi-pembayaran.php"
                            method="POST"
                            style="flex:1;min-width:260px;max-width:450px;"
                        >

                            <input type="hidden" name="id" value="<?php echo (int) $pesanan["id"]; ?>">
                            <input type="hidden" name="token" value="<?php echo htmlspecialchars($_SESSION["token_admin"]); ?>">
                            <input type="hidden" name="aksi" value="tolak">

                            <textarea
                                name="catatan_pembayaran"
                                placeholder="Tuliskan alasan penolakan pembayaran..."
                                maxlength="1000"
                                required
                                style="width:100%;min-height:85px;padding:12px;margin-bottom:10px;background:#10131a;color:white;border:1px solid #303847;border-radius:6px;resize:vertical;"
                            ></textarea>

                            <button type="submit" class="btn btn-tolak">
                                Tolak Pembayaran
                            </button>

                        </form>

                    </div>

                <?php } elseif (
                    $pesanan["status"] == "Diproses" ||
                    $pesanan["status"] == "Dikirim" ||
                    $pesanan["status"] == "Selesai"
                ) { ?>

                    <p style="color:#00d084;margin-top:15px;">
                        Pembayaran sudah disetujui.
                    </p>

                <?php } elseif ($pesanan["status"] == "Menunggu Pembayaran") { ?>

                    <p style="color:#ffb45c;margin-top:15px;">
                        Pembayaran sebelumnya ditolak atau masih menunggu upload ulang dari pelanggan.
                    </p>

                <?php } ?>

            <?php } else { ?>

                <p class="keterangan">
                    Pelanggan belum mengunggah bukti pembayaran.
                </p>

            <?php } ?>

        </div>

        <!-- KELOLA STATUS PESANAN -->
        <div class="box">

            <h2>Kelola Status Pesanan</h2>

            <?php if ($pesanan["status"] != "Selesai") { ?>

                <form action="update-status.php" method="POST">

                    <input type="hidden" name="id" value="<?php echo (int) $pesanan["id"]; ?>">
                    <input type="hidden" name="token" value="<?php echo htmlspecialchars($_SESSION["token_admin"]); ?>">

                    <label style="display:block;margin-bottom:10px;">
                        Pilih Status Pesanan
                    </label>

                    <select
                        name="status"
                        required
                        style="width:100%;padding:12px;background:#10131a;color:white;border:1px solid #303847;border-radius:6px;margin-bottom:15px;"
                    >

                        <?php
                        $daftar_status = [
                            "Menunggu Pembayaran",
                            "Menunggu Konfirmasi",
                            "Diproses",
                            "Dikirim",
                            "Selesai",
                            "Dibatalkan"
                        ];

                        foreach ($daftar_status as $pilihan) {
                        ?>
                            <option
                                value="<?php echo htmlspecialchars($pilihan); ?>"
                                <?php echo $pesanan["status"] == $pilihan ? "selected" : ""; ?>
                            >
                                <?php echo htmlspecialchars($pilihan); ?>
                            </option>
                        <?php } ?>

                    </select>

                    <button type="submit" class="btn">
                        Simpan Perubahan
                    </button>

                </form>

                <p class="keterangan" style="margin-top:12px;">
                    Untuk pembayaran transfer, status Diproses hanya dapat diberikan setelah pembayaran disetujui.
                </p>

            <?php } else { ?>

                <p class="keterangan">
                    Pesanan sudah selesai dan statusnya tidak dapat diubah lagi.
                </p>

            <?php } ?>

        </div>

        <div class="tombol-aksi">

            <a
                href="invoice.php?id=<?php echo (int) $pesanan["id"]; ?>"
                class="btn btn-invoice"
            >
                Lihat Invoice
            </a>

            <a href="pesanan.php" class="btn">
                Kembali ke Data Pesanan
            </a>

        </div>

        <div class="footer">
            &copy; <?php echo date("Y"); ?> LevelUp Gaming Store. Admin Panel.
        </div>

    </main>

</div>

</body>
</html>
