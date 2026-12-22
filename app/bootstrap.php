<?php
/**
 * Inti LEVELUP untuk Vercel: koneksi database, instalasi tabel otomatis,
 * session di database, dan penyimpanan file upload di database.
 */

date_default_timezone_set("Asia/Jakarta");

function levelup_env(array $nama, string $default = ""): string
{
    foreach ($nama as $n) {
        $nilai = getenv($n);
        if ($nilai !== false && trim($nilai) !== "") {
            return trim($nilai);
        }
    }
    return $default;
}

function levelup_db(): mysqli
{
    static $db = null;
    if ($db instanceof mysqli) {
        return $db;
    }

    $host = levelup_env(["TIDB_HOST", "DB_HOST"]);
    $port = (int) levelup_env(["TIDB_PORT", "DB_PORT"], "4000");
    $user = levelup_env(["TIDB_USER", "DB_USER"]);
    $pass = levelup_env(["TIDB_PASSWORD", "DB_PASSWORD"]);
    $nama = levelup_env(["TIDB_DATABASE", "DB_NAME"], "levelup");

    if ($host === "" || $user === "") {
        throw new RuntimeException("LEVELUP_ENV_KOSONG");
    }

    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    $sambung = function (?string $database) use ($host, $port, $user, $pass): mysqli {
        $c = mysqli_init();
        $c->options(MYSQLI_OPT_CONNECT_TIMEOUT, 10);
        $c->options(MYSQLI_INIT_COMMAND, "SET time_zone = '+07:00'");
        $flag = 0;
        // SSL selalu aktif, kecuali database lokal di komputer sendiri.
        if (!in_array($host, ["localhost", "127.0.0.1"], true)) {
            $c->ssl_set(null, null, dirname(__DIR__) . "/database/cacert.pem", null, null);
            $flag = MYSQLI_CLIENT_SSL;
        }
        $c->real_connect($host, $user, $pass, $database, $port, null, $flag);
        $c->set_charset("utf8mb4");
        return $c;
    };

    try {
        $db = $sambung($nama);
    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() !== 1049) { // 1049 = database belum ada
            throw $e;
        }
        $c = $sambung(null);
        $aman = "`" . str_replace("`", "``", $nama) . "`";
        $c->query("CREATE DATABASE IF NOT EXISTS $aman CHARACTER SET utf8mb4");
        $c->select_db($nama);
        $db = $c;
    }

    return $db;
}

/** Membuat semua tabel dan produk awal. Aman dijalankan berulang. */
function levelup_pasang(): void
{
    $db = levelup_db();
    $dir = dirname(__DIR__) . "/database/";

    $sql = preg_replace('/^\s*--.*$/m', "", file_get_contents($dir . "schema.sql"));
    $sessions = "";
    foreach (array_filter(array_map("trim", explode(";", $sql))) as $perintah) {
        if (strpos($perintah, "EXISTS sessions") !== false) {
            $sessions = $perintah;
            continue;
        }
        $db->query($perintah);
    }

    $jumlah = (int) $db->query("SELECT COUNT(*) AS n FROM produk")->fetch_assoc()["n"];
    if ($jumlah === 0) {
        $db->query(rtrim(trim(file_get_contents($dir . "produk-awal.sql")), ";"));
    }

    $db->query($sessions);
}

/**
 * Login admin pertama: akun dibuat dari ADMIN_USERNAME dan ADMIN_PASSWORD.
 * Hanya berjalan jika username tersebut belum ada di database.
 */
function levelup_admin_awal(string $username, string $password): void
{
    $u = levelup_env(["ADMIN_USERNAME"]);
    $p = levelup_env(["ADMIN_PASSWORD"]);
    if ($u === "" || strlen($p) < 8 || strcasecmp($u, $username) !== 0 || !hash_equals($p, $password)) {
        return;
    }
    $email = "admin@levelup.invalid";
    $hash = password_hash($p, PASSWORD_DEFAULT);
    $q = levelup_db()->prepare(
        "INSERT IGNORE INTO users (nama, alamat, email, no_hp, username, password, role)
         VALUES ('Administrator', '-', ?, '-', ?, ?, 'admin')"
    );
    $q->bind_param("sss", $email, $u, $hash);
    $q->execute();
}

function levelup_username_admin(string $username): bool
{
    $u = levelup_env(["ADMIN_USERNAME"]);
    return $u !== "" && strcasecmp($u, trim($username)) === 0;
}

// ---------------------------------------------------------------- File upload

function simpan_file(string $path, string $mime, string $tmp, ?int $user_id = null): bool
{
    if (!is_uploaded_file($tmp)) {
        return false;
    }
    $isi = file_get_contents($tmp);
    if ($isi === false || $isi === "") {
        return false;
    }
    $q = levelup_db()->prepare("INSERT INTO file_upload (path, mime, isi, user_id) VALUES (?, ?, ?, ?)");
    $q->bind_param("sssi", $path, $mime, $isi, $user_id);
    return $q->execute();
}

