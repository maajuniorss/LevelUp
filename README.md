# LEVELUP Gaming Store

Toko gaming berbasis PHP + MySQL yang berjalan di Vercel.

## Deploy

1. Upload semua isi folder ini ke repo GitHub (`vercel.json` harus berada di bagian paling atas repo).
2. Di Vercel: **Add New > Project**, pilih repo ini, lalu **Deploy**. Jangan ubah Build Settings.
3. Hubungkan TiDB Cloud Starter (region Singapore) lewat **Vercel Marketplace > TiDB Cloud**, supaya variabel `TIDB_*` terisi otomatis. Kalau manual, isi sesuai `.env.example`.
4. Di **Settings > Environment Variables**, tambahkan `ADMIN_USERNAME` dan `ADMIN_PASSWORD` (minimal 8 karakter).
5. **Deployments > Redeploy**, lalu buka website. Tabel dan 8 produk awal dibuat otomatis.
6. Login di `/login/login.php` memakai akun admin tadi.

## Struktur

| Folder | Isi |
|---|---|
| `api/index.php` | Pintu masuk; meneruskan URL ke halaman di `app/` |
| `app/` | Semua halaman PHP |
| `app/bootstrap.php` | Koneksi database, session, dan file upload |
| `public/` | CSS dan gambar statis |
| `database/` | Struktur tabel, produk awal, sertifikat SSL |

Bukti bayar dan foto produk yang di-upload disimpan di tabel `file_upload`, bukan di folder.
