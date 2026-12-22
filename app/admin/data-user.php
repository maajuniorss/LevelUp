<?php
session_start();
include '../koneksi.php';

// Memastikan hanya admin yang bisa mengakses
if (
    !isset($_SESSION["login"]) ||
    $_SESSION["login"] !== true ||
    !isset($_SESSION["role"]) ||
    $_SESSION["role"] != "admin"
) {
    header("Location: ../login/login.php");
    exit;
}

$cari = isset($_GET["cari"]) ? trim($_GET["cari"]) : "";
$filter_role = isset($_GET["role"]) ? $_GET["role"] : "";

if (!in_array($filter_role, ["", "admin", "user"], true)) {
    $filter_role = "";
}

// Mengambil data pengguna
$query = mysqli_prepare(
    $koneksi,
    "SELECT id, nama, alamat, email, no_hp, username, role
     FROM users
     WHERE (
        ? = ''
        OR nama LIKE CONCAT('%', ?, '%')
        OR username LIKE CONCAT('%', ?, '%')
     )
     AND (
        ? = ''
        OR role = ?
     )
     ORDER BY id DESC"
);

mysqli_stmt_bind_param(
    $query,
    "sssss",
    $cari,
    $cari,
    $cari,
    $filter_role,
    $filter_role
);

mysqli_stmt_execute($query);
$hasil = mysqli_stmt_get_result($query);
$total_user = mysqli_num_rows($hasil);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Pengguna - LevelUp Gaming</title>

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

        .sidebar-bottom a:hover {
            color: #00d084;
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

        .summary-card {
            background: #19212e;
            border: 1px solid #2b3748;
            border-radius: 10px;
            padding: 22px;
            max-width: 320px;
            margin-bottom: 30px;
        }

        .summary-card p {
            color: #aab4c3;
            font-size: 13px;
            margin-bottom: 12px;
        }

        .summary-card h2 {
            font-size: 30px;
            color: #00d084;
        }

        .product-section {
            background: #19212e;
            border: 1px solid #2b3748;
            border-radius: 10px;
            overflow: hidden;
        }

        .section-header {
            padding: 20px;
            border-bottom: 1px solid #303b4c;
        }

        .section-header h3 {
            font-size: 17px;
        }

        .section-header p {
            color: #929cac;
            font-size: 12px;
            margin-top: 6px;
        }

        .filter-form {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            padding: 20px;
            border-bottom: 1px solid #303b4c;
        }

        .filter-form input,
        .filter-form select {
            background: #101722;
            color: #fff;
            border: 1px solid #364255;
            border-radius: 6px;
            padding: 11px 13px;
            font-size: 13px;
            outline: none;
        }

        .filter-form input {
            flex: 1;
            min-width: 200px;
        }

        .filter-form select {
            min-width: 150px;
        }

        .filter-form input:focus,
        .filter-form select:focus {
            border-color: #00d084;
        }

        .filter-form button {
            background: #00d084;
            color: #10131a;
            border: none;
            border-radius: 6px;
            padding: 11px 17px;
            font-weight: bold;
            cursor: pointer;
        }

        .filter-form button:hover {
            background: #00b875;
        }

        .btn-reset {
            display: inline-block;
            background: #303b4c;
            color: #fff;
            text-decoration: none;
            padding: 11px 16px;
            border-radius: 6px;
            font-size: 13px;
        }

        .btn-edit {
            display: inline-block;
            background: #00d084;
            color: #10131a;
            text-decoration: none;
            padding: 8px 13px;
            border-radius: 5px;
            font-size: 12px;
            font-weight: bold;
        }

        .btn-edit:hover {
            background: #00b875;
        }

        .btn-hapus {
            display: inline-block;
            background: #e74c3c;
            color: white;
            text-decoration: none;
            padding: 8px 13px;
            border-radius: 5px;
            font-size: 12px;
            font-weight: bold;
            margin-left: 5px;
        }

        .btn-hapus:hover {
            background: #c0392b;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1050px;
        }

        th, td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #303b4c;
            font-size: 13px;
        }

        th {
            background: #202a39;
            color: #00d084;
            font-size: 12px;
            white-space: nowrap;
        }

        td {
            color: #d4dae3;
        }

        tr:hover td {
            background: #202a39;
        }

        .role {
            display: inline-block;
            padding: 6px 11px;
            border-radius: 5px;
            font-size: 11px;
            font-weight: bold;
        }

        .role-admin {
            background: #eabf43;
            color: #171717;
        }

        .role-user {
            background: #3478f6;
            color: white;
        }

        .kosong {
            text-align: center;
            padding: 35px;
            color: #929cac;
        }

        .alert {
            padding: 13px 16px;
            border-radius: 7px;
            margin-bottom: 20px;
            font-size: 13px;
        }

        .alert-success {
            background: #203b35;
            color: #00d084;
            border: 1px solid #28634f;
        }

        .alert-error {
            background: #382326;
            color: #ff9999;
            border: 1px solid #70383e;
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

            .filter-form {
                flex-direction: column;
            }

            .filter-form input,
            .filter-form select {
                width: 100%;
            }

            .filter-form button,
            .btn-reset {
                text-align: center;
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
            <h1>Data Pengguna</h1>
            <p>Kelola dan pantau seluruh pengguna LevelUp Gaming Store.</p>
        </div>

        <?php if (isset($_GET["status"]) && $_GET["status"] == "berhasil_hapus") { ?>
            <div class="alert alert-success">
                Pengguna berhasil dihapus.
            </div>
        <?php } ?>

        <?php if (isset($_GET["status"]) && $_GET["status"] == "tidak_ditemukan") { ?>
            <div class="alert alert-error">
                Pengguna tidak ditemukan.
            </div>
        <?php } ?>

        <div class="summary-card">
            <p>Jumlah Pengguna Ditemukan</p>
            <h2><?php echo $total_user; ?></h2>
        </div>

        <section class="product-section">

            <div class="section-header">
                <h3>Daftar Pengguna</h3>
                <p>Seluruh akun yang terdaftar dalam database.</p>
            </div>

            <form method="GET" action="" class="filter-form">

                <input
                    type="text"
                    name="cari"
                    placeholder="Cari nama atau username..."
                    value="<?php echo htmlspecialchars($cari); ?>"
                >

                <select name="role">
                    <option value="" <?php echo $filter_role == "" ? "selected" : ""; ?>>
                        Semua Role
                    </option>

                    <option value="admin" <?php echo $filter_role == "admin" ? "selected" : ""; ?>>
                        Admin
                    </option>

                    <option value="user" <?php echo $filter_role == "user" ? "selected" : ""; ?>>
                        User
                    </option>
                </select>

                <button type="submit">Cari</button>

                <a href="data-user.php" class="btn-reset">Reset</a>

            </form>

            <div class="table-wrapper">

                <table>

                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Nomor HP</th>
                            <th>Alamat</th>
                            <th>Role</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php
                        $no = 1;

                        if ($total_user > 0) {
                            while ($user = mysqli_fetch_assoc($hasil)) {
                        ?>

                        <tr>
                            <td><?php echo $no++; ?></td>

                            <td>
                                <?php echo htmlspecialchars($user["nama"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($user["username"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($user["email"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($user["no_hp"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($user["alamat"]); ?>
                            </td>

                            <td>
                                <?php if ($user["role"] == "admin") { ?>
                                    <span class="role role-admin">ADMIN</span>
                                <?php } else { ?>
                                    <span class="role role-user">USER</span>
                                <?php } ?>
                            </td>

                            <td>
                                <a
                                    href="edit_user.php?id=<?php echo (int)$user["id"]; ?>"
                                    class="btn-edit"
                                >
                                    Edit
                                </a>

                                <?php if ($user["role"] == "user") { ?>
                                    <a
                                        href="hapus_user.php?id=<?php echo (int)$user["id"]; ?>"
                                        class="btn-hapus"
                                    >
                                        Hapus
                                    </a>
                                <?php } ?>
                            </td>
                        </tr>

                        <?php
                            }
                        } else {
                        ?>

                        <tr>
                            <td colspan="8" class="kosong">
                                Pengguna tidak ditemukan.
                            </td>
                        </tr>

                        <?php } ?>

                    </tbody>

                </table>

            </div>

        </section>

        <div class="footer">
            &copy; <?php echo date("Y"); ?> LevelUp Gaming Store. Admin Panel.
        </div>

    </main>

</div>

</body>
</html>
