<?php
session_start();
include 'koneksi.php';
require_once 'csrf.php';

// Mengambil kategori dari URL jika tersedia
$kategori = isset($_GET["kategori"])
    ? trim($_GET["kategori"])
    : "";

// Mengambil produk berdasarkan kategori
if ($kategori !== "") {

    $stmt = mysqli_prepare(
        $koneksi,
        "SELECT * FROM produk WHERE kategori = ? ORDER BY id DESC"
    );

    if (!$stmt) {
        die("Gagal menyiapkan query: " . mysqli_error($koneksi));
    }

    mysqli_stmt_bind_param($stmt, "s", $kategori);
    mysqli_stmt_execute($stmt);

    $query = mysqli_stmt_get_result($stmt);

} else {

    // Jika tidak ada filter, tampilkan semua produk
    $query = mysqli_query(
        $koneksi,
        "SELECT * FROM produk ORDER BY id DESC"
    );
}

if (!$query) {
    die("Gagal mengambil data produk: " . mysqli_error($koneksi));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Produk | LevelUp Gaming Store</title>

    <link rel="stylesheet" href="style.css">
    <link rel="icon" type="image/png" href="gambar/favicon.png">

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #10131a;
            color: #ffffff;
            font-family: Arial, sans-serif;
        }

        a {
            text-decoration: none;
        }

        /* HEADER */

        .produk-navbar {
            padding: 20px 7%;
            background: #171d29;
            border-bottom: 1px solid #2b3748;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
        }

        .produk-logo {
            color: #ffffff;
            font-size: 23px;
            font-weight: bold;
        }

        .produk-logo span {
            color: #00d084;
        }

        .navbar-link {
            display: flex;
            align-items: center;
            gap: 22px;
        }

        .navbar-link a {
            color: #c4cbd6;
            font-size: 14px;
            transition: 0.3s;
        }

        .navbar-link a:hover {
            color: #00d084;
        }

        /* CONTAINER */

        .produk-container {
            width: 86%;
            max-width: 1250px;
            margin: 55px auto;
        }

        .produk-header {
            text-align: center;
            margin-bottom: 40px;
        }

        .produk-header .subtitle {
            color: #00d084;
            font-size: 12px;
            font-weight: bold;
            letter-spacing: 3px;
        }

        .produk-header h1 {
            color: #ffffff;
            font-size: 36px;
            margin: 12px 0;
        }

        .produk-header h1 span {
            color: #00d084;
        }

        .produk-header p {
            color: #aab4c3;
            line-height: 1.7;
        }

        /* KERANJANG */

        .menu-keranjang {
            display: flex;
            justify-content: flex-end;
            margin-bottom: 25px;
        }

        .btn-keranjang {
            display: inline-block;
            padding: 12px 20px;
            background: #19212e;
            color: #00d084;
            border: 1px solid #00d084;
            border-radius: 7px;
            font-weight: bold;
            transition: 0.3s;
        }

        .btn-keranjang:hover {
            background: #00d084;
            color: #10131a;
        }

        /* GRID PRODUK */

        .produk-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 24px;
        }

        .produk-card {
            display: flex;
            flex-direction: column;
            overflow: hidden;
            background: #19212e;
            border: 1px solid #2b3748;
            border-radius: 12px;
            transition: 0.3s;
        }

        .produk-card:hover {
            transform: translateY(-6px);
            border-color: #00d084;
            box-shadow: 0 12px 28px #00000045;
        }

        .produk-card img {
            width: 100%;
            height: 200px;
            object-fit: cover;
            display: block;
            background: #171d29;
        }

        .gambar-kosong {
            height: 200px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #171d29;
            color: #8993a5;
        }

        .produk-info {
            display: flex;
            flex-direction: column;
            flex: 1;
            padding: 20px;
        }

        .kategori {
            display: inline-block;
            width: fit-content;
            padding: 6px 11px;
            background: #203b35;
            color: #00d084;
            border-radius: 20px;
            font-size: 12px;
        }

        .produk-info h3 {
            color: #ffffff;
            font-size: 17px;
            line-height: 1.4;
            margin: 15px 0 10px;
        }

        .harga {
            color: #00d084;
            font-size: 19px;
            font-weight: bold;
            margin: 8px 0;
        }

        .stok {
            color: #aab4c3;
            font-size: 13px;
            margin-bottom: 10px;
        }

        .deskripsi {
            color: #aab4c3;
            font-size: 13px;
            line-height: 1.7;
            min-height: 65px;
        }

        /* TOMBOL DETAIL */

        .btn-detail {
            display: block;
            text-align: center;
            margin-top: auto;
            margin-bottom: 10px;
            padding: 12px 10px;
            background: transparent;
            color: #00d084;
            border: 1px solid #00d084;
            border-radius: 7px;
            font-size: 13px;
            font-weight: bold;
            transition: 0.3s;
        }

        .btn-detail:hover {
            background: #203b35;
            transform: translateY(-2px);
        }

        /* TOMBOL KERANJANG */

        .form-tambah-keranjang {
            margin: 0;
        }

        .form-tambah-keranjang button {
            font-family: inherit;
            cursor: pointer;
            border: 0;
        }

        .btn-tambah {
            display: block;
            text-align: center;
            padding: 12px 10px;
            background: #00d084;
            color: #10131a;
            border-radius: 7px;
            font-size: 13px;
            font-weight: bold;
            transition: 0.3s;
        }

        .btn-tambah:hover {
            background: #00b875;
            transform: translateY(-2px);
        }

        .btn-habis {
            display: block;
            text-align: center;
            padding: 12px;
            background: #303847;
            color: #aab4c3;
            border-radius: 7px;
            font-size: 13px;
            font-weight: bold;
            cursor: not-allowed;
        }

        /* PRODUK KOSONG */

        .produk-kosong {
            text-align: center;
            color: #aab4c3;
            padding: 55px 20px;
            background: #19212e;
            border: 1px solid #2b3748;
            border-radius: 12px;
        }

        .produk-kosong h3 {
            color: #ffffff;
        }

        /* KEMBALI */

        .btn-kembali {
            display: inline-block;
            margin-top: 35px;
            padding: 12px 20px;
            background: #19212e;
            color: #00d084;
            border: 1px solid #00d084;
            border-radius: 7px;
            font-weight: bold;
            transition: 0.3s;
        }

        .btn-kembali:hover {
            background: #00d084;
            color: #10131a;
        }

        /* FOOTER */

        .produk-footer {
            margin-top: 70px;
            padding: 30px 7%;
            text-align: center;
            background: #0b0f16;
            border-top: 1px solid #2a3240;
        }

        .produk-footer p {
            color: #aab4c3;
            font-size: 13px;
        }

        .produk-footer span {
            color: #00d084;
        }

        /* RESPONSIVE */

        @media (max-width: 1000px) {
            .produk-grid {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
        }

        @media (max-width: 750px) {
            .produk-navbar {
                flex-direction: column;
            }

            .navbar-link {
                flex-wrap: wrap;
                justify-content: center;
            }

            .produk-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .produk-container {
                width: 90%;
            }
        }

        @media (max-width: 500px) {
            .produk-grid {
                grid-template-columns: 1fr;
            }

            .produk-header h1 {
                font-size: 28px;
            }

            .produk-navbar {
                padding: 18px 5%;
            }

            .navbar-link {
                gap: 14px;
            }

            .navbar-link a {
                font-size: 12px;
            }

            .menu-keranjang {
                justify-content: center;
            }
        }
    </style>
</head>

<body>

<!-- HEADER -->

<header class="produk-navbar">

    <a href="index.php" class="produk-logo">
        🎮 LEVEL<span>UP</span>
    </a>

    <nav class="navbar-link">
    <a href="index.php#beranda">Beranda</a>
    <a href="produk.php">Produk</a>
    <a href="tabel-kategori.php">Kategori</a>
    <a href="tips-gaming.php">Tips Gaming</a>
    <a href="tentang/tentang.php">Tentang Kami</a>
    <a href="login/login.php">Login</a>
    <a href="keranjang.php">🛒 Keranjang</a>
</nav>

</header>

<!-- DAFTAR PRODUK -->

<div class="produk-container">

    <div class="produk-header">

        <p class="subtitle">LEVELUP GAMING STORE</p>

        <h1>Produk <span>Kami</span></h1>

        <p>
            Temukan game, konsol, dan aksesori gaming favoritmu.
            Pilih produk dan lengkapi kebutuhan gaming-mu.
        </p>

        <?php if ($kategori !== "") { ?>

            <p>
                Menampilkan kategori:
                <strong><?php echo htmlspecialchars($kategori); ?></strong>
            </p>

        <?php } ?>

    </div>

    <div class="menu-keranjang">

        <a href="keranjang.php" class="btn-keranjang">
            🛒 Lihat Keranjang
        </a>

    </div>

    <?php if (mysqli_num_rows($query) > 0) { ?>

        <div class="produk-grid">

            <?php while ($produk = mysqli_fetch_assoc($query)) { ?>

                <?php

                $gambar = $produk["gambar"];

                if (!empty($gambar)) {

                    if (
                        strpos($gambar, "uploads/") === 0 ||
                        strpos($gambar, "gambar/") === 0 ||
                        strpos($gambar, "http://") === 0 ||
                        strpos($gambar, "https://") === 0
                    ) {
                        $alamat_gambar = $gambar;
                    } else {
                        $alamat_gambar = "gambar/" . $gambar;
                    }

                } else {

                    $alamat_gambar = "";

                }

                ?>

                <div class="produk-card">

                    <?php if ($alamat_gambar != "") { ?>

                        <img
                            src="<?php echo htmlspecialchars($alamat_gambar); ?>"
                            alt="<?php echo htmlspecialchars($produk["nama_produk"]); ?>"
                        >

                    <?php } else { ?>

                        <div class="gambar-kosong">
                            Gambar tidak tersedia
                        </div>

                    <?php } ?>

                    <div class="produk-info">

                        <span class="kategori">
                            <?php echo htmlspecialchars($produk["kategori"]); ?>
                        </span>

                        <h3>
                            <?php echo htmlspecialchars($produk["nama_produk"]); ?>
                        </h3>

                        <div class="harga">
                            Rp <?php echo number_format($produk["harga"], 0, ",", "."); ?>
                        </div>

                        <p class="stok">
                            Stok tersedia:
                            <?php echo (int) $produk["stok"]; ?>
                        </p>

                        <p class="deskripsi">

                            <?php

                            $deskripsi = $produk["deskripsi"];

                            if (strlen($deskripsi) > 100) {
                                $deskripsi = substr($deskripsi, 0, 100) . "...";
                            }

                            echo htmlspecialchars($deskripsi);

                            ?>

                        </p>

                        <!-- TOMBOL DETAIL -->

                        <a
                            href="detail-produk.php?id=<?php echo (int) $produk["id"]; ?>"
                            class="btn-detail"
                        >
                            Lihat Detail
                        </a>

                        <!-- TOMBOL KERANJANG -->

                        <?php if ($produk["stok"] > 0) { ?>

                            <form action="tambah-keranjang.php" method="POST" class="form-tambah-keranjang">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
                                <input type="hidden" name="id" value="<?php echo (int) $produk["id"]; ?>">
                                <button type="submit" class="btn-tambah">+ Tambah ke Keranjang</button>
                            </form>

                        <?php } else { ?>

                            <div class="btn-habis">
                                Stok Habis
                            </div>

                        <?php } ?>

                    </div>

                </div>

            <?php } ?>

        </div>

    <?php } else { ?>

        <div class="produk-kosong">

            <h3>Belum Ada Produk</h3>

            <p>
                <?php if ($kategori !== "") { ?>

                    Belum ada produk untuk kategori
                    <?php echo htmlspecialchars($kategori); ?>.

                <?php } else { ?>

                    Produk akan ditampilkan di sini setelah admin menambahkannya.

                <?php } ?>
            </p>

        </div>

    <?php } ?>

    <a href="index.php" class="btn-kembali">
        ← Kembali ke Beranda
    </a>

</div>

<!-- FOOTER -->

<footer class="produk-footer">

    <p>
        © 2026 <span>LevelUp Gaming Store</span>.
        All rights reserved.
    </p>

    <p>Play More. Level Higher.</p>

</footer>

</body>
</html>
