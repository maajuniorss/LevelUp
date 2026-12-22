<?php
session_start();
include 'koneksi.php';
require_once 'csrf.php';

// ==========================================
// 1. CEK LOGIN DAN ROLE
// ==========================================
if (
    !isset($_SESSION["login"]) ||
    $_SESSION["login"] !== true ||
    !isset($_SESSION["role"]) ||
    $_SESSION["role"] !== "user"
) {
    header("Location: login/login.php");
    exit;
}

$id = (int) $_SESSION["id"];
$pesan = "";
$jenis_pesan = "";

// ==========================================
// 2. AMBIL DATA PROFIL
// ==========================================
$query = mysqli_prepare(
    $koneksi,
    "SELECT nama, alamat, email, no_hp, username, password
     FROM users
     WHERE id = ?
     LIMIT 1"
);

if (!$query) {
    die("Terjadi kesalahan pada database.");
}

mysqli_stmt_bind_param($query, "i", $id);
mysqli_stmt_execute($query);

$hasil = mysqli_stmt_get_result($query);
$user = mysqli_fetch_assoc($hasil);

mysqli_stmt_close($query);

if (!$user) {
    session_destroy();
    header("Location: login/login.php");
    exit;
}

// ==========================================
// 3. PROSES UPDATE PROFIL
// ==========================================
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!csrf_validate($_POST["csrf_token"] ?? "")) {
        http_response_code(403);
        exit("Permintaan tidak valid. Muat ulang halaman profil lalu coba lagi.");
    }

    $nama = trim($_POST["nama"] ?? "");
    $username = trim($_POST["username"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $no_hp = trim($_POST["no_hp"] ?? "");
    $alamat = trim($_POST["alamat"] ?? "");

    $password_lama = $_POST["password_lama"] ?? "";
    $password_baru = $_POST["password_baru"] ?? "";
    $konfirmasi_password = $_POST["konfirmasi_password"] ?? "";

    // Validasi data wajib
    if ($nama === "" || $username === "" || $email === "") {

        $pesan = "Nama, username, dan email wajib diisi.";
        $jenis_pesan = "error";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $pesan = "Format email tidak valid.";
        $jenis_pesan = "error";

    } else {

        // ==========================================
        // 4. CEK USERNAME DAN EMAIL DUPLIKAT
        // ==========================================
        $cek = mysqli_prepare(
            $koneksi,
            "SELECT id FROM users
             WHERE (username = ? OR email = ?)
             AND id != ?
             LIMIT 1"
        );

        mysqli_stmt_bind_param(
            $cek,
            "ssi",
            $username,
            $email,
            $id
        );

        mysqli_stmt_execute($cek);
        $hasil_cek = mysqli_stmt_get_result($cek);

        $duplikat = mysqli_num_rows($hasil_cek) > 0;

        mysqli_stmt_close($cek);

        if ($duplikat) {

            $pesan = "Username atau email sudah digunakan akun lain.";
            $jenis_pesan = "error";

        } else {

            // ==========================================
            // 5. CEK APAKAH PASSWORD AKAN DIGANTI
            // ==========================================
            $ganti_password = (
                $password_lama !== "" ||
                $password_baru !== "" ||
                $konfirmasi_password !== ""
            );

            if ($ganti_password) {

                if (
                    $password_lama === "" ||
                    $password_baru === "" ||
                    $konfirmasi_password === ""
                ) {

                    $pesan = "Lengkapi semua kolom password.";
                    $jenis_pesan = "error";

                } elseif (
                    !password_verify(
                        $password_lama,
                        $user["password"]
                    )
                ) {

                    $pesan = "Password lama yang kamu masukkan salah.";
                    $jenis_pesan = "error";

                } elseif (strlen($password_baru) < 8) {

                    $pesan = "Password baru minimal 8 karakter.";
                    $jenis_pesan = "error";

                } elseif ($password_baru !== $konfirmasi_password) {

                    $pesan = "Konfirmasi password baru tidak cocok.";
                    $jenis_pesan = "error";

                } else {

                    // Hash password baru
                    $password_hash = password_hash(
                        $password_baru,
                        PASSWORD_DEFAULT
                    );

                    // Update profil beserta password
                    $update = mysqli_prepare(
                        $koneksi,
                        "UPDATE users
                         SET nama = ?,
                             username = ?,
                             email = ?,
                             no_hp = ?,
                             alamat = ?,
                             password = ?
                         WHERE id = ?"
                    );

                    if (!$update) {
                        $berhasil = false;
                    } else {

                        mysqli_stmt_bind_param(
                            $update,
                            "ssssssi",
                            $nama,
                            $username,
                            $email,
                            $no_hp,
                            $alamat,
                            $password_hash,
                            $id
                        );

                        $berhasil = mysqli_stmt_execute($update);

                        mysqli_stmt_close($update);
                    }

                    if ($berhasil) {

                        $_SESSION["nama"] = $nama;
                        $_SESSION["username"] = $username;

                        header("Location: profil.php?status=berhasil");
                        exit;

                    } else {

                        $pesan = "Profil gagal diperbarui.";
                        $jenis_pesan = "error";
                    }
                }

            } else {

                // ==========================================
                // 6. UPDATE PROFIL TANPA GANTI PASSWORD
                // ==========================================
                $update = mysqli_prepare(
                    $koneksi,
                    "UPDATE users
                     SET nama = ?,
                         username = ?,
                         email = ?,
                         no_hp = ?,
                         alamat = ?
                     WHERE id = ?"
                );

                if (!$update) {
                    $berhasil = false;
                } else {

                    mysqli_stmt_bind_param(
                        $update,
                        "sssssi",
                        $nama,
                        $username,
                        $email,
                        $no_hp,
                        $alamat,
                        $id
                    );

                    $berhasil = mysqli_stmt_execute($update);

                    mysqli_stmt_close($update);
                }

                if ($berhasil) {

                    $_SESSION["nama"] = $nama;
                    $_SESSION["username"] = $username;

                    header("Location: profil.php?status=berhasil");
                    exit;

                } else {

                    $pesan = "Profil gagal diperbarui.";
                    $jenis_pesan = "error";
                }
            }
        }
    }

    // Tampilkan kembali input apabila terjadi kesalahan
    $user["nama"] = $nama;
    $user["username"] = $username;
    $user["email"] = $email;
    $user["no_hp"] = $no_hp;
    $user["alamat"] = $alamat;
}

// ==========================================
// 7. PESAN SETELAH BERHASIL UPDATE
// ==========================================
if (
    isset($_GET["status"]) &&
    $_GET["status"] === "berhasil"
) {
    $pesan = "Profil berhasil diperbarui.";
    $jenis_pesan = "success";
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Profil Saya - LEVELUP Gaming Store</title>

    <link rel="stylesheet" href="style.css">
    <link rel="icon" type="image/png" href="gambar/favicon.png">

    <style>
        body {
            margin: 0;
            background: #10131a;
            color: #fff;
            font-family: Arial, sans-serif;
        }

        .profil-container {
            max-width: 850px;
            margin: 50px auto;
            padding: 0 20px;
        }

        .profil-header {
            margin-bottom: 25px;
        }

        .profil-header h1 {
            margin-bottom: 8px;
        }

        .profil-header p {
            color: #aab4c3;
        }

        .profil-card {
            background: #19212e;
            border: 1px solid #2b3748;
            border-radius: 14px;
            padding: 30px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 18px;
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-group.full {
            grid-column: 1 / -1;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-size: 14px;
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 12px;
            box-sizing: border-box;
            border-radius: 7px;
            background: #101722;
            color: white;
            border: 1px solid #354154;
            font-family: Arial, sans-serif;
            font-size: 14px;
        }

        .form-group textarea {
            min-height: 90px;
            resize: vertical;
        }

        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #00d084;
        }

        .section-password {
            border-top: 1px solid #354154;
            margin-top: 12px;
            padding-top: 22px;
        }

        .section-password h3 {
            margin-top: 0;
            margin-bottom: 8px;
            color: #00d084;
        }

        .section-password p {
            color: #aab4c3;
            font-size: 13px;
            margin-bottom: 20px;
        }

        .pesan {
            padding: 13px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
        }

        .pesan.success {
            background: #173c30;
            border: 1px solid #00d084;
            color: #8affca;
        }

        .pesan.error {
            background: #421f25;
            border: 1px solid #dc5555;
            color: #ffaaaa;
        }

        .button-group {
            display: flex;
            gap: 12px;
            margin-top: 10px;
        }

        .btn-simpan,
        .btn-kembali {
            padding: 12px 20px;
            border-radius: 7px;
            text-decoration: none;
            font-weight: bold;
            cursor: pointer;
            border: none;
            font-size: 14px;
            text-align: center;
        }

        .btn-simpan {
            background: #00d084;
            color: #10131a;
        }

        .btn-simpan:hover {
            background: #00b875;
        }

        .btn-kembali {
            background: #303b4c;
            color: white;
        }

        .btn-kembali:hover {
            background: #405069;
        }

        @media (max-width: 600px) {
            .form-grid {
                grid-template-columns: 1fr;
            }

            .form-group.full {
                grid-column: auto;
            }

            .profil-card {
                padding: 20px;
            }

            .button-group {
                flex-direction: column;
            }

            .button-group a,
            .button-group button {
                text-align: center;
            }
        }
    </style>
</head>

<body>

<div class="profil-container">

    <div class="profil-header">
        <h1>Profil Saya</h1>
        <p>Kelola informasi akun LEVELUP Gaming Store kamu.</p>
    </div>

    <div class="profil-card">

        <?php if ($pesan !== "") { ?>
            <div class="pesan <?php echo htmlspecialchars($jenis_pesan); ?>">
                <?php echo htmlspecialchars($pesan); ?>
            </div>
        <?php } ?>

        <form method="POST" action="">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">

            <div class="form-grid">

                <div class="form-group">
                    <label for="nama">Nama Lengkap</label>
                    <input
                        type="text"
                        id="nama"
                        name="nama"
                        value="<?php echo htmlspecialchars($user["nama"] ?? ""); ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="username">Username</label>
                    <input
                        type="text"
                        id="username"
                        name="username"
                        value="<?php echo htmlspecialchars($user["username"] ?? ""); ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="email">Email</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="<?php echo htmlspecialchars($user["email"] ?? ""); ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="no_hp">Nomor HP</label>
                    <input
                        type="text"
                        id="no_hp"
                        name="no_hp"
                        value="<?php echo htmlspecialchars($user["no_hp"] ?? ""); ?>"
                        placeholder="Masukkan nomor HP"
                    >
                </div>

                <div class="form-group full">
                    <label for="alamat">Alamat</label>
                    <textarea
                        id="alamat"
                        name="alamat"
                        placeholder="Masukkan alamat lengkap"
                    ><?php echo htmlspecialchars($user["alamat"] ?? ""); ?></textarea>
                </div>

            </div>

            <div class="section-password">

                <h3>Ganti Password</h3>
                <p>Kosongkan semua bagian password jika tidak ingin menggantinya.</p>

                <div class="form-grid">

                    <div class="form-group full">
                        <label for="password_lama">Password Lama</label>
                        <input
                            type="password"
                            id="password_lama"
                            name="password_lama"
                            placeholder="Masukkan password lama"
                            autocomplete="current-password"
                        >
                    </div>

                    <div class="form-group">
                        <label for="password_baru">Password Baru</label>
                        <input
                            type="password"
                            id="password_baru"
                            name="password_baru"
                            placeholder="Minimal 8 karakter"
                            autocomplete="new-password"
                        >
                    </div>

                    <div class="form-group">
                        <label for="konfirmasi_password">Konfirmasi Password Baru</label>
                        <input
                            type="password"
                            id="konfirmasi_password"
                            name="konfirmasi_password"
                            placeholder="Ulangi password baru"
                            autocomplete="new-password"
                        >
                    </div>

                </div>

            </div>

            <div class="button-group">

                <button type="submit" class="btn-simpan">
                    Simpan Perubahan
                </button>

                <a href="index.php" class="btn-kembali">
                    Kembali ke Beranda
                </a>

            </div>

        </form>

    </div>

</div>

</body>
</html>
