<?php
session_start();
include 'koneksi.php';

// Daftar kategori
$kategori = [
    [
        "nama" => "Console",
        "label" => "GAMING DEVICE",
        "deskripsi" => "Nikmati pengalaman bermain game dengan konsol berkualitas untuk di rumah maupun saat bepergian.",
        "contoh" => "PlayStation 5 Slim dan Nintendo Switch OLED",
        "gambar" => "gambar/ps5-slim.jpg",
        "ikon" => "🎮"
    ],
    [
        "nama" => "Game",
        "label" => "VIDEO GAME",
        "deskripsi" => "Temukan berbagai game menarik untuk menemani waktu bermain dan menguji kemampuanmu.",
        "contoh" => "EA Sports FC 25 dan game olahraga maupun petualangan",
        "gambar" => "gambar/fc25.jpg",
        "ikon" => "⚽"
    ],
    [
        "nama" => "Aksesori",
        "label" => "GAMING GEAR",
        "deskripsi" => "Lengkapi perangkat gaming dengan aksesori yang mendukung kenyamanan saat bermain.",
        "contoh" => "DualSense Controller dan Headset Gaming",
        "gambar" => "gambar/dualsense.jpg",
        "ikon" => "🎧"
    ],
    [
    "nama" => "Merchandise",
    "label" => "GAMING STYLE",
    "deskripsi" => "Tunjukkan identitas gamer melalui pakaian dan merchandise bertema gaming.",
    "contoh" => "LevelUp Gaming Shirt dan Gaming Merchandise",
    "gambar" => "gambar/gaming-tshirt.jpg",
    "ikon" => "👕"
    ]
];

