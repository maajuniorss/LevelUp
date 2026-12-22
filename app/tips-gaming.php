<?php
session_start();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Tips Gaming | LevelUp Gaming Store</title>

    <link rel="stylesheet" href="style.css">
    <link rel="icon" type="image/png" href="gambar/favicon.png">

    <style>
        * {
            box-sizing: border-box;
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            margin: 0;
            background: #10131a;
            color: #ffffff;
            font-family: Arial, sans-serif;
        }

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
        }

        .logo {
            color: #ffffff;
            font-size: 25px;
            font-weight: 800;
            white-space: nowrap;
            letter-spacing: 1px;
            text-decoration: none;
        }

        .logo span {
            color: #00d084;
        }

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
            text-decoration: none;
            transition: 0.3s;
        }

        .navbar a:hover,
        .navbar a.active {
            color: #00d084;
        }

        .tips-page {
            background: #10131a;
            padding: 60px 7%;
            min-height: 80vh;
        }

        .tips-heading {
            text-align: center;
            margin-bottom: 40px;
        }

        .tips-eyebrow {
            color: #00d084;
            font-size: 12px;
            font-weight: 800;
            letter-spacing: 3px;
        }

        .tips-heading h1 {
            color: #ffffff;
            font-size: clamp(30px, 4vw, 44px);
            margin: 12px 0;
        }

        .tips-heading p {
            color: #aab4c3;
            max-width: 600px;
            margin: 0 auto;
            line-height: 1.8;
            font-size: 14px;
        }

        .tips-feature {
            max-width: 1150px;
            margin: 0 auto 35px;
            background: #19212e;
            border: 1px solid #303847;
            border-radius: 15px;
            overflow: hidden;
            display: grid;
            grid-template-columns: 1fr 1fr;
            color: #ffffff;
        }

        .tips-feature-image {
            min-height: 300px;
            background: linear-gradient(135deg, #174b3b, #10131a);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 100px;
        }

        .tips-feature-content {
            padding: 35px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .tips-label {
            color: #00d084;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 2px;
        }

        .tips-feature-content h2 {
            color: #ffffff;
            font-size: clamp(23px, 3vw, 32px);
            line-height: 1.3;
            margin: 14px 0;
        }

        .tips-feature-content p {
            color: #aab4c3;
            line-height: 1.8;
            font-size: 14px;
        }

        .tips-grid {
            max-width: 1150px;
            margin: auto;
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 22px;
        }

        .tips-card {
            background: #19212e;
            border: 1px solid #303847;
            border-radius: 12px;
            padding: 26px;
            transition: 0.25s;
        }

        .tips-card:hover {
            transform: translateY(-5px);
            border-color: #00d084;
        }

        .tips-icon {
            width: 55px;
            height: 55px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(0, 208, 132, 0.12);
            border: 1px solid rgba(0, 208, 132, 0.2);
            border-radius: 12px;
            font-size: 27px;
            margin-bottom: 20px;
        }

        .tips-card h3 {
            color: #00d084;
            margin: 0 0 12px;
            font-size: 17px;
        }

        .tips-card p {
            color: #aab4c3;
            font-size: 14px;
            line-height: 1.8;
            margin: 0;
        }

        .tips-reminder {
            max-width: 1150px;
            margin: 35px auto 0;
            padding: 25px;
            background: #19212e;
            border: 1px solid #00d084;
            border-radius: 12px;
            color: #aab4c3;
            line-height: 1.8;
            font-size: 14px;
        }

        .tips-reminder strong {
            color: #00d084;
        }

        .tips-back {
            display: block;
            width: fit-content;
            margin: 30px auto 0;
            text-decoration: none;
            color: #00d084;
            font-weight: bold;
            transition: 0.2s;
        }

        .tips-back:hover {
            color: #ffffff;
        }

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
            margin: 7px 0;
        }

        @media (max-width: 1000px) {
            .header {
                flex-direction: column;
            }

            .navbar {
                justify-content: center;
            }
        }

        @media (max-width: 850px) {
            .tips-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .tips-feature {
                grid-template-columns: 1fr;
            }

            .tips-feature-image {
                min-height: 200px;
            }
        }

        @media (max-width: 600px) {
            .header {
                padding: 18px 5%;
            }

            .navbar {
                gap: 14px;
            }

            .navbar a {
                font-size: 12px;
            }

            .tips-page {
                padding: 40px 5%;
            }

            .tips-heading {
                text-align: left;
            }

            .tips-grid {
                grid-template-columns: 1fr;
            }

            .tips-feature-content {
                padding: 25px;
            }
        }
    </style>
</head>

<body>

<header class="header">

    <a href="index.php" class="logo">
        🎮 LEVEL<span>UP</span>
    </a>

    <nav class="navbar">
        <a href="index.php#beranda">Beranda</a>
        <a href="produk.php">Produk</a>
        <a href="tabel-kategori.php">Kategori</a>
        <a href="tips-gaming.php" class="active">Tips Gaming</a>
        <a href="tentang/tentang.php">Tentang Kami</a>
        <a href="login/login.php">Login</a>
        <a href="keranjang.php">🛒 Keranjang</a>
    </nav>

</header>

<main class="tips-page">

    <div class="tips-heading">
        <span class="tips-eyebrow">LEVELUP GAMING GUIDE</span>

        <h1>Play Smart. Play Better.</h1>

        <p>
            Panduan sederhana untuk membantu kamu menjaga perangkat,
            meningkatkan kenyamanan, dan menikmati pengalaman gaming.
        </p>
    </div>

    <section class="tips-feature">

        <div class="tips-feature-image">🎮</div>

        <div class="tips-feature-content">

            <span class="tips-label">FEATURED ARTICLE</span>

            <h2>Bangun Setup Gaming yang Nyaman</h2>

            <p>
                Setup gaming yang baik bukan hanya soal perangkat mahal.
                Posisi duduk, pencahayaan, sirkulasi udara, dan kebiasaan
                bermain juga memengaruhi kenyamananmu.
            </p>

        </div>

    </section>

    <section class="tips-grid">

        <article class="tips-card">
            <div class="tips-icon">🧹</div>

            <h3>Rawat Konsol Secara Rutin</h3>

            <p>
                Bersihkan debu pada bagian luar konsol dengan kain lembut.
                Pastikan ventilasi tidak tertutup dan ikuti panduan
                perawatan dari produsen.
            </p>
        </article>

        <article class="tips-card">
            <div class="tips-icon">🌬️</div>

            <h3>Jaga Sirkulasi Udara</h3>

            <p>
                Letakkan konsol di area yang memiliki ruang untuk
                membuang udara panas. Hindari menutup ventilasi
                atau meletakkannya di ruang yang terlalu sempit.
            </p>
        </article>

        <article class="tips-card">
            <div class="tips-icon">🪑</div>

            <h3>Atur Posisi Duduk</h3>

            <p>
                Gunakan posisi duduk yang nyaman, jaga punggung tetap
                tersangga, dan sesuaikan tinggi layar agar leher
                tidak terus-menerus menunduk.
            </p>
        </article>

        <article class="tips-card">
            <div class="tips-icon">⏱️</div>

            <h3>Ambil Waktu Istirahat</h3>

            <p>
                Beristirahatlah secara berkala, berdiri sejenak,
                lakukan peregangan ringan, dan alihkan pandangan
                dari layar secara teratur.
            </p>
        </article>

        <article class="tips-card">
            <div class="tips-icon">🎧</div>

            <h3>Gunakan Headset dengan Bijak</h3>

            <p>
                Atur volume headset pada tingkat yang nyaman.
                Hindari mendengarkan suara terlalu keras dalam
                waktu yang lama.
            </p>
        </article>

        <article class="tips-card">
            <div class="tips-icon">🔐</div>

            <h3>Amankan Akun Gaming</h3>

            <p>
                Gunakan kata sandi yang kuat dan unik, aktifkan
                autentikasi dua faktor jika tersedia, serta jangan
                membagikan kode verifikasi kepada orang lain.
            </p>
        </article>

    </section>

    <div class="tips-reminder">
        <strong>LEVELUP REMINDER</strong><br>
        Gaming yang menyenangkan dimulai dari perangkat yang terawat,
        kebiasaan yang sehat, dan keamanan akun yang terjaga.
    </div>

    <a href="index.php" class="tips-back">
        ← Kembali ke Beranda
    </a>

</main>

<footer class="footer">

    <a href="index.php" class="logo">
        🎮 LEVEL<span>UP</span>
    </a>

    <p>Play More. Level Higher.</p>
    <p>&copy; 2026 LevelUp Gaming Store.</p>

</footer>

</body>
</html>
