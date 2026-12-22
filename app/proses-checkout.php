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

// Hanya menerima data POST
if ($_SERVER["REQUEST_METHOD"] != "POST") {
    header("Location: checkout.php");
    exit;
}

if (!csrf_validate($_POST["csrf_token"] ?? "")) {
    http_response_code(403);
    exit("Permintaan checkout tidak valid. Silakan kembali dan muat ulang halaman checkout.");
}

$user_id = (int) $_SESSION["id"];

// Ambil dan bersihkan data penerima
$nama_penerima = trim($_POST["nama_penerima"] ?? "");
$no_hp = trim($_POST["no_hp"] ?? "");
$alamat_lengkap = trim($_POST["alamat_lengkap"] ?? "");
$provinsi = trim($_POST["provinsi"] ?? "");
$kota_kabupaten = trim($_POST["kota_kabupaten"] ?? "");
$kecamatan = trim($_POST["kecamatan"] ?? "");
$kode_pos = trim($_POST["kode_pos"] ?? "");
$catatan = trim($_POST["catatan"] ?? "");

$metode_pengiriman = $_POST["metode_pengiriman"] ?? "";
$metode_pembayaran = $_POST["metode_pembayaran"] ?? "";

// Validasi data wajib
if (
    $nama_penerima == "" ||
    $no_hp == "" ||
    $alamat_lengkap == "" ||
    $provinsi == "" ||
    $kota_kabupaten == "" ||
    $kecamatan == "" ||
    $kode_pos == ""
) {
    die("Data penerima belum lengkap. Silakan kembali ke checkout.");
}

// Validasi metode pengiriman
if (!in_array($metode_pengiriman, ["Reguler", "Express"], true)) {
    die("Metode pengiriman tidak valid.");
}

// Validasi metode pembayaran
if (!in_array($metode_pembayaran, ["Transfer Bank", "COD", "QRIS"], true)) {
    die("Metode pembayaran tidak valid.");
}

// Tentukan biaya pengiriman
if ($metode_pengiriman == "Reguler") {
    $biaya_pengiriman = 10000;
} else {
    $biaya_pengiriman = 20000;
}

$pesan_error = "";
$nomor_pesanan = "";
$total_pembayaran = 0;
$status = "";

