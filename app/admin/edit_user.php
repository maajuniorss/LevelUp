<?php
session_start();
include '../koneksi.php';
require_once '../csrf.php';

// Memastikan hanya admin yang bisa mengakses
if (
    !isset($_SESSION["login"]) ||
    !isset($_SESSION["role"]) ||
    $_SESSION["role"] != "admin"
) {
    header("Location: ../login/login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && !csrf_validate($_POST["csrf_token"] ?? "")) {
    http_response_code(403);
    exit("Permintaan tidak valid. Muat ulang halaman lalu coba lagi.");
}

// Memeriksa ID pengguna
if (!isset($_GET["id"]) || !ctype_digit($_GET["id"])) {
    header("Location: data-user.php");
    exit;
}

$id = (int) $_GET["id"];
$pesan = "";
$jenis_pesan = "";

// Mengambil data pengguna
$query = mysqli_prepare(
    $koneksi,
    "SELECT id, nama, alamat, email, no_hp, username, role
     FROM users WHERE id = ?"
);

mysqli_stmt_bind_param($query, "i", $id);
mysqli_stmt_execute($query);

$hasil = mysqli_stmt_get_result($query);
$user = mysqli_fetch_assoc($hasil);

if (!$user) {
    die("Data pengguna tidak ditemukan.");
}

// Memproses perubahan data
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $nama = trim($_POST["nama"]);
    $alamat = trim($_POST["alamat"]);
    $email = trim($_POST["email"]);
    $no_hp = trim($_POST["no_hp"]);
    $username = trim($_POST["username"]);
    $role = $_POST["role"];

    if (
        $nama == "" ||
        $alamat == "" ||
        $email == "" ||
        $no_hp == "" ||
        $username == ""
    ) {
        $pesan = "Semua kolom wajib diisi.";
        $jenis_pesan = "error";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $pesan = "Format email tidak valid.";
        $jenis_pesan = "error";

    } elseif (!in_array($role, ["admin", "user"], true)) {
        $pesan = "Role pengguna tidak valid.";
        $jenis_pesan = "error";

    } else {

        // Memeriksa username atau email duplikat
        $cek = mysqli_prepare(
            $koneksi,
            "SELECT id FROM users
             WHERE (username = ? OR email = ?)
             AND id != ?"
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

        if (mysqli_num_rows($hasil_cek) > 0) {

            $pesan = "Username atau email sudah digunakan pengguna lain.";
            $jenis_pesan = "error";

        } else {

            // Memperbarui data pengguna
            $update = mysqli_prepare(
                $koneksi,
                "UPDATE users
                 SET nama = ?, alamat = ?, email = ?,
                     no_hp = ?, username = ?, role = ?
                 WHERE id = ?"
            );

            mysqli_stmt_bind_param(
                $update,
                "ssssssi",
                $nama,
                $alamat,
                $email,
                $no_hp,
                $username,
                $role,
                $id
            );

            if (mysqli_stmt_execute($update)) {

                header("Location: data-user.php?status=berhasil");
                exit;

            } else {

                $pesan = "Gagal memperbarui data pengguna.";
                $jenis_pesan = "error";
            }
        }
    }

    // Memperbarui tampilan form setelah submit
    $user["nama"] = $nama;
    $user["alamat"] = $alamat;
    $user["email"] = $email;
    $user["no_hp"] = $no_hp;
    $user["username"] = $username;
    $user["role"] = $role;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Pengguna - LevelUp Gaming</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #10131a;
            color: #fff;
        }

        .layout {
            display: flex;
            min-height: 100vh;
        }

        .sidebar {
            width: 240px;
            background: #171d29;
            padding: 25px 18px;
            border-right: 1px solid #2a3240;
            flex-shrink: 0;
        }

        .brand {
            font-size: 23px;
            font-weight: bold;
            color: #00d084;
            margin-bottom: 8px;
        }

        .brand-info {
            color: #8993a5;
            font-size: 12px;
            margin-bottom: 35px;
        }

        .menu-title {
            color: #687386;
            font-size: 11px;
            font-weight: bold;
            margin: 20px 0 10px;
            letter-spacing: 1px;
        }

        .menu a {
            display: block;
            text-decoration: none;
            color: #b7c0ce;
            padding: 12px 14px;
            margin-bottom: 7px;
            border-radius: 7px;
            font-size: 14px;
        }

        .menu a:hover,
        .menu a.active {
            background: #203b35;
            color: #00d084;
        }

        .sidebar-bottom {
            margin-top: 45px;
            border-top: 1px solid #303846;
            padding-top: 20px;
        }

        .sidebar-bottom a {
            display: block;
            color: #b7c0ce;
            text-decoration: none;
            padding: 11px 14px;
            font-size: 14px;
        }

        .sidebar-bottom .logout {
            color: #ff7777;
        }

        .main-content {
            flex: 1;
            min-width: 0;
            padding: 30px;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            padding-bottom: 22px;
            border-bottom: 1px solid #2a3240;
            margin-bottom: 30px;
        }

        .topbar h2 {
            font-size: 21px;
        }

        .admin-name {
            color: #aab4c3;
            font-size: 13px;
        }

        .admin-name span {
            color: #00d084;
            font-weight: bold;
        }

        .page-title {
            margin-bottom: 25px;
        }

        .page-title h1 {
            font-size: 27px;
            margin-bottom: 9px;
        }

        .page-title p {
            color: #929cac;
            font-size: 14px;
        }

        .form-card {
            max-width: 700px;
            background: #19212e;
            border: 1px solid #2b3748;
            border-radius: 10px;
            padding: 25px;
        }

        .form-group {
            margin-bottom: 19px;
        }

        .form-group label {
            display: block;
            font-size: 13px;
            margin-bottom: 9px;
            color: #d4dae3;
        }

        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            background: #101722;
            color: #fff;
            border: 1px solid #364255;
            border-radius: 6px;
            padding: 12px;
            font-size: 14px;
            font-family: Arial, sans-serif;
            outline: none;
        }

        .form-group textarea {
            min-height: 90px;
            resize: vertical;
        }

        .form-group input:focus,
        .form-group textarea:focus,
        .form-group select:focus {
            border-color: #00d084;
        }

        .pesan {
            padding: 13px;
            border-radius: 6px;
            margin-bottom: 20px;
            font-size: 13px;
        }

        .pesan.error {
            background: #482329;
            color: #ffb4b4;
        }

        .button-group {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 25px;
        }

        .btn-simpan {
            background: #00d084;
            color: #10131a;
            border: none;
            border-radius: 6px;
            padding: 12px 20px;
            font-size: 13px;
            font-weight: bold;
            cursor: pointer;
            text-decoration: none;
        }

        .btn-simpan:hover {
            background: #00b875;
        }

        .btn-kembali {
            background: #303b4c;
            color: #fff;
            border-radius: 6px;
            padding: 12px 20px;
            font-size: 13px;
            text-decoration: none;
        }

        .footer {
            color: #687386;
            text-align: center;
            font-size: 12px;
            padding: 25px 0 5px;
        }

        @media (max-width: 768px) {
            .layout {
                display: block;
            }

            .sidebar {
                width: 100%;
                padding: 18px;
            }

            .brand-info {
                margin-bottom: 15px;
            }

            .menu {
                display: flex;
                flex-wrap: wrap;
                gap: 5px;
            }

            .menu-title {
                margin-top: 10px;
            }

            .menu a {
                margin-bottom: 0;
            }

            .sidebar-bottom {
                margin-top: 15px;
                padding-top: 10px;
            }

            .main-content {
                padding: 20px 15px;
            }

            .page-title h1 {
                font-size: 23px;
            }

            .form-card {
                padding: 18px;
            }
        }
    </style>
