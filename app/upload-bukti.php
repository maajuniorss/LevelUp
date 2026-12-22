<?php
session_start();
include 'koneksi.php';

// ==========================================
// 1. CEK LOGIN USER
// ==========================================
if (
    !isset($_SESSION["login"]) ||
    $_SESSION["login"] !== true ||
    !isset($_SESSION["id"]) ||
    !isset($_SESSION["role"]) ||
    $_SESSION["role"] !== "user"
) {
    header("Location: login/login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: riwayat-pesanan.php");
    exit;
}

// ==========================================
// 2. VALIDASI TOKEN
// ==========================================
if (
    !isset($_POST["token"]) ||
    !isset($_SESSION["token_upload"]) ||
    !hash_equals($_SESSION["token_upload"], $_POST["token"])
) {
    header("Location: riwayat-pesanan.php?upload=gagal");
    exit;
}

$user_id = (int) $_SESSION["id"];
$pesanan_id = (int) ($_POST["pesanan_id"] ?? 0);

if ($pesanan_id <= 0 || !isset($_FILES["bukti_pembayaran"])) {
    header("Location: riwayat-pesanan.php?upload=gagal");
    exit;
}

// ==========================================
// 3. AMBIL PESANAN MILIK USER
// ==========================================
$query = mysqli_prepare(
    $koneksi,
    "SELECT id, status, status_pembayaran,
            metode_pembayaran, bukti_pembayaran
     FROM pesanan
     WHERE id = ? AND user_id = ?
     LIMIT 1"
);

mysqli_stmt_bind_param($query, "ii", $pesanan_id, $user_id);
mysqli_stmt_execute($query);

$hasil = mysqli_stmt_get_result($query);
$pesanan = mysqli_fetch_assoc($hasil);

mysqli_stmt_close($query);

if (!$pesanan) {
    header("Location: riwayat-pesanan.php?upload=gagal");
    exit;
}

// ==========================================
// 4. VALIDASI STATUS PESANAN
// ==========================================
if ($pesanan["status"] !== "Menunggu Pembayaran") {
    header("Location: riwayat-pesanan.php?upload=status");
    exit;
}

// Upload hanya boleh untuk pembayaran yang belum dibayar
// atau pembayaran yang sebelumnya ditolak.
if (!in_array(
    $pesanan["status_pembayaran"],
    ["Menunggu Pembayaran", "Ditolak"],
    true
)) {
    header("Location: riwayat-pesanan.php?upload=status");
    exit;
}

// COD tidak membutuhkan bukti pembayaran
$metode = strtolower($pesanan["metode_pembayaran"]);

$is_cod = (
    strpos($metode, "cod") !== false ||
    strpos($metode, "cash on delivery") !== false ||
    strpos($metode, "bayar di tempat") !== false
);

if ($is_cod) {
    header("Location: riwayat-pesanan.php?upload=cod");
    exit;
}

// ==========================================
// 5. VALIDASI FILE
// ==========================================
$file = $_FILES["bukti_pembayaran"];

if ($file["error"] !== UPLOAD_ERR_OK) {
    header("Location: riwayat-pesanan.php?upload=gagal");
    exit;
}

if ($file["size"] <= 0 || $file["size"] > 2 * 1024 * 1024) {
    header("Location: riwayat-pesanan.php?upload=ukuran");
    exit;
}

if (!is_uploaded_file($file["tmp_name"])) {
    header("Location: riwayat-pesanan.php?upload=gagal");
    exit;
}

// Periksa MIME file
if (!function_exists("finfo_open")) {
    header("Location: riwayat-pesanan.php?upload=gagal");
    exit;
}

$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime = finfo_file($finfo, $file["tmp_name"]);
finfo_close($finfo);

$tipe_diizinkan = [
    "image/jpeg" => "jpg",
    "image/png"  => "png",
    "image/webp" => "webp"
];

if (!isset($tipe_diizinkan[$mime])) {
    header("Location: riwayat-pesanan.php?upload=tipe");
    exit;
}

