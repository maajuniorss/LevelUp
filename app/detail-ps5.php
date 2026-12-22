<?php
session_start();
include 'koneksi.php';
require_once 'csrf.php';

// Mengambil data PS5 dari database
$nama_produk = "PlayStation 5 Slim";

$query = mysqli_prepare(
    $koneksi,
    "SELECT * FROM produk WHERE nama_produk = ? LIMIT 1"
);

mysqli_stmt_bind_param($query, "s", $nama_produk);
mysqli_stmt_execute($query);

$hasil = mysqli_stmt_get_result($query);
$produk = mysqli_fetch_assoc($hasil);

mysqli_stmt_close($query);

// Jika produk tidak ditemukan
if (!$produk) {
    $produk_tidak_ada = true;
} else {
    $produk_tidak_ada = false;

    // Menentukan lokasi gambar
    $gambar = trim($produk["gambar"]);

    if (
        strpos($gambar, "uploads/") === 0 ||
        strpos($gambar, "gambar/") === 0 ||
        strpos($gambar, "http://") === 0 ||
        strpos($gambar, "https://") === 0
    ) {
        $gambar_produk = $gambar;
    } else {
        $gambar_produk = "gambar/" . $gambar;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Detail PS5 Slim | LevelUp Gaming Store</title>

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
        .header {
            padding: 18px 7%;
            background: #171d29;
            border-bottom: 1px solid #303847;
        }

        .navbar {
            max-width: 1300px;
            margin: auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
        }

        .logo {
            color: #ffffff;
            font-size: 24px;
            font-weight: bold;
        }

        .logo span {
            color: #00d084;
        }

        .nav-links {
            display: flex;
            flex-wrap: wrap;
            gap: 24px;
        }

        .nav-links a {
            color: #c4cbd6;
            font-size: 14px;
        }

        .nav-links a:hover {
            color: #00d084;
        }

        /* DETAIL PRODUK */
        .detail-section {
            min-height: 75vh;
            padding: 65px 7%;
        }

        .detail-container {
            max-width: 1150px;
            margin: auto;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 55px;
            align-items: center;
        }

        .detail-image {
            min-height: 430px;
            padding: 25px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #19212e;
            border: 1px solid #303847;
            border-radius: 16px;
        }

        .detail-image img {
            width: 100%;
            max-height: 400px;
            object-fit: contain;
        }

        .product-info {
            padding: 10px 0;
        }

        .category-label {
            display: inline-block;
            padding: 7px 13px;
            color: #00d084;
            background: rgba(0, 208, 132, 0.12);
            border: 1px solid rgba(0, 208, 132, 0.25);
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }

        .product-info h1 {
            margin: 18px 0;
            color: #ffffff;
            font-size: clamp(28px, 4vw, 38px);
        }

        .price {
            color: #00d084;
            font-size: 28px;
            margin: 0 0 22px;
        }

        .description {
            color: #aab4c3;
            font-size: 15px;
            line-height: 1.8;
            margin-bottom: 25px;
        }

        .product-details {
            padding: 18px;
            margin-bottom: 25px;
            background: #19212e;
            border: 1px solid #303847;
            border-radius: 10px;
        }

        .product-details p {
            color: #c4cbd6;
            font-size: 14px;
            margin: 10px 0;
        }

        .product-details strong {
            color: #ffffff;
        }

        .stock-available {
            color: #00d084;
            font-weight: bold;
        }

        .stock-empty {
            color: #ff7777;
            font-weight: bold;
        }

        /* TOMBOL */
        .product-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
        }

        .form-tambah-keranjang {
            margin: 0;
        }

        .form-tambah-keranjang button {
            font-family: inherit;
            cursor: pointer;
            border: 0;
        }

        .product-btn {
            display: inline-block;
            padding: 14px 22px;
            border-radius: 8px;
            text-align: center;
            font-size: 14px;
            font-weight: bold;
            transition: 0.3s;
        }

        .cart-btn {
            background: #00d084;
            color: #10131a;
        }

        .cart-btn:hover {
            background: #00b875;
            transform: translateY(-2px);
        }

        .back-btn {
            color: #ffffff;
            background: #19212e;
            border: 1px solid #303847;
        }

        .back-btn:hover {
            color: #00d084;
            border-color: #00d084;
        }

        .disabled-btn {
            background: #394150;
            color: #aab4c3;
            cursor: not-allowed;
        }

        /* PRODUK TIDAK DITEMUKAN */
        .not-found {
            max-width: 700px;
            margin: 80px auto;
            padding: 35px;
            text-align: center;
            background: #19212e;
            border: 1px solid #303847;
            border-radius: 12px;
        }

        .not-found p {
            color: #aab4c3;
            line-height: 1.7;
        }

        /* FOOTER */
        .footer {
            padding: 30px 7%;
            text-align: center;
            background: #0b0f16;
            border-top: 1px solid #303847;
        }

        .footer p {
            color: #aab4c3;
            font-size: 13px;
        }

        @media (max-width: 800px) {
            .navbar {
                flex-direction: column;
            }

            .detail-container {
                grid-template-columns: 1fr;
                gap: 30px;
            }

            .detail-image {
                min-height: 300px;
            }

            .detail-section {
                padding: 40px 6%;
            }
        }

        @media (max-width: 480px) {
            .nav-links {
                justify-content: center;
                gap: 15px;
            }

            .product-actions {
                flex-direction: column;
            }

            .product-btn {
                width: 100%;
            }
        }
    </style>
</head>

<body>

    <!-- HEADER -->
    <header class="header">
        <div class="navbar">

            <a href="index.php" class="logo">
                🎮 LEVEL<span>UP</span>
            </a>

            <nav class="nav-links">
                <a href="index.php">Beranda</a>
                <a href="produk.php">Produk</a>
                <a href="tabel-kategori.php">Kategori</a>
                <a href="keranjang.php">Keranjang</a>
            </nav>

        </div>
    </header>

    <?php if ($produk_tidak_ada): ?>

        <main class="not-found">
            <h2>Produk Tidak Ditemukan</h2>

            <p>
                Produk PlayStation 5 Slim belum tersedia
                di database LevelUp Gaming Store.
            </p>

            <a href="produk.php" class="product-btn cart-btn">
                Kembali ke Katalog
            </a>
        </main>

    <?php else: ?>

        <!-- DETAIL PRODUK -->
        <main class="detail-section">

            <div class="detail-container">

                <div class="detail-image">
                    <img
                        src="<?php echo htmlspecialchars($gambar_produk); ?>"
                        alt="<?php echo htmlspecialchars($produk['nama_produk']); ?>">
                </div>

                <div class="product-info">

                    <span class="category-label">
                        <?php echo htmlspecialchars($produk["kategori"]); ?>
                    </span>

                    <h1>
                        <?php echo htmlspecialchars($produk["nama_produk"]); ?>
                    </h1>

                    <h2 class="price">
                        Rp<?php echo number_format((float)$produk["harga"], 0, ",", "."); ?>
                    </h2>

                    <p class="description">
                        <?php echo nl2br(htmlspecialchars($produk["deskripsi"])); ?>
                    </p>

                    <div class="product-details">

                        <p><strong>Kondisi:</strong> Baru</p>

                        <p><strong>Garansi:</strong> Resmi</p>

                        <p>
                            <strong>Kategori:</strong>
                            <?php echo htmlspecialchars($produk["kategori"]); ?>
                        </p>

                        <p>
                            <strong>Stok:</strong>

                            <?php if ((int)$produk["stok"] > 0): ?>
                                <span class="stock-available">
                                    <?php echo (int)$produk["stok"]; ?> tersedia
                                </span>
                            <?php else: ?>
                                <span class="stock-empty">
                                    Stok habis
                                </span>
                            <?php endif; ?>
                        </p>

                    </div>

                    <div class="product-actions">

                        <?php if ((int)$produk["stok"] > 0): ?>

                            <form action="tambah-keranjang.php" method="POST" class="form-tambah-keranjang">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
                                <input type="hidden" name="id" value="<?php echo (int) $produk['id']; ?>">
                                <button type="submit" class="product-btn cart-btn">🛒 Tambah ke Keranjang</button>
                            </form>

                        <?php else: ?>

                            <span class="product-btn disabled-btn">
                                Stok Habis
                            </span>

                        <?php endif; ?>

                        <a href="produk.php" class="product-btn back-btn">
                            ← Kembali ke Produk
                        </a>

                    </div>

                </div>

            </div>

        </main>

    <?php endif; ?>

    <!-- FOOTER -->
    <footer class="footer">
        <p>Play More. Level Higher.</p>
        <p>&copy; 2026 LevelUp Gaming Store. All Rights Reserved.</p>
    </footer>

</body>
</html>
