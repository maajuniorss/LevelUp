<?php
session_start();
include 'koneksi.php';

$query_produk = mysqli_query(
    $koneksi,
    "SELECT * FROM produk ORDER BY id ASC LIMIT 4"
);

if (!$query_produk) {
    die("Gagal mengambil produk: " . mysqli_error($koneksi));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LevelUp Gaming Store</title>
    <link rel="stylesheet" href="style.css">
    <link rel="icon" type="image/png" href="gambar/favicon.png">

    <style>
        * { box-sizing: border-box; }
        html { scroll-behavior: smooth; }

        body {
            margin: 0;
            background: #10131a;
            color: white;
            font-family: Arial, sans-serif;
        }

        a { text-decoration: none; }

        .header {
            width: 100%;
            min-height: 75px;
            padding: 15px 7%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 25px;
            background: #090e15;
            border-bottom: 1px solid #263746;
            position: relative;
            z-index: 10;
        }

        .logo {
            color: white;
            font-size: 25px;
            font-weight: 800;
            white-space: nowrap;
            letter-spacing: 1px;
        }

        .logo span { color: #00d084; }

        .navbar {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            flex-wrap: wrap;
            gap: 25px;
        }

        .navbar a {
            color: #c4cbd6;
            font-size: 14px;
            transition: 0.3s;
        }

        .navbar a:hover,
        .navbar a.active {
            color: #00d084;
        }

        .cart-link {
            padding: 9px 14px;
            border: 1px solid #00d084;
            border-radius: 8px;
            color: #00d084 !important;
        }

        .cart-link:hover {
            background: #00d084;
            color: #10131a !important;
        }

        .user-link {
            color: #00d084 !important;
            font-weight: bold;
        }

        .logout-link { color: #ff7777 !important; }

        .hero {
            min-height: 520px;
            padding: 80px 7%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 45px;
            background:
                radial-gradient(circle at 85% 50%, #145c48 0%, transparent 42%),
                linear-gradient(120deg, #10131a, #172a27);
        }

        .hero-content { max-width: 620px; }

        .subtitle {
            color: #00d084;
            font-size: 13px;
            font-weight: bold;
            letter-spacing: 3px;
        }

        .hero h1 {
            margin: 18px 0;
            color: white;
            font-size: clamp(38px, 5vw, 58px);
            line-height: 1.15;
        }

        .hero h1 span { color: #00d084; }

        .hero-description {
            max-width: 540px;
            color: #c4cbd6;
            font-size: 15px;
            line-height: 1.8;
            margin-bottom: 28px;
        }

        .hero-benefits {
            color: #c4cbd6;
            font-size: 13px;
            line-height: 2;
            margin-bottom: 28px;
        }

        .hero-buttons {
            display: flex;
            flex-wrap: wrap;
            gap: 13px;
        }

        .btn {
            display: inline-block;
            padding: 13px 22px;
            border-radius: 7px;
            background: #00d084;
            color: #10131a;
            font-size: 14px;
            font-weight: bold;
            transition: 0.3s;
        }

        .btn:hover {
            background: #00b875;
            transform: translateY(-2px);
        }

        .btn-outline {
            display: inline-block;
            padding: 13px 22px;
            border: 1px solid #00d084;
            border-radius: 7px;
            color: #00d084;
            font-size: 14px;
            font-weight: bold;
            transition: 0.3s;
        }

        .btn-outline:hover {
            background: #00d084;
            color: #10131a;
        }

        .hero-gallery {
            width: 42%;
            max-width: 480px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        .gallery-card {
            min-height: 180px;
            padding: 20px;
            display: flex;
            align-items: flex-end;
            border: 1px solid #ffffff20;
            border-radius: 13px;
            background-color: #19212e;
            background-size: cover;
            background-position: center;
            position: relative;
            overflow: hidden;
        }

        .gallery-card:first-child {
            grid-column: span 2;
            min-height: 220px;
            background-image:
                linear-gradient(transparent, #10131ae8),
                url("gambar/ps5-slim.jpg");
        }

        .gallery-card:nth-child(2) {
            background-image:
                linear-gradient(transparent, #10131ae8),
                url("gambar/fc25.jpg");
        }

        .gallery-card:nth-child(3) {
            background-image:
                linear-gradient(transparent, #10131ae8),
                url("gambar/dualsense.jpg");
        }

        .gallery-card h3 {
            position: relative;
            z-index: 1;
            margin: 0;
            color: white;
            font-size: 16px;
        }

        .section {
            padding: 75px 7%;
            background: #10131a;
            color: white;
        }

        .section-title {
            text-align: center;
            margin-bottom: 40px;
        }

        .section-title h2 {
            margin: 0 0 12px;
            color: white;
            font-size: 32px;
        }

        .section-title h2 span { color: #00d084; }

        .section-title p {
            color: #aab4c3;
            font-size: 14px;
            line-height: 1.7;
        }

        .category-container,
        .product-container {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 20px;
        }

        .category-card {
            padding: 27px 20px;
            text-align: center;
            border-radius: 12px;
            background: #19212e;
            border: 1px solid #2b3748;
            transition: 0.3s;
        }

        .category-card:hover {
            transform: translateY(-5px);
            border-color: #00d084;
            box-shadow: 0 10px 25px #00000035;
        }

        .category-icon {
            font-size: 38px;
            margin-bottom: 12px;
        }

        .category-card h3 {
            color: white;
            font-size: 17px;
        }

        .category-card p {
            color: #aab4c3;
            font-size: 13px;
            line-height: 1.7;
        }

        .category-card a {
            display: inline-block;
            margin-top: 10px;
            color: #00d084;
            font-size: 13px;
            font-weight: bold;
        }

        .product-card {
            overflow: hidden;
            display: flex;
            flex-direction: column;
            background: #19212e;
            border: 1px solid #2b3748;
            border-radius: 12px;
            transition: 0.3s;
        }

        .product-card:hover {
            transform: translateY(-5px);
            border-color: #00d084;
            box-shadow: 0 12px 28px #00000045;
        }

        .product-card img {
            width: 100%;
            height: 190px;
            object-fit: contain;
            padding: 12px;
            background: #171d29;
            display: block;
        }

        .gambar-kosong {
            width: 100%;
            height: 190px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #171d29;
            color: #8993a5;
            font-size: 13px;
        }

        .product-info {
            padding: 18px;
            display: flex;
            flex-direction: column;
            flex: 1;
        }

        .product-info h3 {
            color: white;
            font-size: 16px;
            line-height: 1.5;
        }

        .category-label {
            display: inline-block;
            width: fit-content;
            padding: 6px 10px;
            border-radius: 20px;
            background: #203b35;
            color: #00d084;
            font-size: 11px;
        }

        .price {
            color: #00d084;
            font-size: 18px;
            font-weight: bold;
            margin: 8px 0 15px;
        }

        .product-btn {
            display: block;
            margin-top: auto;
            padding: 11px;
            text-align: center;
            border: 1px solid #00d084;
            border-radius: 7px;
            color: #00d084;
            font-size: 13px;
            font-weight: bold;
            transition: 0.3s;
        }

        .product-btn:hover {
            background: #00d084;
            color: #10131a;
        }

        .all-products {
            text-align: center;
            margin-top: 35px;
        }

        .about {
            padding: 65px 7%;
            text-align: center;
            background: #171d29;
            color: white;
        }

        .about h2 { font-size: 30px; }
        .about h2 span { color: #00d084; }

        .about > p {
            max-width: 750px;
            margin: 15px auto;
            color: #c4cbd6;
            font-size: 14px;
            line-height: 1.9;
        }

        .media-section {
            padding: 75px 7%;
            background: #10131a;
            color: white;
        }

        .media-container {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 25px;
        }

        .media-card {
            padding: 20px;
            background: #19212e;
            border: 1px solid #2b3748;
            border-radius: 12px;
            transition: 0.3s;
        }

        .media-card:hover { border-color: #00d084; }

        .media-card h3 {
            color: #00d084;
            margin-top: 0;
            margin-bottom: 15px;
            font-size: 19px;
        }

        .media-card p {
            color: #aab4c3;
            font-size: 14px;
            line-height: 1.7;
            margin-bottom: 18px;
        }

        .media-frame {
            width: 100%;
            aspect-ratio: 16 / 9;
            border: 0;
            border-radius: 9px;
            display: block;
        }

        .contact {
            padding: 55px 7%;
            text-align: center;
        }

        .contact h2 { color: white; }

        .contact p {
            color: #c4cbd6;
            font-size: 14px;
        }

        .contact a { color: #00d084; }

        .footer {
            padding: 35px 7%;
            text-align: center;
            background: #090e15;
            color: #aab4c3;
            border-top: 1px solid #263746;
        }

        .footer .logo {
            display: inline-block;
            margin-bottom: 10px;
        }

        .footer p {
            font-size: 13px;
            line-height: 1.7;
        }

        @media (max-width: 1000px) {
            .header { flex-direction: column; }
            .navbar { justify-content: center; }

            .hero {
                flex-direction: column;
                align-items: flex-start;
            }

            .hero-gallery {
                width: 100%;
                max-width: 600px;
            }

            .category-container,
            .product-container {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 700px) {
            .media-container { grid-template-columns: 1fr; }
        }

        @media (max-width: 600px) {
            .header { padding: 18px 5%; }
            .navbar { gap: 14px; }
            .navbar a { font-size: 12px; }
            .hero { padding: 60px 6%; }
            .hero-gallery { grid-template-columns: 1fr 1fr; }
            .gallery-card { min-height: 140px; }
            .gallery-card:first-child { min-height: 170px; }
            .section { padding: 55px 6%; }

            .category-container,
            .product-container {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>

<header class="header">

    <a href="index.php#beranda" class="logo">
        🎮 LEVEL<span>UP</span>
    </a>

    <nav class="navbar">

        <a href="index.php#beranda" class="active">Beranda</a>
        <a href="produk.php">Produk</a>
        <a href="tabel-kategori.php">Kategori</a>
        <a href="tips-gaming.php">Tips Gaming</a>
        <a href="tentang/tentang.php">Tentang Kami</a>

        <!-- LOGIN SELALU DITAMPILKAN -->
        <?php if (!isset($_SESSION["login"]) || $_SESSION["login"] !== true) { ?>

        <a href="login/login.php">Login</a>

        <?php } ?>

        <!-- MENU TAMBAHAN KHUSUS USER -->
        <?php if (
            isset($_SESSION["login"]) &&
            $_SESSION["login"] === true &&
            isset($_SESSION["role"]) &&
            $_SESSION["role"] == "user"
        ) { ?>

            <a href="riwayat-pesanan.php">Riwayat Pesanan</a>

            <a href="profil.php" class="user-link">
            Halo, <?php echo htmlspecialchars($_SESSION["nama"]); ?>
            </a>

            <a href="logout-user.php" class="logout-link">
                Logout
            </a>

        <?php } ?>

        <a href="keranjang.php" class="cart-link">
            🛒 Keranjang
        </a>

    </nav>

</header>

<main id="beranda">

    <section class="hero">

        <div class="hero-content">

            <span class="subtitle">WELCOME TO LEVELUP GAMING STORE</span>

            <h1>
                Level Up Your
                <span>Gaming Experience</span>
            </h1>

            <p class="hero-description">
                Temukan berbagai kebutuhan gaming mulai dari console,
                video game, hingga aksesori gaming dalam satu tempat.
                Lengkapi pengalaman bermainmu bersama LevelUp Gaming Store.
            </p>

            <div class="hero-benefits">
                ✓ Pilihan produk gaming berkualitas<br>
                ✓ Berbagai kategori produk tersedia<br>
                ✓ Belanja mudah dan praktis
            </div>

            <div class="hero-buttons">
                <a href="produk.php" class="btn">Jelajahi Produk</a>
                <a href="tabel-kategori.php" class="btn-outline">Lihat Kategori</a>
            </div>

        </div>

        <div class="hero-gallery">
            <div class="gallery-card"><h3>Gaming Console</h3></div>
            <div class="gallery-card"><h3>Video Games</h3></div>
            <div class="gallery-card"><h3>Gaming Gear</h3></div>
        </div>

    </section>

    <section class="section">

        <div class="section-title">
            <h2>Kategori <span>Produk</span></h2>
            <p>Temukan berbagai kebutuhan gaming sesuai dengan pilihanmu.</p>
        </div>

        <div class="category-container">

            <article class="category-card">
                <div class="category-icon">🎮</div>
                <h3>Console</h3>
                <p>Berbagai perangkat console untuk pengalaman bermain terbaik.</p>
                <a href="produk.php?kategori=Console">Lihat Produk →</a>
            </article>

            <article class="category-card">
                <div class="category-icon">⚽</div>
                <h3>Game</h3>
                <p>Temukan berbagai pilihan video game menarik.</p>
                <a href="produk.php?kategori=Game">Lihat Produk →</a>
            </article>

            <article class="category-card">
                <div class="category-icon">🎧</div>
                <h3>Aksesori</h3>
                <p>Lengkapi kebutuhan gaming dengan aksesori pilihan.</p>
                <a href="produk.php?kategori=Aksesori">Lihat Produk →</a>
            </article>

            <article class="category-card">
                <div class="category-icon">👕</div>
                <h3>Merchandise</h3>
                <p>Tunjukkan gaya gaming melalui merchandise.</p>
                <a href="produk.php?kategori=Merchandise">Lihat Produk →</a>
            </article>

        </div>

        <div class="all-products">
            <a href="tabel-kategori.php" class="btn-outline">Lihat Semua Kategori</a>
        </div>

    </section>

    <section class="section">

        <div class="section-title">
            <h2>Produk <span>Unggulan</span></h2>
            <p>Beberapa pilihan produk gaming dari LevelUp Gaming Store.</p>
        </div>

        <div class="product-container">

            <?php if (mysqli_num_rows($query_produk) > 0) { ?>

                <?php while ($produk = mysqli_fetch_assoc($query_produk)) { ?>

                    <?php
                    $gambar = trim($produk["gambar"]);
                    $alamat_gambar = "";
                    $gambar_tersedia = false;

                    if (!empty($gambar)) {

                        if (
                            strpos($gambar, "http://") === 0 ||
                            strpos($gambar, "https://") === 0
                        ) {
                            $alamat_gambar = $gambar;
                            $gambar_tersedia = true;

                        } else {

                            if (
                                strpos($gambar, "uploads/") === 0 ||
                                strpos($gambar, "gambar/") === 0
                            ) {
                                $alamat_gambar = $gambar;
                            } else {
                                $alamat_gambar = "gambar/" . $gambar;
                            }

                            
                            if (file_ada($alamat_gambar)) {
                                $gambar_tersedia = true;
                            }
                        }
                    }
                    ?>

                    <article class="product-card">

                        <?php if ($gambar_tersedia) { ?>

                            <img
                                src="<?php echo htmlspecialchars($alamat_gambar); ?>"
                                alt="<?php echo htmlspecialchars($produk["nama_produk"]); ?>"
                            >

                        <?php } else { ?>

                            <div class="gambar-kosong">
                                Gambar tidak tersedia
                            </div>

                        <?php } ?>

                        <div class="product-info">

                            <span class="category-label">
                                <?php echo htmlspecialchars($produk["kategori"]); ?>
                            </span>

                            <h3>
                                <?php echo htmlspecialchars($produk["nama_produk"]); ?>
                            </h3>

                            <p class="price">
                                Rp <?php echo number_format($produk["harga"], 0, ',', '.'); ?>
                            </p>

                            <a
                                href="detail-produk.php?id=<?php echo (int) $produk["id"]; ?>"
                                class="product-btn"
                            >
                                Lihat Detail
                            </a>

                        </div>

                    </article>

                <?php } ?>

            <?php } else { ?>

                <p>Belum ada produk yang tersedia.</p>

            <?php } ?>

        </div>

        <div class="all-products">
            <a href="produk.php" class="btn">Lihat Semua Produk</a>
        </div>

    </section>

    <section class="about" id="tentang">

        <h2>Tentang <span>LevelUp</span></h2>

        <p>
            LevelUp Gaming Store merupakan toko yang menyediakan
            berbagai kebutuhan gaming, mulai dari console, video game,
            aksesori, hingga merchandise. Kami hadir untuk membantu
            para gamer menemukan produk yang sesuai dengan kebutuhan
            dan pengalaman bermain mereka.
        </p>

        <a href="tentang/tentang.php" class="btn-outline">
            Selengkapnya
        </a>

    </section>

    <section class="media-section">

        <div class="section-title">
            <h2>Jelajahi <span>LevelUp</span></h2>
            <p>Temukan lokasi dan nikmati konten gaming dari LevelUp Gaming Store.</p>
        </div>

        <div class="media-container">

            <div class="media-card">
                <h3>Lokasi Kami</h3>
                <p>Temukan area Semarang melalui Google Maps.</p>

                <iframe
                    class="media-frame"
                    src="https://www.google.com/maps?q=Semarang,+Indonesia&output=embed"
                    title="Google Maps Semarang"
                    loading="lazy"
                    allowfullscreen
                    referrerpolicy="no-referrer-when-downgrade">
                </iframe>
            </div>

            <div class="media-card">
                <h3>Video Gaming</h3>
                <p>Saksikan konten video gaming untuk menambah pengalaman bermainmu.</p>

                <iframe
                    class="media-frame"
                    src="https://www.youtube.com/embed/1BU4VXofbQk"
                    title="PlayStation 5 Slim Official Video"
                    loading="lazy"
                    allowfullscreen>
                </iframe>
            </div>

        </div>

    </section>

    <section class="contact">

        <h2>Hubungi Kami</h2>

        <p>Punya pertanyaan mengenai produk LevelUp Gaming Store?</p>

        <p>
            Silakan kunjungi halaman
            <a href="tentang/tentang.php">Tentang Kami</a>
            untuk informasi lebih lanjut.
        </p>

    </section>

</main>

<footer class="footer">

    <a href="index.php" class="logo">
        🎮 LEVEL<span>UP</span>
    </a>

    <p>Play More. Level Higher.</p>

    <p>
        &copy; <?php echo date("Y"); ?>
        LevelUp Gaming Store. All Rights Reserved.
    </p>

</footer>

</body>
</html>