// Pastikan file benar-benar gambar
if (getimagesize($file["tmp_name"]) === false) {
    header("Location: riwayat-pesanan.php?upload=tipe");
    exit;
}

// ==========================================
// 6. SIMPAN FILE
// ==========================================
$nama_file = "bukti_" .
    bin2hex(random_bytes(16)) .
    "." . $tipe_diizinkan[$mime];

$path_database = "uploads/bukti_pembayaran/" . $nama_file;

if (!simpan_file($path_database, $mime, $file["tmp_name"], $user_id)) {
    header("Location: riwayat-pesanan.php?upload=gagal");
    exit;
}

// ==========================================
// 7. UPDATE DATABASE DAN CATAT RIWAYAT
// ==========================================
$status_lama = $pesanan["status"];
$pembayaran_lama = $pesanan["status_pembayaran"];
$bukti_lama = $pesanan["bukti_pembayaran"];

mysqli_begin_transaction($koneksi);

try {

    $status_baru = "Menunggu Konfirmasi";
    $pembayaran_baru = "Menunggu Konfirmasi";

    $update = mysqli_prepare(
        $koneksi,
        "UPDATE pesanan
         SET bukti_pembayaran = ?,
             tanggal_pembayaran = NOW(),
             status = ?,
             status_pembayaran = ?,
             catatan_pembayaran = NULL,
             updated_at = NOW()
         WHERE id = ?
           AND user_id = ?
           AND status = 'Menunggu Pembayaran'"
    );

    mysqli_stmt_bind_param(
        $update,
        "sssii",
        $path_database,
        $status_baru,
        $pembayaran_baru,
        $pesanan_id,
        $user_id
    );

    if (
        !mysqli_stmt_execute($update) ||
        mysqli_stmt_affected_rows($update) !== 1
    ) {
        throw new Exception("Gagal memperbarui pesanan.");
    }

    mysqli_stmt_close($update);

    // Catat perubahan status pesanan
    $keterangan_pesanan = "User mengunggah bukti pembayaran.";

    $riwayat = mysqli_prepare(
        $koneksi,
        "INSERT INTO riwayat_status_pesanan
         (pesanan_id, jenis_perubahan, status_sebelumnya,
          status_baru, keterangan, admin_id)
         VALUES (?, 'status_pesanan', ?, ?, ?, NULL)"
    );

    mysqli_stmt_bind_param(
        $riwayat,
        "isss",
        $pesanan_id,
        $status_lama,
        $status_baru,
        $keterangan_pesanan
    );

    if (!mysqli_stmt_execute($riwayat)) {
        throw new Exception("Gagal mencatat riwayat pesanan.");
    }

    mysqli_stmt_close($riwayat);

    // Catat perubahan status pembayaran
    $keterangan_pembayaran = "Bukti pembayaran berhasil diunggah oleh user.";

    $riwayat_bayar = mysqli_prepare(
        $koneksi,
        "INSERT INTO riwayat_status_pesanan
         (pesanan_id, jenis_perubahan, status_sebelumnya,
          status_baru, keterangan, admin_id)
         VALUES (?, 'status_pembayaran', ?, ?, ?, NULL)"
    );

    mysqli_stmt_bind_param(
        $riwayat_bayar,
        "isss",
        $pesanan_id,
        $pembayaran_lama,
        $pembayaran_baru,
        $keterangan_pembayaran
    );

    if (!mysqli_stmt_execute($riwayat_bayar)) {
        throw new Exception("Gagal mencatat riwayat pembayaran.");
    }

    mysqli_stmt_close($riwayat_bayar);

    mysqli_commit($koneksi);

    // Hapus bukti sebelumnya setelah update berhasil
    if (
        !empty($bukti_lama) &&
        strpos($bukti_lama, "uploads/bukti_pembayaran/") === 0
    ) {
        hapus_file($bukti_lama);
    }

    unset($_SESSION["token_upload"]);

    header("Location: riwayat-pesanan.php?upload=berhasil");
    exit;

} catch (Throwable $e) {

    mysqli_rollback($koneksi);

    hapus_file($path_database);

    header("Location: riwayat-pesanan.php?upload=gagal");
    exit;
}
?>
