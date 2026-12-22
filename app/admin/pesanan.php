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

// Menghitung seluruh pesanan
$query_total = mysqli_query(
    $koneksi,
    "SELECT COUNT(*) AS total FROM pesanan"
);
$data_total = mysqli_fetch_assoc($query_total);
$total_pesanan = $data_total["total"];

// Menghitung pesanan yang masih menunggu
$query_menunggu = mysqli_query(
    $koneksi,
    "SELECT COUNT(*) AS total
     FROM pesanan
     WHERE status IN (
        'Menunggu Pembayaran',
        'Menunggu Konfirmasi'
     )"
);
$data_menunggu = mysqli_fetch_assoc($query_menunggu);
$total_menunggu = $data_menunggu["total"];

// Mengambil input pencarian dan filter
$cari = trim($_GET["cari"] ?? "");
$filter_status = $_GET["status"] ?? "";

// Daftar status pesanan
$daftar_status = [
    "Menunggu Pembayaran",
    "Menunggu Konfirmasi",
    "Diproses",
    "Dikirim",
    "Selesai",
    "Dibatalkan"
];

// Memastikan status filter valid
if (!in_array($filter_status, $daftar_status, true)) {
    $filter_status = "";
}

// Mengambil data pesanan berdasarkan pencarian dan filter
$query = mysqli_prepare(
    $koneksi,
    "SELECT * FROM pesanan
     WHERE (
        ? = ''
        OR nomor_pesanan LIKE CONCAT('%', ?, '%')
        OR nama_penerima LIKE CONCAT('%', ?, '%')
     )
     AND (
        ? = ''
        OR status = ?
     )
     ORDER BY created_at DESC"
);

mysqli_stmt_bind_param(
    $query,
    "sssss",
    $cari,
    $cari,
    $cari,
    $filter_status,
    $filter_status
);

mysqli_stmt_execute($query);
$data_pesanan = mysqli_stmt_get_result($query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Data Pesanan - LevelUp Gaming</title>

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
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
            margin-bottom: 30px;
        }

        .summary-card {
            background: #19212e;
            border: 1px solid #2b3748;
            border-radius: 10px;
            padding: 22px;
            width: 100%;
            max-width: 320px;
        }

        .summary-card p {
            color: #aab4c3;
            font-size: 13px;
            margin-bottom: 12px;
        }

        .summary-card h2 {
            font-size: 30px;
            color: #00d084;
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

        /* PENCARIAN DAN FILTER */
        .filter-form {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            padding: 20px;
            border-bottom: 1px solid #303b4c;
        }

        .filter-form input,
        .filter-form select {
            padding: 10px 12px;
            background: #10131a;
            border: 1px solid #303b4c;
            border-radius: 6px;
            color: #fff;
            font-size: 13px;
            outline: none;
        }

        .filter-form input {
            flex: 1;
            min-width: 200px;
        }

        .filter-form select {
            min-width: 190px;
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

        .btn-add {
            background: #00d084;
            color: #10131a;
        }

        .btn-add:hover {
            background: #00b875;
        }

        .btn-reset {
            background: #344454;
            color: white;
        }

        .btn-reset:hover {
            background: #43566a;
        }

        .btn-detail {
            background: #00d084;
            color: #10131a;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 850px;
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
            padding: 6px 10px;
            border-radius: 5px;
            background: #303b4c;
            color: #d4dae3;
            font-size: 12px;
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

            .summary-card {
                max-width: 100%;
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

            <a href="pesanan.php" class="active">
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

            <h1>Data Pesanan</h1>

            <p>
                Kelola dan pantau seluruh pesanan pelanggan LevelUp Gaming Store.
            </p>

        </div>

        <!-- RINGKASAN -->
        <div class="summary-container">

            <div class="summary-card">

                <p>Total Pesanan</p>

                <h2>
                    <?php echo $total_pesanan; ?>
                </h2>

            </div>

            <div class="summary-card">

                <p>Pesanan Menunggu</p>

                <h2>
                    <?php echo $total_menunggu; ?>
                </h2>

            </div>

        </div>

        <!-- DAFTAR PESANAN -->
        <section class="product-section">

            <div class="section-header">

                <div>
                    <h3>Daftar Pesanan</h3>

                    <p>
                        Seluruh pesanan yang tersimpan dalam database.
                    </p>
                </div>

            </div>

            <!-- PENCARIAN DAN FILTER -->
            <form method="GET" action="pesanan.php" class="filter-form">

                <input
                    type="text"
                    name="cari"
                    placeholder="Cari nomor pesanan atau nama penerima..."
                    value="<?php echo htmlspecialchars($cari); ?>"
                >

                <select name="status">

                    <option value="">Semua Status</option>

                    <?php foreach ($daftar_status as $status) { ?>

                        <option
                            value="<?php echo htmlspecialchars($status); ?>"
                            <?php echo ($filter_status === $status) ? "selected" : ""; ?>
                        >
                            <?php echo htmlspecialchars($status); ?>
                        </option>

                    <?php } ?>

                </select>

                <button type="submit" class="btn btn-add">
                    Cari
                </button>

                <a href="pesanan.php" class="btn btn-reset">
                    Reset
                </a>

            </form>

            <div class="table-wrapper">

                <table>

                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nomor Pesanan</th>
                            <th>Nama Penerima</th>
                            <th>Tanggal</th>
                            <th>Pembayaran</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Detail</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php
                        $no = 1;

                        if (mysqli_num_rows($data_pesanan) > 0) {
                            while ($pesanan = mysqli_fetch_assoc($data_pesanan)) {
                        ?>

                        <tr>

                            <td>
                                <?php echo $no++; ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($pesanan["nomor_pesanan"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($pesanan["nama_penerima"]); ?>
                            </td>

                            <td>
                                <?php echo date("d-m-Y", strtotime($pesanan["created_at"])); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($pesanan["metode_pembayaran"]); ?>
                            </td>

                            <td>
                                Rp <?php echo number_format($pesanan["total_pembayaran"], 0, ",", "."); ?>
                            </td>

                            <td>
                                <span class="status">
                                    <?php echo htmlspecialchars($pesanan["status"]); ?>
                                </span>
                            </td>

                            <td>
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
                                Pesanan tidak ditemukan.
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
