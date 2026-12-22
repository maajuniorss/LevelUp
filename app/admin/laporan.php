<?php
session_start();
include '../koneksi.php';

// Memastikan hanya admin yang bisa mengakses
if (
    !isset($_SESSION["login"]) ||
    !isset($_SESSION["role"]) ||
    $_SESSION["role"] != "admin"
) {
    header("Location: ../login/login.php");
    exit;
}

// Mengambil filter tanggal dan status
$tanggal_mulai = $_GET["mulai"] ?? "";
$tanggal_akhir = $_GET["akhir"] ?? "";
$filter_status = $_GET["status"] ?? "";

$status_valid = [
    "Menunggu Pembayaran",
    "Menunggu Konfirmasi",
    "Diproses",
    "Dikirim",
    "Selesai",
    "Dibatalkan"
];

// Validasi format tanggal
if (
    $tanggal_mulai != "" &&
    !preg_match("/^\d{4}-\d{2}-\d{2}$/", $tanggal_mulai)
) {
    $tanggal_mulai = "";
}

if (
    $tanggal_akhir != "" &&
    !preg_match("/^\d{4}-\d{2}-\d{2}$/", $tanggal_akhir)
) {
    $tanggal_akhir = "";
}

// Memastikan tanggal benar-benar valid
if (
    $tanggal_mulai != "" &&
    date("Y-m-d", strtotime($tanggal_mulai)) != $tanggal_mulai
) {
    $tanggal_mulai = "";
}

if (
    $tanggal_akhir != "" &&
    date("Y-m-d", strtotime($tanggal_akhir)) != $tanggal_akhir
) {
    $tanggal_akhir = "";
}

// Memastikan tanggal awal tidak melebihi tanggal akhir
if (
    $tanggal_mulai != "" &&
    $tanggal_akhir != "" &&
    $tanggal_mulai > $tanggal_akhir
) {
    $tanggal_mulai = "";
    $tanggal_akhir = "";
}

// Validasi status
if (!in_array($filter_status, $status_valid)) {
    $filter_status = "";
}

// Mengambil ringkasan transaksi
$query_ringkasan = mysqli_prepare(
    $koneksi,
    "SELECT
        COUNT(*) AS total_transaksi,
        COALESCE(
            SUM(
                CASE
                    WHEN status = 'Selesai'
                    THEN total_pembayaran
                    ELSE 0
                END
            ), 0
        ) AS total_pendapatan
     FROM pesanan
     WHERE
        (? = '' OR DATE(created_at) >= ?)
        AND
        (? = '' OR DATE(created_at) <= ?)
        AND
        (? = '' OR status = ?)"
);

mysqli_stmt_bind_param(
    $query_ringkasan,
    "ssssss",
    $tanggal_mulai,
    $tanggal_mulai,
    $tanggal_akhir,
    $tanggal_akhir,
    $filter_status,
    $filter_status
);

mysqli_stmt_execute($query_ringkasan);

$hasil_ringkasan = mysqli_stmt_get_result($query_ringkasan);
$data_ringkasan = mysqli_fetch_assoc($hasil_ringkasan);

$total_transaksi = $data_ringkasan["total_transaksi"];
$total_pendapatan = $data_ringkasan["total_pendapatan"];

// Mengambil seluruh transaksi sesuai filter
$query = mysqli_prepare(
    $koneksi,
    "SELECT *
     FROM pesanan
     WHERE
        (? = '' OR DATE(created_at) >= ?)
        AND
        (? = '' OR DATE(created_at) <= ?)
        AND
        (? = '' OR status = ?)
     ORDER BY created_at DESC"
);

mysqli_stmt_bind_param(
    $query,
    "ssssss",
    $tanggal_mulai,
    $tanggal_mulai,
    $tanggal_akhir,
    $tanggal_akhir,
    $filter_status,
    $filter_status
);

mysqli_stmt_execute($query);

