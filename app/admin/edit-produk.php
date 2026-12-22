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

// Ambil ID produk
if (!isset($_GET["id"]) || !is_numeric($_GET["id"])) {
    header("Location: produk.php");
    exit;
}

$id = (int) $_GET["id"];

// Ambil data produk
$query = mysqli_prepare(
    $koneksi,
    "SELECT * FROM produk WHERE id = ?"
);

mysqli_stmt_bind_param($query, "i", $id);
mysqli_stmt_execute($query);

$hasil = mysqli_stmt_get_result($query);
$produk = mysqli_fetch_assoc($hasil);

mysqli_stmt_close($query);

if (!$produk) {
    header("Location: produk.php");
    exit;
}

$pesan = "";

// Proses update produk
if (isset($_POST["update"])) {

    $nama_produk = trim($_POST["nama_produk"]);
    $kategori = trim($_POST["kategori"]);
    $harga = $_POST["harga"];
    $stok = filter_var($_POST["stok"] ?? "", FILTER_VALIDATE_INT, ["options" => ["min_range" => 0]]);
    $deskripsi = trim($_POST["deskripsi"]);

    $gambar_lama = $produk["gambar"];
    $gambar_baru = $gambar_lama;
    $lokasi_file_baru = "";

    if (
        $nama_produk == "" ||
        $kategori == "" ||
        $harga == "" ||
        $deskripsi == ""
    ) {
        $pesan = "Semua data wajib diisi.";
    } elseif (!is_numeric($harga) || $harga < 0) {
        $pesan = "Harga harus berupa angka yang valid.";
    } elseif ($stok === false) {
        $pesan = "Stok harus berupa angka bulat 0 atau lebih.";
    } else {

        // Periksa apakah admin memilih gambar baru
        if (
            isset($_FILES["gambar"]) &&
            $_FILES["gambar"]["error"] != UPLOAD_ERR_NO_FILE
        ) {

            if ($_FILES["gambar"]["error"] != UPLOAD_ERR_OK) {
                $pesan = "Gambar gagal diunggah.";
            } elseif ($_FILES["gambar"]["size"] > 2 * 1024 * 1024) {
                $pesan = "Ukuran gambar maksimal 2 MB.";
            } else {

                $info_gambar = getimagesize($_FILES["gambar"]["tmp_name"]);

                if ($info_gambar === false) {
                    $pesan = "File yang dipilih bukan gambar.";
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
                        $lokasi_file_baru = "uploads/produk/" . $nama_file;

                        if (simpan_file($lokasi_file_baru, $mime, $_FILES["gambar"]["tmp_name"])) {
                            $gambar_baru = $lokasi_file_baru;
                        } else {
                            $pesan = "Gambar gagal disimpan.";
                        }
                    }
                }
            }
        }

        // Simpan perubahan jika tidak ada kesalahan
        if ($pesan == "") {

            $update = mysqli_prepare(
                $koneksi,
                "UPDATE produk
                SET nama_produk = ?,
                    kategori = ?,
                    harga = ?,
                    stok = ?,
                    deskripsi = ?,
                    gambar = ?
                WHERE id = ?"
            );

            mysqli_stmt_bind_param(
                $update,
                "ssdissi",
                $nama_produk,
                $kategori,
                $harga,
                $stok,
                $deskripsi,
                $gambar_baru,
                $id
            );

            if (mysqli_stmt_execute($update)) {

                mysqli_stmt_close($update);

                // Hapus gambar lama jika gambar baru berhasil digunakan
                if (
                    $gambar_baru != $gambar_lama &&
                    strpos($gambar_lama, "uploads/produk/") === 0
                ) {
                    hapus_file($gambar_lama);
                }

                header("Location: produk.php?status=edit");
                exit;

            } else {

                mysqli_stmt_close($update);

                // Hapus gambar baru jika update database gagal
                if ($gambar_baru != $gambar_lama && $lokasi_file_baru != "") {
                    hapus_file($lokasi_file_baru);
                }

                $pesan = "Produk gagal diperbarui.";
            }
        }
    }

    // Perbarui tampilan form setelah proses
    $produk["nama_produk"] = $nama_produk;
    $produk["kategori"] = $kategori;
    $produk["harga"] = $harga;
    $produk["stok"] = $stok;
    $produk["deskripsi"] = $deskripsi;
    $produk["gambar"] = $gambar_baru;
}

