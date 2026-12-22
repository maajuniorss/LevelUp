<?php
session_start();
include '../koneksi.php';

// Memastikan hanya admin yang bisa mengakses
if (
    !isset($_SESSION["login"]) ||
    !isset($_SESSION["id"]) ||
    !isset($_SESSION["role"]) ||
    $_SESSION["role"] != "admin"
) {
    header("Location: ../login/login.php");
    exit;
}

// Mengambil ID pesanan
$pesanan_id = isset($_GET["id"]) ? (int) $_GET["id"] : 0;

if ($pesanan_id <= 0) {
    header("Location: pesanan.php");
    exit;
}

// Mengambil informasi pesanan
$query = mysqli_prepare(
    $koneksi,
    "SELECT * FROM pesanan WHERE id = ?"
);

mysqli_stmt_bind_param($query, "i", $pesanan_id);
mysqli_stmt_execute($query);

$hasil = mysqli_stmt_get_result($query);
$pesanan = mysqli_fetch_assoc($hasil);

if (!$pesanan) {
    header("Location: pesanan.php");
    exit;
}

// Mengambil detail produk pesanan
$query_detail = mysqli_prepare(
    $koneksi,
    "SELECT * FROM detail_pesanan
     WHERE pesanan_id = ?
     ORDER BY id ASC"
);

mysqli_stmt_bind_param($query_detail, "i", $pesanan_id);
mysqli_stmt_execute($query_detail);

$hasil_detail = mysqli_stmt_get_result($query_detail);