$hasil = mysqli_stmt_get_result($query);
?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Laporan Transaksi - LevelUp Gaming</title>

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

        /* RINGKASAN */

        .summary-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
            gap: 18px;
            margin-bottom: 30px;
        }

        .summary-card {
            background: #19212e;
            border: 1px solid #2b3748;
            border-radius: 10px;
            padding: 22px;
        }

        .summary-card p {
            color: #aab4c3;
            font-size: 13px;
            margin-bottom: 12px;
        }

        .summary-card h2 {
            font-size: 25px;
            color: #00d084;
            overflow-wrap: anywhere;
        }

        /* FILTER */

        .filter-section {
            background: #19212e;
            border: 1px solid #2b3748;
            border-radius: 10px;
            padding: 22px;
            margin-bottom: 25px;
        }

        .filter-section h3 {
            font-size: 17px;
            margin-bottom: 18px;
        }

        .filter-form {
            display: flex;
            flex-wrap: wrap;
            align-items: end;
            gap: 15px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .form-group label {
            color: #aab4c3;
            font-size: 12px;
        }

        .form-group input,
        .form-group select {
            background: #101722;
            color: #fff;
            border: 1px solid #374356;
            border-radius: 6px;
            padding: 11px;
            font-size: 13px;
            min-width: 170px;
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #00d084;
        }

        .btn {
            display: inline-block;
            padding: 11px 15px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 13px;
            font-weight: bold;
            border: none;
            cursor: pointer;
        }

        .btn-filter {
            background: #00d084;
            color: #10131a;
        }

        .btn-reset {
            background: #354154;
            color: #fff;
        }

        .btn-print {
            background: #eabf43;
            color: #171717;
        }

        .btn-detail {
            background: #203b35;
            color: #00d084;
        }

        .btn:hover {
            opacity: 0.85;
        }

        /* TABEL */

        .product-section {
            background: #19212e;
            border: 1px solid #2b3748;
            border-radius: 10px;
            overflow: hidden;
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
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

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 900px;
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
        }

        td {
            color: #d4dae3;
        }

        tr:hover td {
            background: #202a39;
        }

        .status {
            display: inline-block;
            padding: 6px 9px;
            border-radius: 5px;
            font-size: 11px;
            font-weight: bold;
            background: #303b4c;
            color: #d4dae3;
        }

        .status-selesai {
            background: #203b35;
            color: #00d084;
        }

        .status-batal {
            background: #492b32;
            color: #ff8585;
        }

        .status-menunggu {
            background: #493d27;
            color: #f1c66a;
        }

        .kosong {
            text-align: center;
            padding: 35px;
            color: #929cac;
        }

        .footer {
            color: #687386;
            text-align: center;
            font-size: 12px;
            padding: 25px 0 5px;
        }

        /* CETAK LAPORAN */

        @media print {

            body {
                background: white;
                color: black;
            }

            .sidebar,
            .topbar,
            .filter-section,
            .aksi,
            .footer {
                display: none !important;
            }

            .layout {
                display: block;
            }

            .main-content {
                padding: 0;
            }

            .page-title p,
            .summary-card p,
            td {
                color: black;
            }

            .summary-card,
            .product-section {
                background: white;
                border: 1px solid #ccc;
            }

            .summary-card h2 {
                color: black;
            }

            th {
                background: #eee;
                color: black;
            }

            td, th {
                border: 1px solid #ccc;
            }

            .status {
                background: white;
                color: black;
            }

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

            .filter-form {
                align-items: stretch;
            }

            .form-group {
                width: 100%;
            }

            .form-group input,
            .form-group select {
                width: 100%;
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

            <a href="produk.php">
                Kelola Produk
            </a>

            <a href="pesanan.php">
                Data Pesanan
            </a>

            <a href="data-user.php">
                Data Pengguna
            </a>

            <a href="laporan.php" class="active">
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

    <!-- KONTEN -->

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

            <h1>Laporan Transaksi</h1>

            <p>
                Pantau transaksi dan pendapatan LevelUp Gaming Store.
            </p>

        </div>

        <!-- RINGKASAN -->

        <div class="summary-container">

            <div class="summary-card">

                <p>Jumlah Transaksi</p>

                <h2>
                    <?php echo $total_transaksi; ?>
                </h2>

            </div>

            <div class="summary-card">

                <p>Total Pendapatan Pesanan Selesai</p>

                <h2>
                    Rp <?php echo number_format($total_pendapatan, 0, ",", "."); ?>
                </h2>

            </div>

        </div>

        <!-- FILTER TRANSAKSI -->

        <section class="filter-section">

            <h3>Filter Laporan</h3>

            <form method="GET" class="filter-form">

                <div class="form-group">

                    <label>Tanggal Mulai</label>

                    <input
                        type="date"
                        name="mulai"
                        value="<?php echo htmlspecialchars($tanggal_mulai); ?>"
                    >

                </div>

                <div class="form-group">

                    <label>Tanggal Akhir</label>

                    <input
                        type="date"
                        name="akhir"
                        value="<?php echo htmlspecialchars($tanggal_akhir); ?>"
                    >

                </div>

                <div class="form-group">

                    <label>Status Pesanan</label>

                    <select name="status">

                        <option value="">Semua Status</option>

                        <?php foreach ($status_valid as $status) { ?>

                            <option
                                value="<?php echo htmlspecialchars($status); ?>"
                                <?php echo ($filter_status == $status) ? "selected" : ""; ?>
                            >
                                <?php echo htmlspecialchars($status); ?>
                            </option>

                        <?php } ?>

                    </select>

                </div>

                <button type="submit" class="btn btn-filter">
                    Tampilkan
                </button>

                <a href="laporan.php" class="btn btn-reset">
                    Reset
                </a>

            </form>

        </section>

        <!-- DAFTAR TRANSAKSI -->

        <section class="product-section">

            <div class="section-header">

                <div>

                    <h3>Daftar Transaksi</h3>

                    <p>
                        Data transaksi berdasarkan filter yang dipilih.
                    </p>

                </div>

                <button
                    type="button"
                    onclick="window.print()"
                    class="btn btn-print"
                >
                    Cetak Laporan
                </button>

            </div>

            <div class="table-wrapper">

                <table>

                    <thead>

                        <tr>
                            <th>No</th>
                            <th>Nomor Pesanan</th>
                            <th>Tanggal</th>
                            <th>Nama Penerima</th>
                            <th>Pembayaran</th>
                            <th>Total Pembayaran</th>
                            <th>Status</th>
                            <th class="aksi">Aksi</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php
                        $no = 1;

                        if (mysqli_num_rows($hasil) > 0) {

                            while ($pesanan = mysqli_fetch_assoc($hasil)) {

                                $status_class = "";

                                if ($pesanan["status"] == "Selesai") {
                                    $status_class = "status-selesai";
                                } elseif ($pesanan["status"] == "Dibatalkan") {
                                    $status_class = "status-batal";
                                } elseif (
                                    $pesanan["status"] == "Menunggu Pembayaran" ||
                                    $pesanan["status"] == "Menunggu Konfirmasi"
                                ) {
                                    $status_class = "status-menunggu";
                                }
                        ?>

                        <tr>

                            <td>
                                <?php echo $no++; ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($pesanan["nomor_pesanan"]); ?>
                            </td>

                            <td>
                                <?php echo date("d-m-Y H:i", strtotime($pesanan["created_at"])); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($pesanan["nama_penerima"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($pesanan["metode_pembayaran"]); ?>
                            </td>

                            <td>
                                Rp <?php echo number_format($pesanan["total_pembayaran"], 0, ",", "."); ?>
                            </td>

                            <td>

                                <span class="status <?php echo $status_class; ?>">
                                    <?php echo htmlspecialchars($pesanan["status"]); ?>
                                </span>

                            </td>

                            <td class="aksi">

                                <a
                                    href="detail-pesanan.php?id=<?php echo $pesanan['id']; ?>"
                                    class="btn btn-detail"
                                >
                                    Detail
                                </a>

                            </td>

                        </tr>

                        <?php
                            }

                        } else {
                        ?>

                        <tr>

                            <td colspan="8" class="kosong">
                                Tidak ada transaksi yang ditemukan.
                            </td>

                        </tr>

                        <?php } ?>

                    </tbody>

                </table>

            </div>

        </section>

        <div class="footer">

            &copy; <?php echo date("Y"); ?> LevelUp Gaming Store. Admin Panel.

        </div>

    </main>

</div>

</body>
</html>