// Siapkan alamat gambar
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

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Produk - LevelUp Gaming Store</title>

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

        /* FORM EDIT PRODUK */
        .form-section {
            background: #19212e;
            border: 1px solid #2b3748;
            border-radius: 10px;
            overflow: hidden;
            max-width: 850px;
        }

        .section-header {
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

        .form-content {
            padding: 22px;
        }

        .form-group {
            margin-bottom: 21px;
        }

        .form-group label {
            display: block;
            margin-bottom: 9px;
            font-size: 14px;
            font-weight: bold;
            color: #e2e8f0;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 13px 14px;
            border: 1px solid #343d4c;
            border-radius: 7px;
            background: #202a39;
            color: white;
            font-size: 14px;
            outline: none;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            border-color: #00d084;
        }

        .form-group textarea {
            min-height: 130px;
            resize: vertical;
        }

        .form-group input[type="file"] {
            padding: 10px;
        }

        .gambar-preview {
            margin-top: 10px;
            width: 170px;
            height: 130px;
            object-fit: cover;
            border-radius: 6px;
            border: 1px solid #303b4c;
            display: block;
        }

        .helper-text {
            display: block;
            color: #8994a5;
            font-size: 12px;
            margin-top: 8px;
        }

        .pesan {
            background: #522d32;
            color: #ffb8b8;
            padding: 13px 15px;
            border-radius: 7px;
            margin-bottom: 22px;
            font-size: 14px;
        }

        .form-actions {
            display: flex;
            gap: 10px;
            margin-top: 28px;
            flex-wrap: wrap;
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

        .btn-save {
            background: #00d084;
            color: #10131a;
        }

        .btn-save:hover {
            background: #00b875;
        }

        .btn-back {
            background: #343d4c;
            color: white;
        }

        .btn-back:hover {
            background: #465164;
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

            .form-content {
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

            <h1>Edit Produk</h1>

            <p>
                Perbarui informasi produk yang tersedia di LevelUp Gaming Store.
            </p>

        </div>

        <!-- FORM EDIT PRODUK -->
        <section class="form-section">

            <div class="section-header">

                <h3>Informasi Produk</h3>

                <p>
                    Ubah informasi produk sesuai kebutuhan.
                </p>

            </div>

            <div class="form-content">

                <?php if ($pesan != "") { ?>

                    <div class="pesan">
                        <?php echo htmlspecialchars($pesan); ?>
                    </div>

                <?php } ?>

                <form method="POST" action="" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">

                    <div class="form-group">

                        <label>Nama Produk</label>

                        <input
                            type="text"
                            name="nama_produk"
                            value="<?php echo htmlspecialchars($produk["nama_produk"]); ?>"
                            placeholder="Masukkan nama produk"
                            required
                        >

                    </div>

                    <div class="form-group">

                        <label>Kategori</label>

                        <select name="kategori" required>

                            <option value="">-- Pilih Kategori --</option>

                            <?php
                            $kategori_pilihan = [
                                "Console",
                                "Game",
                                "Aksesori",
                                "Merchandise"
                            ];

                            // Kategori lama tetap bisa dipilih
                            if (!in_array($produk["kategori"], $kategori_pilihan, true)) {
                                $kategori_pilihan[] = $produk["kategori"];
                            }

                            foreach ($kategori_pilihan as $pilihan) {

                                $terpilih = ($produk["kategori"] == $pilihan) ? "selected" : "";

                                echo '<option value="' . htmlspecialchars($pilihan) . '" ' . $terpilih . '>' . htmlspecialchars($pilihan) . '</option>';
                            }
                            ?>

                        </select>

                    </div>

                    <div class="form-group">

                        <label>Harga Produk (Rp)</label>

                        <input
                            type="number"
                            name="harga"
                            min="0"
                            step="1"
                            value="<?php echo htmlspecialchars($produk["harga"]); ?>"
                            placeholder="Masukkan harga produk"
                            required
                        >

                    </div>

                    <div class="form-group">

                        <label>Stok</label>

                        <input
                            type="number"
                            name="stok"
                            min="0"
                            step="1"
                            value="<?php echo htmlspecialchars((string) $produk["stok"]); ?>"
                            required
                        >

                    </div>

                    <div class="form-group">

                        <label>Deskripsi Produk</label>

                        <textarea
                            name="deskripsi"
                            placeholder="Masukkan deskripsi produk"
                            required
                        ><?php echo htmlspecialchars($produk["deskripsi"]); ?></textarea>

                    </div>

                    <div class="form-group">

                        <label>Gambar Saat Ini</label>

                        <?php if ($alamat_gambar != "") { ?>

                            <img
                                src="<?php echo htmlspecialchars($alamat_gambar); ?>"
                                class="gambar-preview"
                                alt="Gambar produk"
                            >

                        <?php } else { ?>

                            <p>Belum ada gambar.</p>

                        <?php } ?>

                    </div>

                    <div class="form-group">

                        <label>Ganti Gambar (Opsional)</label>

                        <input
                            type="file"
                            name="gambar"
                            accept=".jpg,.jpeg,.png,.webp"
                        >

                        <span class="helper-text">
                            Format JPG, PNG, atau WEBP. Maksimal ukuran 2 MB.
                        </span>

                    </div>

                    <div class="form-actions">

                        <button type="submit" name="update" class="btn btn-save">
                            Simpan Perubahan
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