// Membuat nomor invoice
$nomor_invoice = "INV-" . $pesanan["nomor_pesanan"];
?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        Invoice <?php echo htmlspecialchars($nomor_invoice); ?>
    </title>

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
            padding: 35px 15px;
        }

        .container {
            max-width: 850px;
            margin: auto;
        }

        .invoice {
            background: #19212e;
            border: 1px solid #303b4c;
            border-radius: 10px;
            padding: 40px;
        }

        /* HEADER INVOICE */

        .invoice-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 20px;
            padding-bottom: 25px;
            border-bottom: 2px solid #00d084;
        }

        .brand {
            color: #00d084;
            font-size: 28px;
            font-weight: bold;
            margin-bottom: 8px;
        }

        .brand-info {
            color: #aab4c3;
            font-size: 12px;
            line-height: 1.7;
        }

        .invoice-title {
            text-align: right;
        }

        .invoice-title h1 {
            font-size: 25px;
            margin-bottom: 10px;
        }

        .invoice-title p {
            color: #00d084;
            font-size: 13px;
            font-weight: bold;
            overflow-wrap: anywhere;
        }

        /* INFORMASI INVOICE */

        .invoice-info {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 25px;
            padding: 25px 0;
        }

        .info-box h3 {
            color: #00d084;
            font-size: 14px;
            margin-bottom: 12px;
        }

        .info-box p {
            color: #c5ccd7;
            font-size: 13px;
            line-height: 1.8;
            overflow-wrap: anywhere;
        }

        .info-box strong {
            color: white;
        }

        /* TABEL PRODUK */

        .section-title {
            font-size: 16px;
            margin: 15px 0;
            color: #00d084;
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
            border-bottom: 1px solid #303b4c;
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
            text-align: right;
        }

        /* TOTAL PEMBAYARAN */

        .rincian {
            max-width: 350px;
            margin-left: auto;
            margin-top: 25px;
        }

        .rincian-baris {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            margin-bottom: 13px;
            color: #c5ccd7;
            font-size: 13px;
        }

        .total {
            border-top: 1px solid #3b4658;
            padding-top: 17px;
            margin-top: 15px;
            color: #00d084;
            font-size: 18px;
            font-weight: bold;
        }

        /* INFORMASI PEMBAYARAN */

        .payment-info {
            margin-top: 35px;
            padding: 20px;
            background: #202a39;
            border-radius: 8px;
        }

        .payment-info h3 {
            color: #00d084;
            font-size: 15px;
            margin-bottom: 15px;
        }

        .payment-row {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            margin-bottom: 10px;
            font-size: 13px;
        }

        .payment-row span {
            color: #aab4c3;
        }

        .payment-row strong {
            text-align: right;
            overflow-wrap: anywhere;
        }

        .catatan {
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid #3b4658;
            font-size: 13px;
            line-height: 1.7;
        }

        .catatan p {
            color: #aab4c3;
            margin-bottom: 5px;
        }

        /* FOOTER */

        .invoice-footer {
            text-align: center;
            margin-top: 35px;
            padding-top: 20px;
            border-top: 1px solid #303b4c;
        }

        .invoice-footer h3 {
            color: #00d084;
            font-size: 16px;
            margin-bottom: 8px;
        }

        .invoice-footer p {
            color: #929cac;
            font-size: 12px;
        }

        /* TOMBOL */

        .actions {
            display: flex;
            justify-content: center;
            gap: 12px;
            margin-top: 25px;
            flex-wrap: wrap;
        }

        .btn {
            display: inline-block;
            padding: 12px 20px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 13px;
            font-weight: bold;
            border: none;
            cursor: pointer;
        }

        .btn-print {
            background: #00d084;
            color: #10131a;
        }

        .btn-back {
            background: #303847;
            color: white;
        }

        .btn:hover {
            opacity: 0.85;
        }

        /* RESPONSIVE */

        @media (max-width: 600px) {

            .invoice {
                padding: 22px 15px;
            }

            .invoice-header {
                flex-direction: column;
            }

            .invoice-title {
                text-align: left;
            }

            .invoice-info {
                grid-template-columns: 1fr;
                gap: 18px;
            }

            .brand {
                font-size: 24px;
            }

            .invoice-title h1 {
                font-size: 22px;
            }

        }

        /* MODE CETAK */

        @media print {

            @page {
                size: A4;
                margin: 15mm;
            }

            body {
                background: white;
                color: black;
                padding: 0;
            }

            .container {
                max-width: 100%;
            }

            .invoice {
                background: white;
                color: black;
                border: none;
                border-radius: 0;
                padding: 0;
            }

            .brand,
            .invoice-title p,
            .info-box h3,
            .section-title,
            th,
            .total,
            .payment-info h3,
            .invoice-footer h3 {
                color: #087e54;
            }

            .brand-info,
            .info-box p,
            td,
            .rincian-baris,
            .payment-row span,
            .invoice-footer p,
            .catatan p {
                color: #333;
            }

            .info-box strong,
            .payment-row strong {
                color: black;
            }

            th {
                background: #e9f5ef;
            }

            td, th {
                border-bottom: 1px solid #ccc;
            }

            .payment-info {
                background: #f2f5f3;
                border: 1px solid #ddd;
            }

            .catatan {
                border-top: 1px solid #ccc;
            }

            .invoice-header {
                border-bottom: 2px solid #087e54;
            }

            .invoice-footer {
                border-top: 1px solid #ccc;
            }

            .actions {
                display: none !important;
            }

        }

    </style>

</head>

<body>

