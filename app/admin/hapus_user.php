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

$id = isset($_GET["id"])
    ? (int)$_GET["id"]
    : (isset($_POST["id"]) ? (int)$_POST["id"] : 0);

if ($id <= 0) {
    header("Location: data-user.php");
    exit;
}

$pesan = "";
$user = null;
$total_pesanan = 0;

// Mengambil data pengguna
$query = mysqli_prepare(
    $koneksi,
    "SELECT id, nama, username, role FROM users WHERE id = ?"
);

mysqli_stmt_bind_param($query, "i", $id);
mysqli_stmt_execute($query);

$hasil = mysqli_stmt_get_result($query);
$user = mysqli_fetch_assoc($hasil);

if (!$user) {
    header("Location: data-user.php?status=tidak_ditemukan");
    exit;
}

// Menghitung jumlah pesanan pengguna
$query_pesanan = mysqli_prepare(
    $koneksi,
    "SELECT COUNT(*) AS total FROM pesanan WHERE user_id = ?"
);

mysqli_stmt_bind_param($query_pesanan, "i", $id);
mysqli_stmt_execute($query_pesanan);

$hasil_pesanan = mysqli_stmt_get_result($query_pesanan);
$data_pesanan = mysqli_fetch_assoc($hasil_pesanan);

$total_pesanan = (int)$data_pesanan["total"];

// Proses penghapusan
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    if (
        !isset($_POST["token"]) ||
        !isset($_SESSION["csrf_hapus_user"]) ||
        !hash_equals($_SESSION["csrf_hapus_user"], $_POST["token"])
    ) {
        $pesan = "Permintaan tidak valid. Silakan coba kembali.";

    } elseif ($user["role"] == "admin") {

        $pesan = "Akun admin tidak boleh dihapus.";

    } elseif ($total_pesanan > 0) {

        $pesan = "Pengguna tidak dapat dihapus karena masih memiliki riwayat pesanan.";

    } else {

        $hapus = mysqli_prepare(
            $koneksi,
            "DELETE FROM users WHERE id = ? AND role = 'user'"
        );

        mysqli_stmt_bind_param($hapus, "i", $id);

        if (
            mysqli_stmt_execute($hapus) &&
            mysqli_stmt_affected_rows($hapus) > 0
        ) {
            unset($_SESSION["csrf_hapus_user"]);

            header("Location: data-user.php?status=berhasil_hapus");
            exit;

        } else {
            $pesan = "Pengguna gagal dihapus. Silakan coba kembali.";
        }
    }

} else {
    $_SESSION["csrf_hapus_user"] = bin2hex(random_bytes(32));
}

$token = $_SESSION["csrf_hapus_user"] ?? "";
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hapus Pengguna - LevelUp Gaming</title>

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
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        .container {
            background: #19212e;
            border: 1px solid #2b3748;
            border-radius: 12px;
            padding: 30px;
            width: 100%;
            max-width: 480px;
        }

        h2 {
            color: #ff6666;
            margin-bottom: 15px;
        }

        p {
            color: #b7c0ce;
            font-size: 14px;
            line-height: 1.7;
            margin-bottom: 12px;
        }

        .user-info {
            background: #101722;
            border: 1px solid #364255;
            border-radius: 7px;
            padding: 15px;
            margin: 20px 0;
        }

        .user-info p {
            margin-bottom: 5px;
        }

        .warning {
            color: #ff7777;
            background: #382326;
            border: 1px solid #70383e;
            padding: 12px;
            border-radius: 7px;
            margin: 15px 0;
        }

        .success-warning {
            color: #f0c66b;
            background: #393322;
            border: 1px solid #66552d;
            padding: 12px;
            border-radius: 7px;
            margin: 15px 0;
        }

        .pesan {
            background: #382326;
            color: #ff9999;
            padding: 12px;
            border-radius: 7px;
            margin-bottom: 15px;
            font-size: 13px;
        }

        .actions {
            display: flex;
            gap: 10px;
            margin-top: 20px;
            align-items: center;
        }

        .btn {
            display: inline-block;
            border: none;
            border-radius: 6px;
            padding: 12px 18px;
            text-decoration: none;
            font-size: 13px;
            font-weight: bold;
            cursor: pointer;
            text-align: center;
        }

        .btn-batal {
            background: #303b4c;
            color: white;
            flex: 1;
        }

        .btn-hapus {
            background: #e74c3c;
            color: white;
            flex: 1;
        }

        .btn-hapus:hover {
            background: #c0392b;
        }

        .btn-disabled {
            background: #555;
            color: #ccc;
            flex: 1;
            cursor: not-allowed;
        }

        .actions form {
            flex: 1;
        }

        .actions form button {
            width: 100%;
        }
    </style>
</head>

<body>

<div class="container">

    <h2>Hapus Pengguna</h2>

    <p>Apakah kamu yakin ingin menghapus akun pengguna berikut?</p>

    <div class="user-info">
        <p>
            <strong>Nama:</strong>
            <?php echo htmlspecialchars($user["nama"]); ?>
        </p>

        <p>
            <strong>Username:</strong>
            <?php echo htmlspecialchars($user["username"]); ?>
        </p>

        <p>
            <strong>Role:</strong>
            <?php echo htmlspecialchars($user["role"]); ?>
        </p>

        <p>
            <strong>Total Pesanan:</strong>
            <?php echo $total_pesanan; ?>
        </p>
    </div>

    <?php if ($pesan != "") { ?>

        <div class="pesan">
            <?php echo htmlspecialchars($pesan); ?>
        </div>

    <?php } ?>

    <?php if ($user["role"] == "admin") { ?>

        <div class="warning">
            Akun admin tidak dapat dihapus.
        </div>

    <?php } elseif ($total_pesanan > 0) { ?>

        <div class="success-warning">
            Akun ini masih memiliki <?php echo $total_pesanan; ?> riwayat pesanan.
            Penghapusan dibatalkan agar data transaksi tetap tersimpan.
        </div>

    <?php } else { ?>

        <div class="warning">
            Perhatian! Penghapusan akun tidak dapat dibatalkan.
        </div>

    <?php } ?>

    <div class="actions">

        <a href="data-user.php" class="btn btn-batal">
            Kembali
        </a>

        <?php if ($user["role"] == "user" && $total_pesanan == 0) { ?>

            <form method="POST" action="">

                <input
                    type="hidden"
                    name="id"
                    value="<?php echo $id; ?>"
                >

                <input
                    type="hidden"
                    name="token"
                    value="<?php echo htmlspecialchars($token); ?>"
                >

                <button type="submit" class="btn btn-hapus">
                    Ya, Hapus
                </button>

            </form>

        <?php } else { ?>

            <button type="button" class="btn btn-disabled" disabled>
                Tidak Bisa Dihapus
            </button>

        <?php } ?>

    </div>

</div>

</body>
</html>