</head>

<body>

<div class="layout">

    <aside class="sidebar">

        <div class="brand">LEVELUP.</div>
        <p class="brand-info">Gaming Store Administration</p>

        <div class="menu-title">MENU UTAMA</div>

        <nav class="menu">
            <a href="produk.php">Kelola Produk</a>
            <a href="pesanan.php">Data Pesanan</a>
            <a href="data-user.php" class="active">Data Pengguna</a>
            <a href="laporan.php">Laporan Transaksi</a>
            <a href="export-database.php">Export Database</a>
        </nav>

        <div class="sidebar-bottom">
            <a href="../index.php">Lihat Website</a>
            <a href="../logout.php" class="logout">Logout</a>
        </div>

    </aside>

    <main class="main-content">

        <div class="topbar">
            <h2>Dashboard Admin</h2>

            <p class="admin-name">
                Login sebagai:
                <span><?php echo htmlspecialchars($_SESSION["nama"]); ?></span>
            </p>
        </div>

        <div class="page-title">
            <h1>Edit Pengguna</h1>
            <p>Ubah informasi akun pengguna LevelUp Gaming Store.</p>
        </div>

        <div class="form-card">

            <?php if ($pesan != "") { ?>
                <div class="pesan <?php echo $jenis_pesan; ?>">
                    <?php echo htmlspecialchars($pesan); ?>
                </div>
            <?php } ?>

            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">

                <div class="form-group">
                    <label>Nama Lengkap</label>
                    <input
                        type="text"
                        name="nama"
                        value="<?php echo htmlspecialchars($user["nama"]); ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>Username</label>
                    <input
                        type="text"
                        name="username"
                        value="<?php echo htmlspecialchars($user["username"]); ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>Email</label>
                    <input
                        type="email"
                        name="email"
                        value="<?php echo htmlspecialchars($user["email"]); ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>Nomor HP</label>
                    <input
                        type="text"
                        name="no_hp"
                        value="<?php echo htmlspecialchars($user["no_hp"]); ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>Alamat</label>
                    <textarea name="alamat" required><?php echo htmlspecialchars($user["alamat"]); ?></textarea>
                </div>

                <div class="form-group">
                    <label>Role Pengguna</label>
                    <select name="role" required>
                        <option value="user" <?php echo $user["role"] == "user" ? "selected" : ""; ?>>
                            User
                        </option>

                        <option value="admin" <?php echo $user["role"] == "admin" ? "selected" : ""; ?>>
                            Admin
                        </option>
                    </select>
                </div>

                <div class="button-group">
                    <button type="submit" class="btn-simpan">
                        Simpan Perubahan
                    </button>

                    <a href="data-user.php" class="btn-kembali">
                        Kembali
                    </a>
                </div>

            </form>

        </div>

        <div class="footer">
            &copy; <?php echo date("Y"); ?> LevelUp Gaming Store. Admin Panel.
        </div>

    </main>

</div>

</body>
</html>
