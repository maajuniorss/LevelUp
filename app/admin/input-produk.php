<?php
session_start();
include '../koneksi.php';
require_once '../csrf.php';

// Memastikan hanya admin yang bisa mengakses
if (
    !isset($_SESSION["login"]) ||
    !isset($_SESSION["role"]) ||
    $_SESSION["role"] != "admin"
) {
    header("Location: ../login/login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && !csrf_validate($_POST["csrf_token"] ?? "")) {
    http_response_code(403);
    exit("Permintaan tidak valid. Muat ulang halaman lalu coba lagi.");
}

$pesan = "";

// Proses tambah produk
if (isset($_POST["simpan"])) {

    $nama_produk = trim($_POST["nama_produk"]);
    $kategori = trim($_POST["kategori"]);
    $harga = $_POST["harga"];
    $stok = filter_var($_POST["stok"] ?? "", FILTER_VALIDATE_INT, ["options" => ["min_range" => 0]]);
    $deskripsi = trim($_POST["deskripsi"]);

    if (
        $nama_produk == "" ||
        $kategori == "" ||
        $harga == "" ||
        $deskripsi == ""
    ) {
        $pesan = "Semua data produk wajib diisi.";
    } elseif (!is_numeric($harga) || $harga < 0) {
        $pesan = "Harga harus berupa angka yang valid.";
    } elseif ($stok === false) {
        $pesan = "Stok harus berupa angka bulat 0 atau lebih.";
    } elseif (
        !isset($_FILES["gambar"]) ||
        $_FILES["gambar"]["error"] != 0
    ) {
        $pesan = "Silakan pilih gambar produk.";
    } elseif ($_FILES["gambar"]["size"] > 2 * 1024 * 1024) {
        $pesan = "Ukuran gambar maksimal 2 MB.";
    } else {

        $info_gambar = getimagesize($_FILES["gambar"]["tmp_name"]);

        if ($info_gambar === false) {
            $pesan = "File yang diunggah bukan gambar.";
        } else {

            $mime = $info_gambar["mime"];

            $daftar_tipe = [
                "image/jpeg" => "jpg",
                "image/png" => "png",
                "image/webp" => "webp"
            ];

            if (!isset($daftar_tipe[$mime])) {
                $pesan = "Format gambar harus JPG, PNG, atau WEBP.";
            } else {

                $nama_file = uniqid("produk_", true) . "." . $daftar_tipe[$mime];
                $gambar = "uploads/produk/" . $nama_file;

                if (simpan_file($gambar, $mime, $_FILES["gambar"]["tmp_name"])) {

                    $query = mysqli_prepare(
                        $koneksi,
                        "INSERT INTO produk
                        (nama_produk, kategori, harga, stok, deskripsi, gambar)
                        VALUES (?, ?, ?, ?, ?, ?)"
                    );

                    mysqli_stmt_bind_param(
                        $query,
                        "ssdiss",
                        $nama_produk,
                        $kategori,
                        $harga,
                        $stok,
                        $deskripsi,
                        $gambar
                    );

                    if (mysqli_stmt_execute($query)) {
                        mysqli_stmt_close($query);

                        header("Location: produk.php?status=tambah");
                        exit;
                    } else {
                        mysqli_stmt_close($query);
                        hapus_file($gambar);
                        $pesan = "Produk gagal disimpan ke database.";
                    }

                } else {
                    $pesan = "Gambar gagal diunggah.";
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Tambah Produk - LevelUp Gaming</title>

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

        /* KONTEN */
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
            line-height: 1.6;
        }

        /* FORM */
        .form-card {
            max-width: 850px;
            background: #19212e;
            border: 1px solid #2b3748;
            border-radius: 10px;
            overflow: hidden;
        }

        .form-header {
            padding: 22px 25px;
            border-bottom: 1px solid #303b4c;
        }

        .form-header h3 {
            font-size: 17px;
            margin-bottom: 7px;
        }

        .form-header p {
            color: #929cac;
            font-size: 12px;
        }

        .form-body {
            padding: 25px;
        }

        .form-group {
            margin-bottom: 21px;
        }

        label {
            display: block;
            font-size: 13px;
            font-weight: bold;
            margin-bottom: 9px;
            color: #dce2eb;
        }

        .required {
            color: #00d084;
        }

        input,
        select,
        textarea {
            width: 100%;
            padding: 13px 14px;
            background: #111925;
            color: white;
            border: 1px solid #354154;
            border-radius: 6px;
            font-family: Arial, sans-serif;
            font-size: 13px;
            outline: none;
        }

        input:focus,
        select:focus,
        textarea:focus {
            border-color: #00d084;
        }

        select option {
            background: #19212e;
            color: white;
        }

        textarea {
            min-height: 125px;
            resize: vertical;
            line-height: 1.5;
        }

        input[type="file"] {
            padding: 11px;
        }

        input[type="file"]::file-selector-button {
            background: #29394b;
            color: white;
            border: none;
            padding: 8px 12px;
            border-radius: 4px;
            margin-right: 12px;
            cursor: pointer;
        }

        .form-hint {
            color: #8995a6;
            font-size: 11px;
            margin-top: 8px;
            line-height: 1.5;
        }

        .pesan {
            padding: 13px 15px;
            background: #522d32;
            color: #ffb8b8;
            border: 1px solid #754047;
            border-radius: 6px;
            margin-bottom: 22px;
            font-size: 13px;
        }

        .form-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            padding-top: 8px;
        }

        .btn {
            display: inline-block;
            padding: 12px 18px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 13px;
            font-weight: bold;
            border: none;
            cursor: pointer;
        }

        .btn-save {
            background: #00d084;
            color: #10131a;
        }

        .btn-save:hover {
            background: #00b875;
        }

        .btn-back {
            background: #354154;
            color: white;
        }

        .btn-back:hover {
            background: #45536a;
        }

        .footer {
            color: #687386;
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

            .page-title h1 {
                font-size: 23px;
            }

            .form-body {
                padding: 18px;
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

    <!-- KONTEN UTAMA -->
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

            <h1>Tambah Produk</h1>

            <p>
                Masukkan informasi produk baru untuk ditampilkan
                di katalog LevelUp Gaming Store.
            </p>

        </div>

        <section class="form-card">

            <div class="form-header">

                <h3>Informasi Produk</h3>

                <p>
                    Lengkapi seluruh informasi produk sebelum menyimpannya.
                </p>

            </div>

            <div class="form-body">

                <?php if ($pesan != "") { ?>

                    <div class="pesan">
                        <?php echo htmlspecialchars($pesan); ?>
                    </div>

                <?php } ?>

                <form method="POST" action="" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">

                    <div class="form-group">

                        <label>
                            Nama Produk <span class="required">*</span>
                        </label>

                        <input
                            type="text"
                            name="nama_produk"
                            placeholder="Contoh: PlayStation 5 Slim"
                            value="<?php echo isset($_POST['nama_produk']) ? htmlspecialchars($_POST['nama_produk']) : ''; ?>"
                            required
                        >

                    </div>

                    <div class="form-group">

                        <label>
                            Kategori <span class="required">*</span>
                        </label>

                        <select name="kategori" required>

                            <option value="">-- Pilih Kategori --</option>

                            <?php
                            $kategori_pilihan = [
                                "Console",
                                "Game",
                                "Aksesori",
                                "Merchandise"
                            ];

                            foreach ($kategori_pilihan as $pilihan) {
                                $terpilih = (
                                    isset($_POST["kategori"]) &&
                                    $_POST["kategori"] == $pilihan
                                ) ? "selected" : "";

                                echo '<option value="' . htmlspecialchars($pilihan) . '" ' . $terpilih . '>' . htmlspecialchars($pilihan) . '</option>';
                            }
                            ?>

                        </select>

                    </div>

                    <div class="form-group">

                        <label>
                            Harga Produk (Rp) <span class="required">*</span>
                        </label>

                        <input
                            type="number"
                            name="harga"
                            min="0"
                            step="1"
                            placeholder="Contoh: 7299000"
                            value="<?php echo isset($_POST['harga']) ? htmlspecialchars($_POST['harga']) : ''; ?>"
                            required
                        >

                        <p class="form-hint">
                            Masukkan harga dalam angka tanpa titik atau simbol Rupiah.
                        </p>

                    </div>

                    <div class="form-group">

                        <label>
                            Stok <span class="required">*</span>
                        </label>

                        <input
                            type="number"
                            name="stok"
                            min="0"
                            step="1"
                            placeholder="Contoh: 10"
                            value="<?php echo isset($_POST['stok']) ? htmlspecialchars($_POST['stok']) : ''; ?>"
                            required
                        >

                    </div>

                    <div class="form-group">

                        <label>
                            Deskripsi Produk <span class="required">*</span>
                        </label>

                        <textarea
                            name="deskripsi"
                            placeholder="Tuliskan deskripsi dan informasi produk..."
                            required
                        ><?php echo isset($_POST['deskripsi']) ? htmlspecialchars($_POST['deskripsi']) : ''; ?></textarea>

                    </div>

                    <div class="form-group">

                        <label>
                            Gambar Produk <span class="required">*</span>
                        </label>

                        <input
                            type="file"
                            name="gambar"
                            accept=".jpg,.jpeg,.png,.webp"
                            required
                        >

                        <p class="form-hint">
                            Format yang diperbolehkan: JPG, PNG, WEBP.
                            Ukuran maksimal 2 MB.
                        </p>

                    </div>

                    <div class="form-actions">

                        <button
                            type="submit"
                            name="simpan"
                            class="btn btn-save"
                        >
                            Simpan Produk
                        </button>

                        <a href="produk.php" class="btn btn-back">
                            Kembali
                        </a>

                    </div>

                </form>

            </div>

        </section>

        <div class="footer">
            &copy; <?php echo date("Y"); ?> LevelUp Gaming Store. Admin Panel.
        </div>

    </main>

</div>

</body>
</html>
