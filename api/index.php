<?php
/** Pintu masuk tunggal di Vercel: meneruskan URL ke halaman di folder app/. */

set_exception_handler(function (Throwable $e): void {
    error_log("LEVELUP: " . get_class($e) . ": " . $e->getMessage() . " di " . $e->getFile() . ":" . $e->getLine());
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    http_response_code(500);
    header("Content-Type: text/html; charset=UTF-8");
    $pesan = "Terjadi kesalahan. Silakan coba lagi sebentar lagi.";
    if ($e->getMessage() === "LEVELUP_ENV_KOSONG") {
        $pesan = "Database belum tersambung. Isi TIDB_HOST, TIDB_USER, dan TIDB_PASSWORD di Vercel, lalu Redeploy.";
    } elseif ($e instanceof mysqli_sql_exception && in_array($e->getCode(), [1045, 2002, 2006], true)) {
        $pesan = "Tidak bisa masuk ke database. Periksa variabel TIDB_* di Vercel, lalu Redeploy.";
    }
    echo "<!DOCTYPE html><html lang=\"id\"><meta charset=\"UTF-8\"><title>LevelUp Gaming</title>"
        . "<body style=\"font-family:Arial;background:#10131a;color:#fff;text-align:center;padding:80px 20px\">"
        . "<h1 style=\"color:#00d084\">LevelUp Gaming</h1><p>" . $pesan . "</p></body></html>";
});

(function (): void {
    $app = realpath(__DIR__ . "/../app");
    $publik = realpath(__DIR__ . "/../public");
    $url = rawurldecode(parse_url($_SERVER["REQUEST_URI"] ?? "/", PHP_URL_PATH) ?: "/");
    $path = ltrim($url, "/");

    // File statis: di Vercel dilayani CDN, blok ini dipakai saat tes di komputer sendiri.
    $statis = $publik ? realpath($publik . "/" . $path) : false;
    if ($path !== "" && $statis && is_file($statis) && strpos($statis, $publik . "/") === 0) {
        $tipe = ["css" => "text/css", "jpg" => "image/jpeg", "png" => "image/png", "webp" => "image/webp"];
        header("Content-Type: " . ($tipe[pathinfo($statis, PATHINFO_EXTENSION)] ?? "application/octet-stream"));
        readfile($statis);
        exit;
    }

    if (preg_match('#^uploads/(produk|bukti_pembayaran)/[A-Za-z0-9._-]+$#', $path)) {
        require_once $app . "/bootstrap.php";
        kirim_file($path);
        exit;
    }

    if ($path === "") {
        $path = "index.php";
    } elseif ($path === "admin" || $path === "admin/") {
        header("Location: /admin/produk.php");
        exit;
    }

    $file = realpath($app . "/" . $path);
    $internal = ["bootstrap.php", "koneksi.php", "csrf.php"];
    if (
        !$file || !is_file($file) || strpos($file, $app . "/") !== 0 ||
        substr($file, -4) !== ".php" || in_array(basename($file), $internal, true)
    ) {
        http_response_code(404);
        header("Content-Type: text/html; charset=UTF-8");
        exit("<h1>404</h1><p>Halaman tidak ditemukan. <a href=\"/\">Kembali ke Beranda</a></p>");
    }

    chdir(dirname($file)); // supaya include '../koneksi.php' tetap jalan
    require_once $app . "/bootstrap.php";
    $GLOBALS["LEVELUP_HALAMAN"] = $file;
})();

require $GLOBALS["LEVELUP_HALAMAN"];