// Menghitung jumlah produk setiap kategori
foreach ($kategori as $i => $item) {

    $nama_kategori = $item["nama"];

    $stmt = mysqli_prepare(
        $koneksi,
        "SELECT COUNT(*) AS total FROM produk WHERE kategori = ?"
    );

    if (!$stmt) {
        die("Gagal menyiapkan query kategori: " . mysqli_error($koneksi));
    }

    mysqli_stmt_bind_param($stmt, "s", $nama_kategori);

    if (!mysqli_stmt_execute($stmt)) {
        die("Gagal menghitung produk kategori: " . mysqli_stmt_error($stmt));
    }

    $hasil = mysqli_stmt_get_result($stmt);

    if (!$hasil) {
        die("Gagal mengambil jumlah produk: " . mysqli_error($koneksi));
    }

    $data = mysqli_fetch_assoc($hasil);

    $kategori[$i]["jumlah"] = (int) $data["total"];

    mysqli_stmt_close($stmt);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Kategori Produk | LevelUp Gaming Store</title>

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
            width: 100%;
            min-height: 75px;
            padding: 15px 7%;
            background: #090e15;
            border-bottom: 1px solid #263746;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 25px;
            flex-wrap: wrap;
        }

        .header .logo {
            color: #ffffff;
            font-size: 25px;
            font-weight: 800;
            white-space: nowrap;
        }

        .header .logo span,
        .footer .logo span {
            color: #00d084;
        }

        .navbar {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 25px;
            flex-wrap: wrap;
        }

        .navbar a {
            color: #c4cbd6;
            font-size: 14px;
            font-weight: 600;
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

        /* HALAMAN KATEGORI */

        .category-page {
            min-height: 80vh;
            padding: 65px 7% 55px;
        }

        .category-heading {
            max-width: 1300px;
            margin: 0 auto 38px;
        }

        .category-eyebrow {
            display: inline-block;
            color: #00d084;
            font-size: 12px;
            font-weight: 800;
            letter-spacing: 3px;
            margin-bottom: 13px;
        }

        .category-heading h1 {
            margin: 0 0 13px;
            color: #ffffff;
            font-size: clamp(30px, 4vw, 43px);
            font-weight: 800;
        }

        .category-heading h1 span {
            color: #00d084;
        }

        .category-heading p {
            max-width: 600px;
            margin: 0;
            color: #aab4c3;
            font-size: 15px;
            line-height: 1.8;
        }

        .category-line {
            width: 55px;
            height: 4px;
            background: #00d084;
            border-radius: 5px;
            margin-top: 22px;
        }

        /* KARTU KATEGORI */

        .category-container {
            max-width: 1300px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 22px;
        }

        .category-card {
            min-width: 0;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            background: linear-gradient(145deg, #1b2632, #131b25);
            border: 1px solid #303f4d;
            border-radius: 14px;
            transition: 0.25s ease;
        }

        .category-card:hover {
            transform: translateY(-6px);
            border-color: #00d084;
            box-shadow: 0 12px 30px rgba(0, 208, 132, 0.09);
        }

        .category-image {
            height: 205px;
            padding: 18px;
            background: #151e29;
            display: flex;
            align-items: center;
            justify-content: center;
            border-bottom: 1px solid #303f4d;
        }

        .category-image img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            transition: transform 0.3s ease;
        }

        .category-card:hover .category-image img {
            transform: scale(1.06);
        }

        .category-icon {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #00d084;
            font-size: 75px;
            background: radial-gradient(
                circle,
                rgba(0, 208, 132, 0.13),
                transparent 70%
            );
        }

        .category-info {
            display: flex;
            flex-direction: column;
            flex: 1;
            padding: 22px 20px;
        }

        .category-label {
            width: fit-content;
            padding: 6px 10px;
            margin-bottom: 13px;
            border: 1px solid rgba(0, 208, 132, 0.25);
            border-radius: 20px;
            background: rgba(0, 208, 132, 0.10);
            color: #00d084;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: 1px;
        }

        .category-info h2 {
            margin: 0 0 11px;
            color: #ffffff;
            font-size: 21px;
        }

        .category-description {
            min-height: 75px;
            margin: 0 0 18px;
            color: #aab4c3;
            font-size: 13px;
            line-height: 1.8;
        }

        .category-example {
            padding-top: 15px;
            margin-top: auto;
            border-top: 1px solid #303f4d;
            color: #aab4c3;
            font-size: 12px;
            line-height: 1.7;
        }

        .category-example strong {
            color: #ffffff;
        }

        .category-count {
            display: block;
            margin-top: 10px;
            color: #00d084;
            font-size: 12px;
            font-weight: 700;
        }

        .category-action {
            display: block;
            margin-top: 20px;
            padding: 12px;
            border-radius: 7px;
            background: #00d084;
            color: #10131a;
            text-align: center;
            font-size: 13px;
            font-weight: 800;
            transition: 0.2s;
        }

        .category-action:hover {
            background: #00b875;
        }

        .category-back-wrapper {
            max-width: 1300px;
            margin: 35px auto 0;
        }

        .category-back {
            display: inline-block;
            padding: 11px 18px;
            border: 1px solid #3a4856;
            border-radius: 7px;
            color: #ffffff;
            font-size: 13px;
            font-weight: 700;
            transition: 0.2s;
        }

        .category-back:hover {
            border-color: #00d084;
            color: #00d084;
        }

        /* FOOTER */

        .footer {
            padding: 30px 7%;
            background: #090e15;
            border-top: 1px solid #263746;
            text-align: center;
        }

        .footer .logo {
            color: #ffffff;
            font-size: 23px;
            font-weight: 800;
        }

        .footer p {
            color: #8995a4;
            font-size: 13px;
            margin: 10px 0 0;
        }

        /* RESPONSIVE */

        @media (max-width: 1100px) {
            .category-container {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 1000px) {
            .header {
                flex-direction: column;
                padding: 18px 5%;
            }

            .navbar {
                justify-content: center;
            }
        }

        @media (max-width: 700px) {
            .category-page {
                padding: 45px 5%;
            }

            .category-container {
                grid-template-columns: 1fr;
            }

            .category-description {
                min-height: auto;
            }

            .navbar {
                gap: 14px;
            }

            .navbar a {
                font-size: 12px;
            }
        }
    </style>
</head>

<body>

    <!-- HEADER -->

    <header class="header">

        <a href="index.php#beranda" class="logo">
            🎮 LEVEL<span>UP</span>
        </a>

        <nav class="navbar">
            <a href="index.php#beranda">Beranda</a>
            <a href="produk.php">Produk</a>
            <a href="tabel-kategori.php" class="active">Kategori</a>
            <a href="tips-gaming.php">Tips Gaming</a>
            <a href="tentang/tentang.php">Tentang Kami</a>
            <a href="login/login.php">Login</a>
            <a href="keranjang.php" class="cart-link">🛒 Keranjang</a>
        </nav>

    </header>

    <!-- KONTEN KATEGORI -->

    <main class="category-page">

        <section class="category-heading">

            <span class="category-eyebrow">EXPLORE LEVELUP</span>

            <h1>
                Temukan Kategori <span>Gaming</span>
            </h1>

            <p>
                Jelajahi berbagai pilihan produk gaming mulai dari console,
                video game, aksesori, hingga merchandise untuk melengkapi
                pengalaman bermainmu.
            </p>

            <div class="category-line"></div>

        </section>

        <section class="category-container">

            <?php foreach ($kategori as $item) { ?>

                <?php
                $file_gambar = $item["gambar"];
                $gambar_tersedia = false;

                if (!empty($file_gambar)) {
                    
                    if (file_ada($file_gambar)) {
                        $gambar_tersedia = true;
                    }
                }
                ?>

                <article class="category-card">

                    <div class="category-image">

                        <?php if ($gambar_tersedia) { ?>

                            <img
                                src="<?php echo htmlspecialchars($file_gambar); ?>"
                                alt="<?php echo htmlspecialchars($item["nama"]); ?>"
                            >

                        <?php } else { ?>

                            <div class="category-icon">
                                <?php echo htmlspecialchars($item["ikon"]); ?>
                            </div>

                        <?php } ?>

                    </div>

                    <div class="category-info">

                        <span class="category-label">
                            <?php echo htmlspecialchars($item["label"]); ?>
                        </span>

                        <h2>
                            <?php echo htmlspecialchars($item["nama"]); ?>
                        </h2>

                        <p class="category-description">
                            <?php echo htmlspecialchars($item["deskripsi"]); ?>
                        </p>

                        <div class="category-example">

                            <strong>Contoh produk:</strong><br>

                            <?php echo htmlspecialchars($item["contoh"]); ?>

                            <span class="category-count">
                                <?php echo (int) $item["jumlah"]; ?> produk tersedia
                            </span>

                        </div>

                        <a
                            href="produk.php?kategori=<?php echo urlencode($item["nama"]); ?>"
                            class="category-action"
                        >
                            Lihat Produk →
                        </a>

                    </div>

                </article>

            <?php } ?>

        </section>

        <div class="category-back-wrapper">
            <a href="index.php" class="category-back">
                ← Kembali ke Beranda
            </a>
        </div>

    </main>

    <!-- FOOTER -->

    <footer class="footer">

        <a href="index.php" class="logo">
            🎮 LEVEL<span>UP</span>
        </a>

        <p>Play More. Level Higher.</p>

        <p>
            &copy; 2026 LevelUp Gaming Store. All Rights Reserved.
        </p>

    </footer>

</body>
</html>
