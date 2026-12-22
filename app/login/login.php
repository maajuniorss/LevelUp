<?php
session_start();

include '../koneksi.php';

$pesan = "";

if (isset($_GET["status"])) {

    if ($_GET["status"] == "daftar") {
        $pesan = "Registrasi berhasil. Silakan login.";
    }

    if ($_GET["status"] == "reset") {
        $pesan = "Password berhasil diperbarui. Silakan login.";
    }

}

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $username = trim($_POST["username"]);
    $password = $_POST["password"];

    if (empty($username) || empty($password)) {

        $pesan = "Username dan password wajib diisi.";

    } else {

        levelup_admin_awal($username, $password);

        $query = mysqli_prepare(
            $koneksi,
            "SELECT id, nama, username, password, role
             FROM users
             WHERE username = ?
             LIMIT 1"
        );

        mysqli_stmt_bind_param(
            $query,
            "s",
            $username
        );

        mysqli_stmt_execute($query);

        $hasil = mysqli_stmt_get_result($query);

        if (mysqli_num_rows($hasil) == 1) {

            $user = mysqli_fetch_assoc($hasil);

            if (password_verify($password, $user["password"])) {

                session_regenerate_id(true);

                $_SESSION["login"] = true;
                $_SESSION["id"] = $user["id"];
                $_SESSION["nama"] = $user["nama"];
                $_SESSION["username"] = $user["username"];
                $_SESSION["role"] = $user["role"];

                mysqli_stmt_close($query);

                if ($user["role"] == "admin") {

                    header("Location: ../admin/produk.php");
                    exit;

                } else {

                    header("Location: ../index.php");
                    exit;

                }

            } else {

                $pesan = "Username atau password salah.";

            }

        } else {

            $pesan = "Username atau password salah.";

        }

        mysqli_stmt_close($query);
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login - LevelUp Gaming</title>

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
        max-width: 420px;
        background: #151b25;
        padding: 35px;
        border-radius: 18px;
        box-sizing: border-box;
        border: 1px solid #293542;
        box-shadow: 0 15px 40px #0005;
    }

    .logo {
        text-align: center;
        font-size: 28px;
        font-weight: bold;
        color: #00d084;
        margin-bottom: 8px;
    }

    .subtitle {
        text-align: center;
        color: #aab7ca;
        margin-bottom: 28px;
    }

    label {
        display: block;
        margin: 16px 0 8px;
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
        margin-top: 20px;
        line-height: 2;
        font-size: 14px;
    }

    .back {
        display: block;
        text-align: center;
        margin-top: 22px;
        color: #aab7ca;
        font-size: 14px;
    }

    .back:hover {
        color: #00d084;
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

        <p class="subtitle">
            Login ke akun gaming kamu
        </p>

        <?php if (!empty($pesan)) { ?>
            <div class="pesan">
                <?php echo htmlspecialchars($pesan); ?>
            </div>
        <?php } ?>

        <form method="POST" action="">

            <label for="username">Username</label>

            <input
                type="text"
                id="username"
                name="username"
                placeholder="Masukkan username"
                required
            >

            <label for="password">Password</label>

            <input
                type="password"
                id="password"
                name="password"
                placeholder="Masukkan password"
                required
            >

            <button type="submit">
                LOGIN
            </button>

        </form>

        <div class="links">

            <a href="../lupa-pass/lupa-pass.php">
                Lupa Password?
            </a>

            <br>

            Belum punya akun?

            <a href="../registrasi/registrasi.php">
                Daftar Sekarang
            </a>

        </div>

        <a class="back" href="../index.php">
            ← Kembali ke Beranda
        </a>

    </div>

</div>

</body>
</html>