try {

    // Mulai transaksi database
    mysqli_begin_transaction($koneksi);

    // Ambil isi keranjang dan kunci data produk
    $query = mysqli_prepare(
        $koneksi,
        "SELECT
            keranjang.id AS keranjang_id,
            keranjang.produk_id,
            keranjang.jumlah,
            produk.nama_produk,
            produk.harga,
            produk.stok
         FROM keranjang
         JOIN produk ON keranjang.produk_id = produk.id
         WHERE keranjang.user_id = ?
         FOR UPDATE"
    );

    mysqli_stmt_bind_param($query, "i", $user_id);
    mysqli_stmt_execute($query);

    $hasil = mysqli_stmt_get_result($query);

    $items = [];
    $total_belanja = 0;

    while ($item = mysqli_fetch_assoc($hasil)) {

        // Periksa ketersediaan stok
        if ($item["jumlah"] > $item["stok"]) {
            throw new Exception(
                "Stok produk " . $item["nama_produk"] .
                " tidak mencukupi. Silakan periksa keranjang."
            );
        }

        $items[] = $item;

        $total_belanja +=
            $item["harga"] * $item["jumlah"];
    }

    // Pastikan keranjang tidak kosong
    if (count($items) == 0) {
        throw new Exception("Keranjang belanja masih kosong.");
    }

    // Hitung total pembayaran
    $total_pembayaran = $total_belanja + $biaya_pengiriman;

    // Buat nomor pesanan
    $nomor_pesanan = "LV" .
        date("Ymd") . "-" .
        strtoupper(bin2hex(random_bytes(3)));

    // Tentukan status awal pesanan dan pembayaran.
    if ($metode_pembayaran === "COD") {
        $status = "Menunggu Konfirmasi";
        $status_pembayaran = "Tidak Perlu";
    } else {
        $status = "Menunggu Pembayaran";
        $status_pembayaran = "Menunggu Pembayaran";
    }

    // Simpan data pesanan
    $insert_pesanan = mysqli_prepare(
        $koneksi,
        "INSERT INTO pesanan (
            user_id,
            nomor_pesanan,
            nama_penerima,
            no_hp,
            alamat_lengkap,
            provinsi,
            kota_kabupaten,
            kecamatan,
            kode_pos,
            catatan,
            metode_pengiriman,
            biaya_pengiriman,
            metode_pembayaran,
            total_belanja,
            total_pembayaran,
            status,
            status_pembayaran
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );

    mysqli_stmt_bind_param(
        $insert_pesanan,
        "issssssssssisddss",
        $user_id,
        $nomor_pesanan,
        $nama_penerima,
        $no_hp,
        $alamat_lengkap,
        $provinsi,
        $kota_kabupaten,
        $kecamatan,
        $kode_pos,
        $catatan,
        $metode_pengiriman,
        $biaya_pengiriman,
        $metode_pembayaran,
        $total_belanja,
        $total_pembayaran,
        $status,
        $status_pembayaran
    );

    if (!mysqli_stmt_execute($insert_pesanan)) {
        throw new Exception("Pesanan gagal disimpan. Silakan coba kembali.");
    }
    mysqli_stmt_close($insert_pesanan);

    // Ambil ID pesanan yang baru dibuat
    $pesanan_id = mysqli_insert_id($koneksi);

    // Catat status awal agar tracking langsung memiliki riwayat.
    $riwayat_awal = mysqli_prepare(
        $koneksi,
        "INSERT INTO riwayat_status_pesanan
         (pesanan_id, jenis_perubahan, status_sebelumnya, status_baru, keterangan, admin_id)
         VALUES (?, ?, NULL, ?, ?, NULL)"
    );

    $jenis_riwayat = "status_pesanan";
    $keterangan_awal = "Pesanan berhasil dibuat.";
    mysqli_stmt_bind_param(
        $riwayat_awal,
        "isss",
        $pesanan_id,
        $jenis_riwayat,
        $status,
        $keterangan_awal
    );
    if (!mysqli_stmt_execute($riwayat_awal)) {
        throw new Exception("Riwayat awal pesanan gagal dicatat.");
    }

    $jenis_riwayat = "status_pembayaran";
    $keterangan_awal = $metode_pembayaran === "COD"
        ? "Pesanan menggunakan metode pembayaran COD."
        : "Menunggu pembayaran dari pengguna.";
    mysqli_stmt_bind_param(
        $riwayat_awal,
        "isss",
        $pesanan_id,
        $jenis_riwayat,
        $status_pembayaran,
        $keterangan_awal
    );
    if (!mysqli_stmt_execute($riwayat_awal)) {
        throw new Exception("Riwayat awal pembayaran gagal dicatat.");
    }
    mysqli_stmt_close($riwayat_awal);

    // Siapkan query detail pesanan
    $insert_detail = mysqli_prepare(
        $koneksi,
        "INSERT INTO detail_pesanan (
            pesanan_id,
            produk_id,
            nama_produk,
            harga,
            jumlah,
            subtotal
        ) VALUES (?, ?, ?, ?, ?, ?)"
    );

    // Siapkan query pengurangan stok
    $update_stok = mysqli_prepare(
        $koneksi,
        "UPDATE produk
         SET stok = stok - ?
         WHERE id = ? AND stok >= ?"
    );

    // Simpan setiap produk ke detail pesanan
    foreach ($items as $item) {

        $produk_id = (int) $item["produk_id"];
        $nama_produk = $item["nama_produk"];
        $harga = (float) $item["harga"];
        $jumlah = (int) $item["jumlah"];
        $subtotal = $harga * $jumlah;

        mysqli_stmt_bind_param(
            $insert_detail,
            "iisdid",
            $pesanan_id,
            $produk_id,
            $nama_produk,
            $harga,
            $jumlah,
            $subtotal
        );

        mysqli_stmt_execute($insert_detail);

        // Kurangi stok produk
        mysqli_stmt_bind_param(
            $update_stok,
            "iii",
            $jumlah,
            $produk_id,
            $jumlah
        );

        mysqli_stmt_execute($update_stok);

        if (mysqli_stmt_affected_rows($update_stok) != 1) {
            throw new Exception(
                "Stok produk " . $nama_produk .
                " berubah atau tidak mencukupi. Silakan coba lagi."
            );
        }
    }

    // Kosongkan keranjang pengguna
    $hapus_keranjang = mysqli_prepare(
        $koneksi,
        "DELETE FROM keranjang WHERE user_id = ?"
    );

    mysqli_stmt_bind_param(
        $hapus_keranjang,
        "i",
        $user_id
    );

    mysqli_stmt_execute($hapus_keranjang);

    // Simpan seluruh perubahan
    mysqli_commit($koneksi);

} catch (Throwable $e) {

    // Batalkan seluruh perubahan jika terjadi kesalahan
    mysqli_rollback($koneksi);

    $pesan_error = $e->getMessage();
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Hasil Checkout - LevelUp Gaming Store</title>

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
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
        }

        .box {
            width: 100%;
            max-width: 520px;
            background: #19212e;
            border: 1px solid #2b3748;
            border-radius: 14px;
            padding: 40px 35px;
            text-align: center;
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.25);
        }

        .icon {
            width: 75px;
            height: 75px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 22px;
            border-radius: 50%;
            background: rgba(0, 208, 132, 0.12);
            color: #00d084;
            font-size: 38px;
        }

        h1 {
            color: #00d084;
            font-size: 27px;
            margin-bottom: 15px;
        }

        p {
            color: #aab4c3;
            line-height: 1.8;
            margin-bottom: 15px;
            font-size: 14px;
        }

        .nomor {
            background: #101722;
            border: 1px solid #354154;
            padding: 18px;
            border-radius: 8px;
            color: #00d084;
            font-weight: bold;
            margin: 22px 0;
            line-height: 1.8;
            word-break: break-word;
        }

        .detail {
            background: #171d29;
            border: 1px solid #303b4c;
            border-radius: 8px;
            padding: 17px;
            margin-top: 20px;
            text-align: left;
        }

        .detail-baris {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            margin-bottom: 13px;
            font-size: 13px;
        }

        .detail-baris:last-child {
            margin-bottom: 0;
        }

        .detail-baris span {
            color: #aab4c3;
        }

        .detail-baris strong {
            color: #ffffff;
            text-align: right;
        }

        .detail-baris .hijau {
            color: #00d084;
        }

        .btn {
            display: inline-block;
            margin-top: 25px;
            padding: 13px 22px;
            background: #00d084;
            color: #10131a;
            text-decoration: none;
            font-weight: bold;
            font-size: 13px;
            border-radius: 7px;
            transition: 0.3s;
        }

        .btn:hover {
            background: #00b875;
            transform: translateY(-2px);
        }

        .error .icon {
            background: rgba(255, 104, 104, 0.12);
            color: #ff6868;
        }

        .error h1 {
            color: #ff6868;
        }

        .footer-text {
            color: #687487;
            font-size: 12px;
            margin-top: 25px;
            margin-bottom: 0;
        }

        @media (max-width: 500px) {
            .box {
                padding: 30px 20px;
            }

            h1 {
                font-size: 23px;
            }

            .detail-baris {
                font-size: 12px;
            }
        }
    </style>