<div class="container">

    <div class="invoice">

        <!-- HEADER -->

        <div class="invoice-header">

            <div>

                <div class="brand">
                    LEVELUP.
                </div>

                <p class="brand-info">
                    Gaming Store<br>
                    Invoice Transaksi Pembelian
                </p>

            </div>

            <div class="invoice-title">

                <h1>INVOICE</h1>

                <p>
                    <?php echo htmlspecialchars($nomor_invoice); ?>
                </p>

            </div>

        </div>

        <!-- INFORMASI INVOICE -->

        <div class="invoice-info">

            <div class="info-box">

                <h3>DITERBITKAN KEPADA</h3>

                <p>
                    <strong>
                        <?php echo htmlspecialchars($pesanan["nama_penerima"]); ?>
                    </strong>
                    <br>

                    <?php echo htmlspecialchars($pesanan["no_hp"]); ?>
                    <br>

                    <?php echo nl2br(htmlspecialchars($pesanan["alamat_lengkap"])); ?>
                    <br>

                    <?php echo htmlspecialchars(
                        $pesanan["kecamatan"] . ", " .
                        $pesanan["kota_kabupaten"] . ", " .
                        $pesanan["provinsi"] . " " .
                        $pesanan["kode_pos"]
                    ); ?>

                </p>

            </div>

            <div class="info-box">

                <h3>INFORMASI INVOICE</h3>

                <p>
                    Nomor Pesanan:
                    <strong>
                        <?php echo htmlspecialchars($pesanan["nomor_pesanan"]); ?>
                    </strong>
                    <br>

                    Tanggal:
                    <strong>
                        <?php echo date(
                            "d-m-Y H:i",
                            strtotime($pesanan["created_at"])
                        ); ?>
                    </strong>
                    <br>

                    Metode Pembayaran:
                    <strong>
                        <?php echo htmlspecialchars($pesanan["metode_pembayaran"]); ?>
                    </strong>
                    <br>

                    Status:
                    <strong>
                        <?php echo htmlspecialchars($pesanan["status"]); ?>
                    </strong>
                </p>

            </div>

        </div>

        <!-- DAFTAR PRODUK -->

        <h2 class="section-title">
            Rincian Pembelian
        </h2>

        <div class="table-wrapper">

            <table>

                <thead>

                    <tr>
                        <th>No</th>
                        <th>Nama Produk</th>
                        <th class="angka">Harga</th>
                        <th class="angka">Jumlah</th>
                        <th class="angka">Subtotal</th>
                    </tr>

                </thead>

                <tbody>

                    <?php
                    $no = 1;

                    while ($item = mysqli_fetch_assoc($hasil_detail)) {
                    ?>

                    <tr>

                        <td>
                            <?php echo $no++; ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($item["nama_produk"]); ?>
                        </td>

                        <td class="angka">
                            Rp <?php echo number_format(
                                $item["harga"], 0, ",", "."
                            ); ?>
                        </td>

                        <td class="angka">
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

        <!-- TOTAL -->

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

            <div class="rincian-baris total">

                <span>Total Pembayaran</span>

                <strong>
                    Rp <?php echo number_format(
                        $pesanan["total_pembayaran"], 0, ",", "."
                    ); ?>
                </strong>

            </div>

        </div>

        <!-- INFORMASI PEMBAYARAN -->

        <div class="payment-info">

            <h3>Informasi Transaksi</h3>

            <div class="payment-row">

                <span>Metode Pengiriman</span>

                <strong>
                    <?php echo htmlspecialchars($pesanan["metode_pengiriman"]); ?>
                </strong>

            </div>

            <div class="payment-row">

                <span>Metode Pembayaran</span>

                <strong>
                    <?php echo htmlspecialchars($pesanan["metode_pembayaran"]); ?>
                </strong>

            </div>

            <div class="payment-row">

                <span>Status Pesanan</span>

                <strong>
                    <?php echo htmlspecialchars($pesanan["status"]); ?>
                </strong>

            </div>

            <div class="catatan">

                <p>Catatan Pembeli</p>

                <?php
                echo $pesanan["catatan"] != ""
                    ? nl2br(htmlspecialchars($pesanan["catatan"]))
                    : "-";
                ?>

            </div>

        </div>

        <!-- FOOTER -->

        <div class="invoice-footer">

            <h3>Terima Kasih Telah Berbelanja!</h3>

            <p>
                LEVELUP. Gaming Store
            </p>

            <p>
                Simpan invoice ini sebagai bukti transaksi pembelian.
            </p>

        </div>

    </div>

    <!-- TOMBOL -->

    <div class="actions">

        <a
            href="detail-pesanan.php?id=<?php echo (int) $pesanan["id"]; ?>"
            class="btn btn-back"
        >
            Kembali
        </a>

        <button
            type="button"
            onclick="window.print()"
            class="btn btn-print"
        >
            Cetak Invoice
        </button>

    </div>

</div>

</body>
</html>
