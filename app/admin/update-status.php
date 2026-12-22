<?php
session_start();
include '../koneksi.php';

// =====================================
// 1. CEK LOGIN ADMIN
// =====================================
if (
    !isset($_SESSION["login"]) ||
    !isset($_SESSION["id"]) ||
    !isset($_SESSION["role"]) ||
    $_SESSION["role"] != "admin"
) {
    header("Location: ../login/login.php");
    exit;
}

// =====================================
// 2. CEK METODE REQUEST
// =====================================
if ($_SERVER["REQUEST_METHOD"] != "POST") {
    header("Location: pesanan.php");
    exit;
}

// =====================================
// 3. VALIDASI TOKEN KEAMANAN
// =====================================
$token = $_POST["token"] ?? "";

if (
    !isset($_SESSION["token_admin"]) ||
    !hash_equals($_SESSION["token_admin"], $token)
) {
    header("Location: pesanan.php");
    exit;
}

// =====================================
// 4. AMBIL DATA DARI FORM
// =====================================
$pesanan_id = isset($_POST["id"]) ? (int) $_POST["id"] : 0;
$status_baru = trim($_POST["status"] ?? "");
$admin_id = (int) $_SESSION["id"];

if ($pesanan_id <= 0) {
    header("Location: pesanan.php");
    exit;
}

// =====================================
// 5. PROSES PERUBAHAN STATUS
// =====================================
mysqli_begin_transaction($koneksi);

try {

    // Ambil data pesanan dan kunci sementara
    $query = mysqli_prepare(
        $koneksi,
        "SELECT id, status, metode_pembayaran, status_pembayaran
         FROM pesanan
         WHERE id = ?
         FOR UPDATE"
    );

    mysqli_stmt_bind_param($query, "i", $pesanan_id);
    mysqli_stmt_execute($query);

    $hasil = mysqli_stmt_get_result($query);
    $pesanan = mysqli_fetch_assoc($hasil);

    if (!$pesanan) {
        throw new Exception("Pesanan tidak ditemukan.");
    }

    $status_lama = $pesanan["status"];
    $metode = strtolower($pesanan["metode_pembayaran"]);

    // =====================================
    // 6. CEK METODE COD
    // =====================================
    $is_cod = (
        strpos($metode, "cod") !== false ||
        strpos($metode, "cash on delivery") !== false ||
        strpos($metode, "bayar di tempat") !== false
    );

    // =====================================
    // 7. VALIDASI PERUBAHAN STATUS
    // =====================================
    $boleh_diubah = false;

    // Pesanan menunggu pembayaran
    // hanya boleh dibatalkan melalui halaman ini.
    if (
        $status_lama == "Menunggu Pembayaran" &&
        $status_baru == "Dibatalkan"
    ) {
        $boleh_diubah = true;
    }

    // Pesanan COD yang menunggu konfirmasi
    // boleh diproses oleh admin.
    elseif (
        $status_lama == "Menunggu Konfirmasi" &&
        $status_baru == "Diproses" &&
        $is_cod
    ) {
        $boleh_diubah = true;
    }

    // Pesanan menunggu konfirmasi boleh dibatalkan.
    elseif (
        $status_lama == "Menunggu Konfirmasi" &&
        $status_baru == "Dibatalkan"
    ) {
        $boleh_diubah = true;
    }

    // Pesanan diproses boleh dikirim.
    elseif (
        $status_lama == "Diproses" &&
        $status_baru == "Dikirim"
    ) {
        $boleh_diubah = true;
    }

    // Pesanan dikirim boleh diselesaikan.
    elseif (
        $status_lama == "Dikirim" &&
        $status_baru == "Selesai"
    ) {
        $boleh_diubah = true;
    }

    // =====================================
    // 8. TOLAK STATUS YANG TIDAK DIIZINKAN
    // =====================================
    if (!$boleh_diubah) {

        if ($status_lama == $status_baru) {
            mysqli_commit($koneksi);

            header(
                "Location: detail-pesanan.php?id=" .
                $pesanan_id .
                "&status=berhasil"
            );
            exit;
        }

        throw new Exception("Perubahan status tidak diizinkan.");
    }

    // =====================================
    // 9. UPDATE STATUS PESANAN
    // =====================================
    $update = mysqli_prepare(
        $koneksi,
        "UPDATE pesanan
         SET status = ?, updated_at = NOW()
         WHERE id = ?"
    );

    mysqli_stmt_bind_param(
        $update,
        "si",
        $status_baru,
        $pesanan_id
    );

    if (!mysqli_stmt_execute($update)) {
        throw new Exception("Gagal memperbarui status pesanan.");
    }

    // =====================================
    // 10. SIMPAN RIWAYAT PERUBAHAN STATUS
    // =====================================
    $jenis_perubahan = "status_pesanan";

    $keterangan = "Admin mengubah status pesanan dari " .
                  $status_lama .
                  " menjadi " .
                  $status_baru . ".";

    $riwayat = mysqli_prepare(
        $koneksi,
        "INSERT INTO riwayat_status_pesanan
        (
            pesanan_id,
            jenis_perubahan,
            status_sebelumnya,
            status_baru,
            keterangan,
            admin_id
        )
        VALUES (?, ?, ?, ?, ?, ?)"
    );

    mysqli_stmt_bind_param(
        $riwayat,
        "issssi",
        $pesanan_id,
        $jenis_perubahan,
        $status_lama,
        $status_baru,
        $keterangan,
        $admin_id
    );

    if (!mysqli_stmt_execute($riwayat)) {
        throw new Exception("Gagal menyimpan riwayat status.");
    }

    // =====================================
    // 11. SIMPAN SEMUA PERUBAHAN
    // =====================================
    mysqli_commit($koneksi);

    header(
        "Location: detail-pesanan.php?id=" .
        $pesanan_id .
        "&status=berhasil"
    );
    exit;

} catch (Exception $e) {

    mysqli_rollback($koneksi);

    header(
        "Location: detail-pesanan.php?id=" .
        $pesanan_id .
        "&status=gagal"
    );
    exit;
}
?>