</head>

<body>

<div class="box">

    <?php if ($pesan_error == "") { ?>

        <div class="icon">✓</div>

        <h1>Pesanan Berhasil!</h1>

        <p>
            Terima kasih telah berbelanja di LevelUp Gaming Store.
            Pesananmu berhasil dibuat.
        </p>

        <div class="nomor">
            Nomor Pesanan:
            <br>
            <?php echo htmlspecialchars($nomor_pesanan); ?>
        </div>

        <div class="detail">

            <div class="detail-baris">
                <span>Metode Pembayaran</span>

                <strong>
                    <?php echo htmlspecialchars($metode_pembayaran); ?>
                </strong>
            </div>

            <div class="detail-baris">
                <span>Metode Pengiriman</span>

                <strong>
                    <?php echo htmlspecialchars($metode_pengiriman); ?>
                </strong>
            </div>

            <div class="detail-baris">
                <span>Total Pembayaran</span>

                <strong class="hijau">
                    Rp <?php echo number_format($total_pembayaran, 0, ",", "."); ?>
                </strong>
            </div>

            <div class="detail-baris">
                <span>Status Pesanan</span>

                <strong>
                    <?php echo htmlspecialchars($status); ?>
                </strong>
            </div>

        </div>

        <a href="produk.php" class="btn">
            Kembali Belanja
        </a>

    <?php } else { ?>

        <div class="error">

            <div class="icon">!</div>

            <h1>Pesanan Gagal</h1>

            <p>
                <?php echo htmlspecialchars($pesan_error); ?>
            </p>

            <a href="keranjang.php" class="btn">
                Kembali ke Keranjang
            </a>

        </div>

    <?php } ?>

    <p class="footer-text">
        © 2026 LevelUp Gaming Store
    </p>

</div>

</body>
</html>
