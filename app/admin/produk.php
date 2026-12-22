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

// Mengambil jumlah produk
$query_jumlah = mysqli_query(
    $koneksi,
    "SELECT COUNT(*) AS total FROM produk"
);

$data_jumlah = mysqli_fetch_assoc($query_jumlah);
$total_produk = $data_jumlah["total"];

// Mengambil jumlah seluruh pesanan
$query_total_pesanan = mysqli_query(
    $koneksi,
    "SELECT COUNT(*) AS total FROM pesanan"
);

$data_total_pesanan = mysqli_fetch_assoc($query_total_pesanan);
$total_pesanan = $data_total_pesanan["total"];

// Menghitung pendapatan dari pesanan yang selesai
$query_pendapatan = mysqli_query(
    $koneksi,
    "SELECT SUM(total_pembayaran) AS total
     FROM pesanan
     WHERE status = 'Selesai'"
);

$data_pendapatan = mysqli_fetch_assoc($query_pendapatan);
$total_pendapatan = $data_pendapatan["total"] ?? 0;

// Mengambil jumlah pesanan yang sedang diproses
$query_diproses = mysqli_query(
    $koneksi,
    "SELECT COUNT(*) AS total
     FROM pesanan
     WHERE status = 'Diproses'"
);

$data_diproses = mysqli_fetch_assoc($query_diproses);
$total_diproses = $data_diproses["total"];

// Menghitung total stok seluruh produk
$query_stok = mysqli_query(
    $koneksi,
    "SELECT COALESCE(SUM(stok), 0) AS total FROM produk"
);

$data_stok = mysqli_fetch_assoc($query_stok);
$total_stok = $data_stok["total"];

// Menyiapkan data grafik 6 bulan terakhir
$nama_bulan = [
    1 => "Januari",
    2 => "Februari",
    3 => "Maret",
    4 => "April",
    5 => "Mei",
    6 => "Juni",
    7 => "Juli",
    8 => "Agustus",
    9 => "September",
    10 => "Oktober",
    11 => "November",
    12 => "Desember"
];

$label_bulan = [];
$data_grafik = [];
$bulan_tersedia = [];

for ($i = 5; $i >= 0; $i--) {

    $tanggal = strtotime(date("Y-m-01") . " -$i months");

    $bulan_key = date("Y-m", $tanggal);
    $bulan_angka = (int) date("n", $tanggal);

    $label_bulan[] = $nama_bulan[$bulan_angka];
    $bulan_tersedia[$bulan_key] = 0;
}

// Mengambil pendapatan setiap bulan dari pesanan selesai
$query_grafik = mysqli_query(
    $koneksi,
    "SELECT
        DATE_FORMAT(created_at, '%Y-%m') AS bulan,
        SUM(total_pembayaran) AS pendapatan
     FROM pesanan
     WHERE status = 'Selesai'
     AND created_at >= DATE_SUB(
        DATE_FORMAT(CURDATE(), '%Y-%m-01'),
        INTERVAL 5 MONTH
     )
     GROUP BY DATE_FORMAT(created_at, '%Y-%m')
     ORDER BY bulan ASC"
);

if ($query_grafik) {

    while ($data = mysqli_fetch_assoc($query_grafik)) {

        $bulan_tersedia[$data["bulan"]] =
            (float) $data["pendapatan"];
    }
}

$data_grafik = array_values($bulan_tersedia);

