<?php
include '../koneksi.php';

session_start();

$pesan = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $nama = trim($_POST["nama"]);
    $alamat = trim($_POST["alamat"]);
    $email = trim($_POST["email"]);
    $no_hp = trim($_POST["no_hp"]);
    $username = trim($_POST["username"]);
    $password = $_POST["password"];
    $konfirmasi = $_POST["konfirmasi"];

    if (
        empty($nama) ||
        empty($alamat) ||
        empty($email) ||
        empty($no_hp) ||
        empty($username) ||
        empty($password)
    ) {
        $pesan = "Semua kolom wajib diisi.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $pesan = "Format email tidak valid.";
    } elseif (strlen($password) < 6) {
        $pesan = "Password minimal 6 karakter.";
    } elseif ($password !== $konfirmasi) {
        $pesan = "Konfirmasi password tidak sama.";
    } else {

        // Memeriksa username dan email
        $cek = mysqli_prepare(
            $koneksi,
            "SELECT id FROM users
             WHERE username = ? OR email = ?"
        );

        mysqli_stmt_bind_param(
            $cek,
            "ss",
            $username,
            $email
        );

        mysqli_stmt_execute($cek);
        $hasil = mysqli_stmt_get_result($cek);

        if (mysqli_num_rows($hasil) > 0 || levelup_username_admin($username)) {

            $pesan = "Username atau email sudah digunakan.";

        } else {

            // Mengamankan password
            $password_hash = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            // Semua pendaftar otomatis menjadi user
            $role = "user";

            $query = mysqli_prepare(
                $koneksi,
                "INSERT INTO users
                (nama, alamat, email, no_hp, username, password, role)
                VALUES (?, ?, ?, ?, ?, ?, ?)"
            );

            mysqli_stmt_bind_param(
                $query,
                "sssssss",
                $nama,
                $alamat,
                $email,
                $no_hp,
                $username,
                $password_hash,
                $role
            );

            if (mysqli_stmt_execute($query)) {

                header("Location: ../login/login.php?status=daftar");
                exit;

            } else {

                $pesan = "Registrasi gagal. Silakan coba kembali.";

            }

            mysqli_stmt_close($query);
        }

        mysqli_stmt_close($cek);
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrasi - LevelUp Gaming</title>

    <link rel="stylesheet" href="../style.css">
    <link rel="icon" type="image/png" href="../gambar/favicon.png">

    
<style>
    body {
        margin: 0;
        font-family: Arial, sans-serif;
        background: #10131a;
        color: #ffffff;
    }

    .auth-container {
        min-height: 100vh;
        display: flex;
        justify-content: center;
        align-items: center;
        padding: 30px 20px;
        box-sizing: border-box;
    }

    .auth-card {
        width: 100%;
        max-width: 520px;
        padding: 35px;
        box-sizing: border-box;
        background: #151b25;
        border: 1px solid #293542;
        border-radius: 18px;
        box-shadow: 0 15px 40px #0005;
    }

    .logo {
        text-align: center;
        font-size: 28px;
        font-weight: bold;
        color: #00d084;
    }

    h2 {
        text-align: center;
        margin-bottom: 8px;
    }

    .subtitle {
        text-align: center;
        color: #aab7ca;
        margin-bottom: 25px;
        font-size: 14px;
    }

    label {
        display: block;
        margin: 15px 0 8px;
        font-size: 14px;
    }

    input, textarea {
        width: 100%;
        padding: 12px;
        box-sizing: border-box;
        border-radius: 8px;
        border: 1px solid #394b55;
        background: #0b1118;
        color: white;
        font-family: Arial, sans-serif;
    }

    input:focus, textarea:focus {
        border-color: #00d084;
        outline: none;
    }

    textarea {
        min-height: 75px;
        resize: vertical;
    }

    button {
        width: 100%;
        padding: 14px;
        margin-top: 25px;
        background: #00d084;
        color: #10131a;
        border: none;
        border-radius: 8px;
        font-weight: bold;
        cursor: pointer;
    }

    button:hover {
        background: #00b875;
    }

    a {
        color: #00d084;
        text-decoration: none;
    }

    a:hover {
        color: #72ffc9;
    }

    .links {
        text-align: center;
        margin-top: 20px;
        font-size: 14px;
        line-height: 1.8;
    }

    .pesan {
        background: #293b36;
        border: 1px solid #00d084;
        padding: 12px;
        border-radius: 8px;
        color: #ffffff;
        font-size: 14px;
        margin-bottom: 15px;
    }
</style>

</head>

<body>

<div class="auth-container">

    <div class="auth-card">

        <div class="logo">LEVELUP</div>

        <h2>Buat Akun Baru</h2>

        <p class="subtitle">
            Daftar dan mulai pengalaman gaming kamu!
        </p>

        <?php if (!empty($pesan)) { ?>
            <div class="pesan">
                <?php echo htmlspecialchars($pesan); ?>
            </div>
        <?php } ?>

        <form method="POST" action="">

            <label for="nama">Nama Lengkap</label>
            <input
                type="text"
                id="nama"
                name="nama"
                placeholder="Masukkan nama lengkap"
                required
            >

            <label for="alamat">Alamat</label>
            <textarea
                id="alamat"
                name="alamat"
                placeholder="Masukkan alamat"
                required
            ></textarea>

            <label for="email">E-mail</label>
            <input
                type="email"
                id="email"
                name="email"
                placeholder="nama@email.com"
                required
            >

            <label for="no_hp">Nomor HP</label>
            <input
                type="tel"
                id="no_hp"
                name="no_hp"
                placeholder="Contoh: 081234567890"
                pattern="[0-9+ -]{9,16}"
                required
            >

            <label for="username">Username</label>
            <input
                type="text"
                id="username"
                name="username"
                placeholder="Buat username"
                required
            >

            <label for="password">Password</label>
            <input
                type="password"
                id="password"
                name="password"
                placeholder="Minimal 6 karakter"
                minlength="6"
                required
            >

            <label for="konfirmasi">Konfirmasi Password</label>
            <input
                type="password"
                id="konfirmasi"
                name="konfirmasi"
                placeholder="Ulangi password"
                minlength="6"
                required
            >

            <button type="submit">
                DAFTAR SEKARANG
            </button>

        </form>

        <div class="links">

            Sudah punya akun?
            <a href="../login/login.php">Login di sini</a>

            <br>

            <a href="../index.php">
                ← Kembali ke Beranda
            </a>

        </div>

    </div>

</div>

</body>
</html>