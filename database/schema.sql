-- Struktur database LEVELUP. Dibuat otomatis saat website pertama kali dibuka.
CREATE TABLE IF NOT EXISTS users (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(150) NOT NULL,
  alamat TEXT NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  no_hp VARCHAR(30) NOT NULL,
  username VARCHAR(100) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role VARCHAR(20) NOT NULL DEFAULT 'user',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS produk (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  nama_produk VARCHAR(200) NOT NULL,
  kategori VARCHAR(100) NOT NULL,
  harga DECIMAL(15,2) NOT NULL DEFAULT 0,
  stok INT NOT NULL DEFAULT 0,
  deskripsi TEXT NOT NULL,
  gambar VARCHAR(255) NOT NULL DEFAULT '',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_kategori (kategori)
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS keranjang (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  produk_id INT NOT NULL,
  jumlah INT NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_user_produk (user_id, produk_id)
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS pesanan (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  nomor_pesanan VARCHAR(50) NOT NULL UNIQUE,
  nama_penerima VARCHAR(150) NOT NULL,
  no_hp VARCHAR(30) NOT NULL,
  alamat_lengkap TEXT NOT NULL,
  provinsi VARCHAR(100) NOT NULL,
  kota_kabupaten VARCHAR(100) NOT NULL,
  kecamatan VARCHAR(100) NOT NULL,
  kode_pos VARCHAR(10) NOT NULL,
  catatan TEXT NULL,
  metode_pengiriman VARCHAR(50) NOT NULL,
  biaya_pengiriman DECIMAL(15,2) NOT NULL DEFAULT 0,
  metode_pembayaran VARCHAR(50) NOT NULL,
  total_belanja DECIMAL(15,2) NOT NULL DEFAULT 0,
  total_pembayaran DECIMAL(15,2) NOT NULL DEFAULT 0,
  status VARCHAR(50) NOT NULL DEFAULT 'Menunggu Pembayaran',
  status_pembayaran VARCHAR(50) NOT NULL DEFAULT 'Menunggu Pembayaran',
  bukti_pembayaran VARCHAR(255) NULL,
  tanggal_pembayaran DATETIME NULL,
  catatan_pembayaran TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_user (user_id),
  KEY idx_status (status)
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS detail_pesanan (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  pesanan_id INT NOT NULL,
  produk_id INT NULL,
  nama_produk VARCHAR(200) NOT NULL,
  harga DECIMAL(15,2) NOT NULL DEFAULT 0,
  jumlah INT NOT NULL DEFAULT 1,
  subtotal DECIMAL(15,2) NOT NULL DEFAULT 0,
  KEY idx_pesanan (pesanan_id)
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS riwayat_status_pesanan (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  pesanan_id INT NOT NULL,
  jenis_perubahan VARCHAR(50) NOT NULL,
  status_sebelumnya VARCHAR(50) NULL,
  status_baru VARCHAR(50) NOT NULL,
  keterangan TEXT NULL,
  admin_id INT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_pesanan (pesanan_id)
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Pengganti folder uploads/ karena penyimpanan Vercel tidak permanen
CREATE TABLE IF NOT EXISTS file_upload (
  path VARCHAR(255) NOT NULL PRIMARY KEY,
  mime VARCHAR(50) NOT NULL,
  isi MEDIUMBLOB NOT NULL,
  user_id INT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Session login, dibuat paling akhir sebagai penanda instalasi selesai
CREATE TABLE IF NOT EXISTS sessions (
  id VARCHAR(128) NOT NULL PRIMARY KEY,
  data MEDIUMTEXT NOT NULL,
  updated_at INT NOT NULL,
  KEY idx_updated (updated_at)
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;