function hapus_file(?string $path): void
{
    if (!$path || strpos($path, "uploads/") !== 0) {
        return;
    }
    $q = levelup_db()->prepare("DELETE FROM file_upload WHERE path = ?");
    $q->bind_param("s", $path);
    $q->execute();
}

function file_ada(?string $path): bool
{
    if (!$path) {
        return false;
    }
    if (is_file(dirname(__DIR__) . "/public/" . $path)) {
        return true;
    }
    $q = levelup_db()->prepare("SELECT 1 FROM file_upload WHERE path = ?");
    $q->bind_param("s", $path);
    $q->execute();
    return $q->get_result()->num_rows > 0;
}

/** Mengirim file upload. Bukti bayar hanya untuk pemiliknya dan admin. */
function kirim_file(string $path): void
{
    $bukti = strpos($path, "uploads/bukti_pembayaran/") === 0;
    if ($bukti) {
        session_start();
        if (empty($_SESSION["login"])) {
            http_response_code(403);
            exit("Akses ditolak.");
        }
    }

    $q = levelup_db()->prepare("SELECT mime, isi, user_id FROM file_upload WHERE path = ?");
    $q->bind_param("s", $path);
    $q->execute();
    $f = $q->get_result()->fetch_assoc();

    if (!$f) {
        http_response_code(404);
        exit("File tidak ditemukan.");
    }
    if (
        $bukti &&
        ($_SESSION["role"] ?? "") !== "admin" &&
        (int) $f["user_id"] !== (int) ($_SESSION["id"] ?? 0)
    ) {
        http_response_code(403);
        exit("Akses ditolak.");
    }

    header("Content-Type: " . $f["mime"]);
    header("X-Content-Type-Options: nosniff");
    header("Cache-Control: " . ($bukti ? "private, no-store" : "public, max-age=31536000, immutable"));
    header("Content-Length: " . strlen($f["isi"]));
    echo $f["isi"];
}

// ---------------------------------------------------------- Session di database

class LevelupSession implements
    SessionHandlerInterface,
    SessionIdInterface,
    SessionUpdateTimestampHandlerInterface
{
    public function open(string $path, string $name): bool
    {
        return true;
    }

    public function close(): bool
    {
        return true;
    }

    public function create_sid(): string
    {
        return bin2hex(random_bytes(32));
    }

    private function ambil(string $id): ?string
    {
        $sql = "SELECT data FROM sessions WHERE id = ? AND updated_at > ?";
        $batas = time() - (int) ini_get("session.gc_maxlifetime");
        try {
            $q = levelup_db()->prepare($sql);
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() !== 1146) { // 1146 = tabel belum ada
                throw $e;
            }
            levelup_pasang();
            $q = levelup_db()->prepare($sql);
        }
        $q->bind_param("si", $id, $batas);
        $q->execute();
        $r = $q->get_result()->fetch_assoc();
        return $r ? $r["data"] : null;
    }

    public function validateId(string $id): bool
    {
        return $this->ambil($id) !== null;
    }

    public function read(string $id): string|false
    {
        return $this->ambil($id) ?? "";
    }

    public function write(string $id, string $data): bool
    {
        if ($data === "") {
            return $this->destroy($id); // jangan simpan session pengunjung yang kosong
        }
        $kini = time();
        $q = levelup_db()->prepare(
            "INSERT INTO sessions (id, data, updated_at) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE data = VALUES(data), updated_at = VALUES(updated_at)"
        );
        $q->bind_param("ssi", $id, $data, $kini);
        return $q->execute();
    }

    public function updateTimestamp(string $id, string $data): bool
    {
        return $this->write($id, $data);
    }

    public function destroy(string $id): bool
    {
        $q = levelup_db()->prepare("DELETE FROM sessions WHERE id = ?");
        $q->bind_param("s", $id);
        return $q->execute();
    }

    public function gc(int $max_lifetime): int|false
    {
        $batas = time() - $max_lifetime;
        $q = levelup_db()->prepare("DELETE FROM sessions WHERE updated_at < ?");
        $q->bind_param("i", $batas);
        $q->execute();
        return $q->affected_rows;
    }
}

ini_set("session.gc_maxlifetime", "604800");
ini_set("session.gc_probability", "1");
ini_set("session.gc_divisor", "200");
ini_set("session.use_strict_mode", "1");
session_set_cookie_params([
    "lifetime" => 0,
    "path" => "/",
    "secure" => ($_SERVER["HTTP_X_FORWARDED_PROTO"] ?? "") === "https",
    "httponly" => true,
    "samesite" => "Lax",
]);
session_set_save_handler(new LevelupSession(), true);
