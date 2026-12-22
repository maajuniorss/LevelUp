<?php

include '../koneksi.php';

$pesan = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $username = trim($_POST["username"]);
    $no_hp = trim($_POST["no_hp"]);
    $password_baru = $_POST["password_baru"];
    $konfirmasi = $_POST["konfirmasi"];

    if (
        empty($username) ||
        empty($no_hp) ||
        empty($password_baru) ||
        empty($konfirmasi)
    ) {

        $pesan = "Semua kolom wajib diisi.";

    } elseif (strlen($password_baru) < 6) {

        $pesan = "Password minimal 6 karakter.";

    } elseif ($password_baru !== $konfirmasi) {

        $pesan = "Konfirmasi password tidak sama.";

    } else {

        // Memeriksa username dan nomor HP
        $cek = mysqli_prepare(
            $koneksi,
            "SELECT id FROM users
             WHERE username = ? AND no_hp = ? AND role = 'user'
             LIMIT 1"
        );

        mysqli_stmt_bind_param(
            $cek,
            "ss",
            $username,
            $no_hp
        );

        mysqli_stmt_execute($cek);

        $hasil = mysqli_stmt_get_result($cek);

        if (mysqli_num_rows($hasil) == 1) {

            $user = mysqli_fetch_assoc($hasil);

            // Membuat hash password baru
            $password_hash = password_hash(
                $password_baru,
                PASSWORD_DEFAULT
            );

            // Memperbarui password
            $update = mysqli_prepare(
                $koneksi,
                "UPDATE users SET password = ? WHERE id = ?"
            );

            mysqli_stmt_bind_param(
                $update,
                "si",
                $password_hash,
                $user["id"]
            );

            if (mysqli_stmt_execute($update)) {

                header("Location: ../login/login.php?status=reset");
                exit;

            } else {

                $pesan = "Password gagal diperbarui.";

            }

            mysqli_stmt_close($update);

        } else {

            $pesan = "Username atau nomor HP tidak sesuai.";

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

    <title>Lupa Password - LevelUp Gaming</title>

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
        padding: 25px;
        box-sizing: border-box;
    }

    .auth-card {
        width: 100%;
        max-width: 430px;
        padding: 35px;
        box-sizing: border-box;
        background: #151b25;
        border: 1px solid #293542;
        border-radius: 18px;
        box-shadow: 0 15px 40px #0005;
    }

    .logo {
        text-align: center;
        font-size: 27px;
        font-weight: bold;
        color: #00d084;
    }

    h2 {
        text-align: center;
        margin-top: 25px;
    }

    .subtitle {
        text-align: center;
        color: #aab7ca;
        line-height: 1.6;
        font-size: 14px;
    }

    label {
        display: block;
        margin: 18px 0 8px;
        font-size: 14px;
    }

    input {
        width: 100%;
        padding: 13px;
        box-sizing: border-box;
        border-radius: 8px;
        border: 1px solid #394b55;
        background: #0b1118;
        color: white;
        outline: none;
        font-family: Arial, sans-serif;
    }

    input:focus {
        border-color: #00d084;
    }

    button {
        width: 100%;
        padding: 14px;
        margin-top: 24px;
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
        text-decoration: underline;
    }

    .links {
        text-align: center;
        margin-top: 22px;
        font-size: 14px;
    }

    .pesan {
        background: #293b36;
        border: 1px solid #00d084;
        padding: 12px;
        border-radius: 8px;
        margin-bottom: 15px;
        font-size: 14px;
    }
</style>


</head>

<body>

<div class="auth-container">

    <div class="auth-card">

        <div class="logo">LEVELUP</div>

        <h2>Lupa Password?</h2>

        <p class="subtitle">
            Masukkan username dan nomor HP yang terdaftar,
            kemudian buat password baru.
        </p>

        <?php if (!empty($pesan)) { ?>

            <div class="pesan">
                <?php echo htmlspecialchars($pesan); ?>
            </div>

        <?php } ?>

        <form method="POST" action="">

            <label for="username">
                Username
            </label>

            <input
                type="text"
                id="username"
                name="username"
                placeholder="Masukkan username"
                required
            >

            <label for="no_hp">
                Nomor HP
            </label>

            <input
                type="tel"
                id="no_hp"
                name="no_hp"
                placeholder="Contoh: 081234567890"
                pattern="[0-9+ -]{9,16}"
                required
            >

            <label for="password_baru">
                Password Baru
            </label>

            <input
                type="password"
                id="password_baru"
                name="password_baru"
                placeholder="Buat password baru"
                minlength="6"
                required
            >

            <label for="konfirmasi">
                Konfirmasi Password Baru
            </label>

            <input
                type="password"
                id="konfirmasi"
                name="konfirmasi"
                placeholder="Ulangi password baru"
                minlength="6"
                required
            >

            <button type="submit">
                BUAT PASSWORD BARU
            </button>

        </form>

        <div class="links">

            <a href="../login/login.php">
                ← Kembali ke Login
            </a>

        </div>

    </div>

</div>

</body>
</html>