// Mengambil seluruh data produk
$query = mysqli_query(
    $koneksi,
    "SELECT * FROM produk ORDER BY id DESC"
);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard Admin - LevelUp Gaming</title>

    <!-- Library Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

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
            max-width: none;
            margin-bottom: 0;
        }

        .summary-card p {
            color: #aab4c3;
            font-size: 13px;
            margin-bottom: 12px;
        }

        .summary-card h2 {
            font-size: 26px;
            color: #00d084;
            overflow-wrap: anywhere;
        }

        /* GRAFIK PENJUALAN */
        .chart-section {
            background: #19212e;
            border: 1px solid #2b3748;
            border-radius: 10px;
            padding: 22px;
            margin-bottom: 30px;
        }

        .chart-header {
            margin-bottom: 22px;
        }

        .chart-header h3 {
            font-size: 17px;
            margin-bottom: 7px;
        }

        .chart-header p {
            color: #929cac;
            font-size: 12px;
        }

        .chart-wrapper {
            position: relative;
            width: 100%;
            height: 300px;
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

        .btn-edit {
            background: #eabf43;
            color: #171717;
        }

        .btn-delete {
            background: #d94b4b;
            color: white;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 750px;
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

        td img {
            width: 65px;
            height: 55px;
            object-fit: cover;
            border-radius: 6px;
        }

        .aksi {
            display: flex;
            gap: 7px;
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

            .chart-wrapper {
                height: 250px;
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
            <a href="produk.php" class="active">
                Kelola Produk
            </a>

            <a href="pesanan.php">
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

            <h1>Kelola Produk</h1>

            <p>
                Atur dan pantau seluruh produk LevelUp Gaming Store.
            </p>

        </div>

        <!-- RINGKASAN -->
        <div class="summary-container">

            <div class="summary-card">
                <p>Total Produk Tersimpan</p>

                <h2>
                    <?php echo $total_produk; ?>
                </h2>
            </div>

            <div class="summary-card">
                <p>Total Pesanan</p>

                <h2>
                    <?php echo $total_pesanan; ?>
                </h2>
            </div>

            <div class="summary-card">
                <p>Total Pendapatan</p>

                <h2>
                    Rp <?php echo number_format($total_pendapatan, 0, ",", "."); ?>
                </h2>
            </div>

            <div class="summary-card">
                <p>Pesanan Diproses</p>

                <h2>
                    <?php echo $total_diproses; ?>
                </h2>
            </div>

            <div class="summary-card">
                <p>Total Stok Produk</p>

                <h2>
                    <?php echo $total_stok; ?>
                </h2>
            </div>

        </div>

        <!-- GRAFIK PENJUALAN -->
        <section class="chart-section">

            <div class="chart-header">

                <h3>Grafik Penjualan</h3>

                <p>
                    Pendapatan dari pesanan selesai selama 6 bulan terakhir.
                </p>

            </div>

            <div class="chart-wrapper">

                <canvas id="grafikPenjualan"></canvas>

            </div>

        </section>

        <!-- DAFTAR PRODUK -->
        <section class="product-section">

            <div class="section-header">

                <div>
                    <h3>Daftar Produk</h3>

                    <p>
                        Seluruh produk yang tersimpan dalam database.
                    </p>
                </div>

                <a href="input-produk.php" class="btn btn-add">
                    + Tambah Produk
                </a>

            </div>

            <div class="table-wrapper">

                <table>

                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Gambar</th>
                            <th>Nama Produk</th>
                            <th>Kategori</th>
                            <th>Harga</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php
                        $no = 1;

                        if (mysqli_num_rows($query) > 0) {
                            while ($produk = mysqli_fetch_assoc($query)) {
                        ?>

                        <tr>

                            <td>
                                <?php echo $no++; ?>
                            </td>

                            <td>
                                <?php
                                $gambar = $produk["gambar"];

                                if (!empty($gambar)) {
                                    if (strpos($gambar, "uploads/") === 0) {
                                        $alamat_gambar = "../" . $gambar;
                                    } else {
                                        $alamat_gambar = "../gambar/" . $gambar;
                                    }
                                } else {
                                    $alamat_gambar = "";
                                }
                                ?>

                                <?php if ($alamat_gambar != "") { ?>

                                    <img
                                        src="<?php echo htmlspecialchars($alamat_gambar); ?>"
                                        alt="Gambar produk"
                                    >

                                <?php } else { ?>

                                    Tidak ada gambar

                                <?php } ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($produk["nama_produk"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($produk["kategori"]); ?>
                            </td>

                            <td>
                                Rp <?php echo number_format($produk["harga"], 0, ",", "."); ?>
                            </td>

                            <td>

                                <div class="aksi">

                                    <a
                                        href="edit-produk.php?id=<?php echo $produk['id']; ?>"
                                        class="btn btn-edit"
                                    >
                                        Edit
                                    </a>

                                    <a
                                        href="hapus-produk.php?id=<?php echo $produk['id']; ?>"
                                        class="btn btn-delete"
                                    >
                                        Hapus
                                    </a>

                                </div>

                            </td>

                        </tr>

                        <?php
                            }
                        } else {
                        ?>

                        <tr>
                            <td colspan="6" class="kosong">
                                Belum ada produk yang ditambahkan.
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

<!-- SCRIPT GRAFIK -->
<script>

const labelBulan = <?php echo json_encode($label_bulan); ?>;
const dataPendapatan = <?php echo json_encode($data_grafik); ?>;

const ctx = document.getElementById('grafikPenjualan');

new Chart(ctx, {
    type: 'line',

    data: {
        labels: labelBulan,

        datasets: [{
            label: 'Pendapatan',

            data: dataPendapatan,

            borderColor: '#00d084',
            backgroundColor: 'rgba(0, 208, 132, 0.12)',

            borderWidth: 3,

            pointBackgroundColor: '#00d084',
            pointBorderColor: '#ffffff',
            pointRadius: 5,
            pointHoverRadius: 7,

            fill: true,
            tension: 0.35
        }]
    },

    options: {
        responsive: true,
        maintainAspectRatio: false,

        plugins: {
            legend: {
                labels: {
                    color: '#d4dae3'
                }
            },

            tooltip: {
                callbacks: {
                    label: function(context) {
                        return 'Pendapatan: Rp ' +
                            new Intl.NumberFormat('id-ID').format(context.raw);
                    }
                }
            }
        },

        scales: {
            x: {
                ticks: {
                    color: '#aab4c3'
                },

                grid: {
                    color: 'rgba(255,255,255,0.05)'
                }
            },

            y: {
                beginAtZero: true,

                ticks: {
                    color: '#aab4c3',

                    callback: function(value) {
                        return 'Rp ' +
                            new Intl.NumberFormat('id-ID', {
                                notation: 'compact'
                            }).format(value);
                    }
                },

                grid: {
                    color: 'rgba(255,255,255,0.08)'
                }
            }
        }
    }
});

</script>

</body>
</html>
