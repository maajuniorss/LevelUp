<?php
session_start();
include '../koneksi.php';

// ==========================================
// 1. CEK ADMIN
// ==========================================
if (
    !isset($_SESSION["login"]) ||
    $_SESSION["login"] !== true ||
    !isset($_SESSION["id"]) ||
    !isset($_SESSION["role"]) ||
    $_SESSION["role"] !== "admin"
) {
    header("Location: ../login/login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: pesanan.php");
    exit;
}

// ==========================================
// 2. VALIDASI TOKEN
// ==========================================
if (
    !isset($_POST["token"]) ||
    !isset($_SESSION["token_admin"]) ||
    !hash_equals($_SESSION["token_admin"], $_POST["token"])
) {
    header("Location: pesanan.php");
    exit;
}

$admin_id = (int) $_SESSION["id"];
$pesanan_id = (int) ($_POST["id"] ?? 0);
$aksi = $_POST["aksi"] ?? "";
$catatan = trim($_POST["catatan_pembayaran"] ?? "");

if (
    $pesanan_id <= 0 ||
    !in_array($aksi, ["setujui", "tolak"], true)
) {
    header("Location: pesanan.php");
    exit;
}

if ($aksi === "tolak" && $catatan === "") {
    header("Location: detail-pesanan.php?id=" . $pesanan_id . "&verifikasi=catatan");
    exit;
}

if (strlen($catatan) > 1000) {
    header("Location: detail-pesanan.php?id=" . $pesanan_id . "&verifikasi=catatan");
    exit;
}

// ==========================================
// 3. AMBIL PESANAN
// ==========================================
mysqli_begin_transaction($koneksi);

try {

    $query = mysqli_prepare(
        $koneksi,
        "SELECT status, status_pembayaran, bukti_pembayaran
         FROM pesanan
         WHERE id = ?
         FOR UPDATE"
    );

    mysqli_stmt_bind_param($query, "i", $pesanan_id);
    mysqli_stmt_execute($query);

    $hasil = mysqli_stmt_get_result($query);
    $pesanan = mysqli_fetch_assoc($hasil);

    mysqli_stmt_close($query);

    if (!$pesanan) {
        throw new Exception("Pesanan tidak ditemukan.");
    }

    if (
        $pesanan["status"] !== "Menunggu Konfirmasi" ||
        $pesanan["status_pembayaran"] !== "Menunggu Konfirmasi" ||
        empty($pesanan["bukti_pembayaran"])
    ) {
        throw new Exception("Pesanan tidak menunggu verifikasi.");
    }

    $status_lama = $pesanan["status"];
    $pembayaran_lama = $pesanan["status_pembayaran"];

    // ==========================================
    // 4. TENTUKAN HASIL VERIFIKASI
    // ==========================================
    if ($aksi === "setujui") {

        $status_baru = "Diproses";
        $pembayaran_baru = "Diterima";
        $catatan_simpan = NULL;
        $keterangan = "Admin menyetujui bukti pembayaran.";

    } else {

        $status_baru = "Menunggu Pembayaran";
        $pembayaran_baru = "Ditolak";
        $catatan_simpan = $catatan;
        $keterangan = "Admin menolak bukti pembayaran: " . $catatan;
    }

    // ==========================================
    // 5. UPDATE PESANAN
    // ==========================================
    $update = mysqli_prepare(
        $koneksi,
        "UPDATE pesanan
         SET status = ?,
             status_pembayaran = ?,
             catatan_pembayaran = ?,
             updated_at = NOW()
         WHERE id = ?"
    );

    mysqli_stmt_bind_param(
        $update,
        "sssi",
        $status_baru,
        $pembayaran_baru,
        $catatan_simpan,
        $pesanan_id
    );

    if (!mysqli_stmt_execute($update)) {
        throw new Exception("Gagal memperbarui pembayaran.");
    }

    mysqli_stmt_close($update);

    // ==========================================
    // 6. CATAT RIWAYAT STATUS PESANAN
    // ==========================================
    $riwayat = mysqli_prepare(
        $koneksi,
        "INSERT INTO riwayat_status_pesanan
         (pesanan_id, jenis_perubahan, status_sebelumnya,
          status_baru, keterangan, admin_id)
         VALUES (?, 'status_pesanan', ?, ?, ?, ?)"
    );

    mysqli_stmt_bind_param(
        $riwayat,
        "isssi",
        $pesanan_id,
        $status_lama,
        $status_baru,
        $keterangan,
        $admin_id
    );

    if (!mysqli_stmt_execute($riwayat)) {
        throw new Exception("Gagal mencatat riwayat pesanan.");
    }

    mysqli_stmt_close($riwayat);

    // ==========================================
    // 7. CATAT RIWAYAT PEMBAYARAN
    // ==========================================
    $riwayat_bayar = mysqli_prepare(
        $koneksi,
        "INSERT INTO riwayat_status_pesanan
         (pesanan_id, jenis_perubahan, status_sebelumnya,
          status_baru, keterangan, admin_id)
         VALUES (?, 'status_pembayaran', ?, ?, ?, ?)"
    );

    mysqli_stmt_bind_param(
        $riwayat_bayar,
        "isssi",
        $pesanan_id,
        $pembayaran_lama,
        $pembayaran_baru,
        $keterangan,
        $admin_id
    );

    if (!mysqli_stmt_execute($riwayat_bayar)) {
        throw new Exception("Gagal mencatat riwayat pembayaran.");
    }

    mysqli_stmt_close($riwayat_bayar);

    mysqli_commit($koneksi);

    header("Location: detail-pesanan.php?id=" . $pesanan_id . "&verifikasi=berhasil");
    exit;

} catch (Throwable $e) {

    mysqli_rollback($koneksi);

    header("Location: detail-pesanan.php?id=" . $pesanan_id . "&verifikasi=gagal");
    exit;
}
?>
