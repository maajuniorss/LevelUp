<?php
session_start();
include 'koneksi.php';

// Cek login user
if (
    !isset($_SESSION["login"]) ||
    !isset($_SESSION["id"]) ||
    !isset($_SESSION["role"]) ||
    $_SESSION["role"] !== "user"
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

// Ambil pesanan milik user yang sedang login
$query = mysqli_prepare(
    $koneksi,
    "SELECT id, nomor_pesanan, status, status_pembayaran,
            created_at, metode_pembayaran
     FROM pesanan
     WHERE id = ? AND user_id = ?"
);

mysqli_stmt_bind_param($query, "ii", $pesanan_id, $user_id);
mysqli_stmt_execute($query);

$hasil_pesanan = mysqli_stmt_get_result($query);
$pesanan = mysqli_fetch_assoc($hasil_pesanan);

if (!$pesanan) {
    header("Location: riwayat-pesanan.php");
    exit;
}

// Ambil seluruh riwayat perubahan status dan pembayaran
$query_riwayat = mysqli_prepare(
    $koneksi,
    "SELECT jenis_perubahan, status_sebelumnya, status_baru,
            keterangan, created_at
     FROM riwayat_status_pesanan
     WHERE pesanan_id = ?
     ORDER BY created_at ASC, id ASC"
);

mysqli_stmt_bind_param($query_riwayat, "i", $pesanan_id);
mysqli_stmt_execute($query_riwayat);

$hasil_riwayat = mysqli_stmt_get_result($query_riwayat);

$riwayat = [];

while ($data = mysqli_fetch_assoc($hasil_riwayat)) {
    $riwayat[] = $data;
}

// Fungsi untuk mengamankan output
function aman($teks) {
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

// Format tanggal
function tanggalTracking($tanggal) {
    if (!$tanggal) {
        return "-";
    }

    return date("d-m-Y H:i", strtotime($tanggal));
}

// Warna status
function warnaStatus($status) {
    if ($status == "Selesai" || $status == "Diterima") {
        return "hijau";
    }

    if ($status == "Dibatalkan" || $status == "Ditolak") {
        return "merah";
    }

    if (
        $status == "Dikirim" ||
        $status == "Diproses" ||
        $status == "Menunggu Konfirmasi"
    ) {
        return "biru";
    }

    return "kuning";
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tracking Pesanan - LEVELUP</title>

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

        header {
            background: #090e15;
            padding: 18px 7%;
            border-bottom: 1px solid #202936;
        }

        .logo {
            color: #ffffff;
            font-size: 23px;
            font-weight: bold;
            text-decoration: none;
        }

        .logo span {
            color: #00d084;
        }

        .container {
            width: 90%;
            max-width: 850px;
            margin: 40px auto;
        }

        .judul {
            margin-bottom: 25px;
        }

        .judul h1 {
            font-size: 27px;
            margin-bottom: 8px;
        }

        .judul p {
            color: #aab3c0;
            font-size: 14px;
        }

        .kartu {
            background: #171e29;
            border: 1px solid #283342;
            border-radius: 12px;
            padding: 22px;
            margin-bottom: 22px;
        }

        .nomor {
            color: #00d084;
            font-size: 19px;
            font-weight: bold;
            margin-bottom: 12px;
        }

        .info {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            padding: 10px 0;
            border-bottom: 1px solid #283342;
            font-size: 14px;
        }

        .info:last-child {
            border-bottom: none;
        }

        .info span:first-child {
            color: #aab3c0;
        }

        .badge {
            display: inline-block;
            padding: 6px 11px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }

        .hijau {
            background: #064e3b;
            color: #6ee7b7;
        }

        .merah {
            background: #581c1c;
            color: #fca5a5;
        }

        .biru {
            background: #172554;
            color: #93c5fd;
        }

        .kuning {
            background: #713f12;
            color: #fde68a;
        }

        .judul-riwayat {
            font-size: 19px;
            margin-bottom: 25px;
        }

        .timeline {
            position: relative;
            padding-left: 30px;
        }

        .timeline::before {
            content: "";
            position: absolute;
            left: 8px;
            top: 5px;
            bottom: 8px;
            width: 2px;
            background: #344253;
        }

        .timeline-item {
            position: relative;
            padding-bottom: 28px;
        }

        .timeline-item:last-child {
            padding-bottom: 0;
        }

        .titik {
            position: absolute;
            left: -29px;
            top: 3px;
            width: 18px;
            height: 18px;
            background: #00d084;
            border: 4px solid #064e3b;
            border-radius: 50%;
        }

        .timeline-item h3 {
            font-size: 15px;
            margin-bottom: 7px;
        }

        .timeline-item .waktu {
            color: #8995a5;
            font-size: 12px;
            margin-bottom: 9px;
        }

        .timeline-item .keterangan {
            color: #c4ccd6;
            font-size: 13px;
            line-height: 1.6;
            background: #101722;
            padding: 11px 13px;
            border-radius: 7px;
        }

        .kosong {
            color: #aab3c0;
            text-align: center;
            padding: 25px 10px;
            line-height: 1.7;
        }

        .tombol {
            display: inline-block;
            background: #00d084;
            color: #07130f;
            padding: 11px 18px;
            border-radius: 7px;
            text-decoration: none;
            font-weight: bold;
            font-size: 14px;
            margin-top: 20px;
        }

        .tombol:hover {
            background: #00b875;
        }

        footer {
            text-align: center;
            padding: 22px;
            color: #7e8998;
            font-size: 12px;
            background: #090e15;
            margin-top: 50px;
        }

        @media (max-width: 600px) {
            .container {
                width: 92%;
                margin: 25px auto;
            }

            .kartu {
                padding: 17px;
            }

            .judul h1 {
                font-size: 23px;
            }

            .info {
                font-size: 13px;
            }
        }
    </style>
</head>

<body>

<header>
    <a href="index.php" class="logo">
        🎮 LEVEL<span>UP</span>
    </a>
</header>

<div class="container">

    <div class="judul">
        <h1>Tracking Pesanan</h1>
        <p>Pantau perkembangan pesanan dan pembayaran kamu di LEVELUP.</p>
    </div>

    <div class="kartu">

        <div class="nomor">
            Pesanan #<?php echo aman($pesanan["nomor_pesanan"]); ?>
        </div>

        <div class="info">
            <span>Tanggal Pesanan</span>
            <strong><?php echo tanggalTracking($pesanan["created_at"]); ?></strong>
        </div>

        <div class="info">
            <span>Status Pesanan Saat Ini</span>
            <span class="badge <?php echo warnaStatus($pesanan["status"]); ?>">
                <?php echo aman($pesanan["status"]); ?>
            </span>
        </div>

        <div class="info">
            <span>Status Pembayaran</span>
            <span class="badge <?php echo warnaStatus($pesanan["status_pembayaran"]); ?>">
                <?php echo aman($pesanan["status_pembayaran"]); ?>
            </span>
        </div>

        <div class="info">
            <span>Metode Pembayaran</span>
            <strong><?php echo aman($pesanan["metode_pembayaran"]); ?></strong>
        </div>

    </div>

    <div class="kartu">

        <h2 class="judul-riwayat">Riwayat Perjalanan Pesanan</h2>

        <?php if (count($riwayat) > 0): ?>

            <div class="timeline">

                <?php foreach ($riwayat as $item): ?>

                    <div class="timeline-item">
                        <div class="titik"></div>

                        <?php if ($item["jenis_perubahan"] == "status_pesanan"): ?>

                            <h3>
                                Status Pesanan:
                                <?php echo aman($item["status_baru"]); ?>
                            </h3>

                        <?php elseif ($item["jenis_perubahan"] == "status_pembayaran"): ?>

                            <h3>
                                Status Pembayaran:
                                <?php echo aman($item["status_baru"]); ?>
                            </h3>

                        <?php else: ?>

                            <h3>
                                <?php echo aman($item["status_baru"]); ?>
                            </h3>

                        <?php endif; ?>

                        <div class="waktu">
                            <?php echo tanggalTracking($item["created_at"]); ?>
                        </div>

                        <div class="keterangan">

                            <?php if (!empty($item["status_sebelumnya"])): ?>
                                <strong>
                                    <?php echo aman($item["status_sebelumnya"]); ?>
                                    &rarr;
                                    <?php echo aman($item["status_baru"]); ?>
                                </strong>
                                <br>
                            <?php endif; ?>

                            <?php
                            echo !empty($item["keterangan"])
                                ? aman($item["keterangan"])
                                : "Perubahan status pesanan tercatat.";
                            ?>

                        </div>
                    </div>

                <?php endforeach; ?>

            </div>

        <?php else: ?>

            <div class="kosong">
                Belum ada riwayat perubahan untuk pesanan ini.
                <br>
                Riwayat akan muncul ketika status pesanan atau pembayaran diperbarui.
            </div>

        <?php endif; ?>

        <a href="riwayat-pesanan.php" class="tombol">
            Kembali ke Riwayat Pesanan
        </a>

    </div>

</div>

<footer>
    &copy; <?php echo date("Y"); ?> LEVELUP Gaming Store. All Rights Reserved.
</footer>

</body>
</html>
