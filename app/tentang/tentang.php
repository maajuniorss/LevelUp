<?php
session_start();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Tentang Kami | LevelUp Gaming Store</title>

    <link rel="stylesheet" href="../style.css">
    <link rel="icon" type="image/png" href="../gambar/favicon.png">

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            background: #10131a;
            color: #ffffff;
            font-family: Arial, sans-serif;
            margin: 0;
        }

        .header {
            background: #090e15;
            border-bottom: 1px solid #263746;
            padding: 18px 5%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
        }

        .logo {
            color: #ffffff;
            font-size: 22px;
            font-weight: bold;
            text-decoration: none;
            white-space: nowrap;
        }

        .logo span {
            color: #00d084;
        }

        .navbar {
            display: flex;
            align-items: center;
            gap: 20px;
            flex-wrap: wrap;
        }

        .navbar a {
            color: #aab4c3;
            text-decoration: none;
            font-size: 13px;
            transition: 0.2s;
        }

        .navbar a:hover,
        .navbar a.active {
            color: #00d084;
        }

        .about-page {
            min-height: 70vh;
            padding: 70px 8%;
            background: #10131a;
        }

        .about-card {
            max-width: 1000px;
            margin: auto;
            padding: 45px;
            background: #19212e;
            color: #ffffff;
            border: 1px solid #303847;
            border-radius: 15px;
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.2);
        }

        .about-label {
            color: #00d084;
            font-size: 12px;
            font-weight: bold;
            letter-spacing: 3px;
        }

        .about-card h1 {
            font-size: clamp(30px, 4vw, 44px);
            margin: 15px 0;
            line-height: 1.2;
        }

        .about-card h1 span {
            color: #00d084;
        }

        .about-card > p {
            color: #aab4c3;
            line-height: 1.9;
            font-size: 15px;
            margin-bottom: 15px;
        }

        .about-values {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 18px;
            margin-top: 30px;
        }

        .value-item {
            padding: 22px;
            border: 1px solid #303847;
            background: #171d29;
            border-radius: 10px;
            transition: 0.2s;
        }

        .value-item:hover {
            border-color: #00d084;
            transform: translateY(-3px);
        }

        .value-item h3 {
            color: #00d084;
            margin-top: 0;
            font-size: 16px;
        }

        .value-item p {
            color: #aab4c3;
            font-size: 13px;
            line-height: 1.7;
            margin-bottom: 0;
        }

        .about-back {
            display: inline-block;
            margin-top: 28px;
            padding: 12px 20px;
            background: #00d084;
            color: #10131a;
            border-radius: 6px;
            text-decoration: none;
            font-weight: bold;
            font-size: 13px;
            transition: 0.2s;
        }

        .about-back:hover {
            background: #00b875;
        }

        .footer {
            background: #090e15;
            border-top: 1px solid #263746;
            padding: 25px 5%;
            text-align: center;
        }

        .footer .logo {
            display: inline-block;
            margin-bottom: 12px;
        }

        .footer p {
            color: #aab4c3;
            font-size: 13px;
            margin: 7px 0;
        }

        @media (max-width: 850px) {
            .header {
                flex-direction: column;
            }

            .navbar {
                justify-content: center;
            }
        }

        @media (max-width: 650px) {
            .about-page {
                padding: 35px 5%;
            }

            .about-card {
                padding: 25px;
            }

            .about-values {
                grid-template-columns: 1fr;
            }

            .navbar {
                gap: 13px;
            }
        }
    </style>
</head>

<body>

<header class="header">

    <a href="../index.php" class="logo">
        🎮 LEVEL<span>UP</span>
    </a>

    <nav class="navbar">
        <a href="../index.php#beranda">Beranda</a>
        <a href="../produk.php">Produk</a>
        <a href="../tabel-kategori.php">Kategori</a>
        <a href="../tips-gaming.php">Tips Gaming</a>
        <a href="tentang.php" class="active">Tentang Kami</a>
        <a href="../login/login.php">Login</a>
        <a href="../keranjang.php">🛒 Keranjang</a>
        <a href="https://www.playstation.com/id-id/"
           target="_blank" rel="noopener noreferrer">
            Website Resmi ↗
        </a>
    </nav>

</header>

<main class="about-page">

    <section class="about-card">

        <span class="about-label">ABOUT LEVELUP</span>

        <h1>
            Play More.<br>
            <span>Level Higher.</span>
        </h1>

        <p>
            LevelUp Gaming Store merupakan website yang menyediakan
            informasi mengenai berbagai produk gaming, mulai dari konsol,
            game, aksesori, hingga merchandise untuk para gamer.
        </p>

        <p>
            Kami menghadirkan katalog produk dengan informasi harga,
            kategori, dan detail produk agar pengunjung lebih mudah
            mengenal pilihan perlengkapan gaming yang tersedia.
        </p>

        <div class="about-values">

            <div class="value-item">
                <h3>🎮 Produk Gaming</h3>
                <p>
                    Informasi konsol, game, dan aksesori gaming.
                </p>
            </div>

            <div class="value-item">
                <h3>💚 Mudah Dijelajahi</h3>
                <p>
                    Navigasi sederhana untuk menemukan informasi produk.
                </p>
            </div>

            <div class="value-item">
                <h3>🚀 Terus Berkembang</h3>
                <p>
                    Website yang dikembangkan untuk pengalaman gaming lebih baik.
                </p>
            </div>

        </div>

        <a href="../index.php" class="about-back">
            ← Kembali ke Beranda
        </a>

    </section>

</main>

<footer class="footer">

    <a href="../index.php" class="logo">
        🎮 LEVEL<span>UP</span>
    </a>

    <p>Play More. Level Higher.</p>
    <p>&copy; 2026 LevelUp Gaming Store.</p>

</footer>

</body>
</html>
