# Sistem Informasi Obat di Apotek

Aplikasi web pengelolaan obat apotek untuk **Tugas Akhir Pemrograman Web** sekaligus
**UAS Basis Data 2**, Universitas Darussalam Gontor, Fakultas Sains dan Teknologi,
Prodi Teknik Informatika, kelas TI4/A3.

**Kelompok 15:**
| Nama | NIM |
|---|---|
| Baihaqi Alwi Mahmudi | 462025611085 |
| Ihsan Izzuddin Habiburrahman | 462025611068 |
| Muhammad Ihsan Al Fatih | 462025611031 |

> Catatan perubahan dari proposal: rancangan awal memakai MariaDB dengan trigger dan
> stored procedure. Karena proyek ini juga dipakai untuk Basis Data 2, database diganti
> **MongoDB**; logika trigger/prosedur dipindahkan ke service PHP + aggregation
> (lihat `database/mongodb/aggregations.md`). UI dibuat baru, tidak meniru mockup proposal.

## Fitur

- **Login/logout** session PHP, role **Pemilik** & **Karyawan**; manajemen pengguna
  khusus Pemilik (tambah, ubah role, reset password, soft delete/restore).
- **Katalog & pencarian obat** dengan badge Stok Aman / Stok Minimum.
- **Kasir**: baris item dinamis (DOM manipulation), pilihan batch + tanggal kedaluwarsa,
  subtotal/total otomatis, validasi stok, blokir batch kedaluwarsa, stok batch berkurang,
  transaksi tersimpan dengan item ter-embed. Di MongoDB Atlas memakai multi-document
  transaction; di MongoDB lokal standalone memakai fallback update bersyarat + kompensasi.
- **Riwayat penjualan** dengan filter rentang tanggal.
- **CRUD obat, batch (barang masuk), supplier** + soft delete + restore;
  stok total dihitung aggregation dari batch.
- **Notifikasi** stok minimum & kedaluwarsa ≤ 30 hari: filter belum dibaca,
  tandai dibaca, tombol pemeriksaan manual.
- **Laporan** (khusus Pemilik): stok & nilai stok, barang masuk per supplier,
  penjualan & omzet per periode, obat terlaris.
- **External API publik openFDA** via cURL dari PHP (menu Info Obat), dengan
  penanganan timeout, hasil kosong, dan error.
- Responsif (Bootstrap 5), loading/empty/error state, validasi client + server,
  method HTTP sesuai (GET, POST, PUT/PATCH/DELETE via `_method`), CSRF token,
  pemisahan logika (`app/repositories`, `app/services`, `app/helpers`, `app/config`)
  dan tampilan (halaman PHP + `views/partials`), kredensial di `.env`.

## Stack

- PHP native ≥ 8.1 (tanpa framework), Bootstrap 5 + CSS custom + JavaScript vanilla
- MongoDB (lokal untuk development, Atlas untuk deploy) via library resmi
  `mongodb/mongodb` 1.20.0 + ekstensi PHP `mongodb` (Composer)

## Menjalankan di Lokal (Windows)

Prasyarat: PHP 8.3 NTS x64 dengan ekstensi `mongodb` 1.20.1 aktif
(cek `php -m | findstr mongodb`), Composer, MongoDB Server lokal berjalan
(atau MongoDB Compass untuk melihat data), dan `mongosh`.

```bat
cd sistem-informasi-obat-apotek
composer install
copy .env.example .env
```

Isi `.env` untuk lokal (default sudah cocok untuk MongoDB lokal):

```env
APP_ENV=development
APP_URL=http://localhost:8080
SESSION_NAME=apotek_session
MONGODB_URI=mongodb://localhost:27017
MONGODB_DATABASE=apotek
```

Buat index, validasi, dan data awal (mongosh; di Compass bisa paste isi file-nya
ke tab Mongosh satu per satu):

```bat
mongosh "mongodb://localhost:27017/apotek" database\mongodb\indexes.js
mongosh "mongodb://localhost:27017/apotek" database\mongodb\validation.js
mongosh "mongodb://localhost:27017/apotek" database\mongodb\seed.js
```

Jalankan server bawaan PHP lalu buka browser:

```bat
php -S localhost:8080
```

Buka <http://localhost:8080> (cek kesehatan: <http://localhost:8080/api/health.php>).

Alternatif XAMPP: salin folder proyek ke `C:\xampp\htdocs\sistem-informasi-obat-apotek`,
pastikan ekstensi `mongodb` aktif di `php.ini` XAMPP, lalu buka
`http://localhost/sistem-informasi-obat-apotek`.

### Akun demo (dari seed)

| Username | Password | Role |
|---|---|---|
| `pemilik` | `pemilik123` | Pemilik |
| `karyawan` | `karyawan123` | Karyawan |

Ganti password demo lewat menu Manajemen Pengguna setelah deploy.

## Deploy (Render + MongoDB Atlas)

1. **MongoDB Atlas**: buat cluster gratis (M0) di <https://www.mongodb.com/atlas>,
   buat Database User (username + password kuat), di Network Access tambahkan
   `0.0.0.0/0` (IP Render tidak tetap; batasi user hanya ke database `apotek`).
   Salin connection string `mongodb+srv://...`.
2. **Seed ke Atlas** dari laptop:
   ```bat
   mongosh "mongodb+srv://USER:PASSWORD@cluster0.xxxxx.mongodb.net/apotek" database\mongodb\indexes.js
   mongosh "mongodb+srv://USER:PASSWORD@cluster0.xxxxx.mongodb.net/apotek" database\mongodb\validation.js
   mongosh "mongodb+srv://USER:PASSWORD@cluster0.xxxxx.mongodb.net/apotek" database\mongodb\seed.js
   ```
   Jangan pernah meng-commit connection string asli ke Git.
3. **GitHub**: push repo ini ke repository **public** (lihat pembagian commit di bawah).
4. **Render**: <https://render.com> → New → Web Service → hubungkan repo GitHub.
   Runtime **Docker** (file `Dockerfile` dan `render.yaml` sudah disediakan).
   Tambahkan environment variable:
   - `MONGODB_URI` = connection string Atlas
   - `MONGODB_DATABASE` = `apotek`
   - `APP_ENV` = `production`
   - `SESSION_NAME` = `apotek_session`
5. Deploy, lalu verifikasi `https://<nama-app>.onrender.com/api/health.php`
   menampilkan `{"status":"ok",...}` dan login dengan akun demo berhasil.
   Catatan: paket gratis Render tidur saat idle, akses pertama bisa lambat ±1 menit.

## Struktur Folder

```text
sistem-informasi-obat-apotek/
├─ login.php, dashboard.php, katalog.php, kasir.php, riwayat.php,
├─ obat.php, batch.php, supplier.php, notifikasi.php, laporan.php,
├─ pengguna.php, info-obat.php, logout.php, index.php   # halaman (tampilan)
├─ api/            health.php, obat.php                  # endpoint JSON
├─ app/
│  ├─ bootstrap.php
│  ├─ config/      env.php, database.php
│  ├─ helpers/     helpers.php, auth.php
│  ├─ repositories/Repositories.php                     # akses MongoDB
│  └─ services/    Services.php                         # logika bisnis
├─ views/partials/ layout.php
├─ assets/         css/app.css, js/app.js
├─ database/mongodb/ indexes.js, validation.js, seed.js, aggregations.md
├─ Dockerfile, render.yaml, .htaccess, .env.example, composer.json
└─ AGENTS.md       # aturan stack & desain untuk anggota kelompok / AI assistant
```

## Desain Collection MongoDB

- `users` — username (unik), password_hash (bcrypt), role, deleted_at
- `medicines` — sku (unik), nama, kategori, harga_jual, stok_minimum, deleted_at
- `suppliers` — nama, alamat, telepon, deleted_at
- `medicine_batches` — medicine_id, supplier_id, nomor_batch, stok, jumlah_masuk,
  harga_beli, tanggal_masuk, tanggal_kedaluwarsa, deleted_at
- `sales` — user_id, username, total, created_at, `items` ter-embed
  (medicine_id, batch_id, nama_obat, nomor_batch, qty, harga_satuan, subtotal)
- `notifications` — tipe, judul, pesan, medicine_id/batch_id, is_read, dedupe_key (unik), created_at

Stok total obat dihitung aggregation dari batch aktif, tidak disimpan berulang.
Detail pipeline: `database/mongodb/aggregations.md`.

## Pembagian Commit Kelompok

Seluruh anggota wajib punya riwayat commit aktif. Saran pembagian (sesuaikan nama
branch/fitur, commit per fitur dengan pesan jelas, lalu push):

| Anggota | Bagian |
|---|---|
| Baihaqi Alwi Mahmudi | Fondasi & auth: struktur folder, `.env`, login/logout, manajemen pengguna, dashboard |
| Ihsan Izzuddin Habiburrahman | Database & stok: desain collection, index, validasi, seed, CRUD obat/batch/supplier, notifikasi |
| Muhammad Ihsan Al Fatih | Transaksi & laporan: kasir, riwayat penjualan, laporan, integrasi openFDA, deploy |

Setiap anggota: `git config user.name` dan `user.email` memakai akun GitHub masing-masing
sebelum commit, agar kontribusi terbaca di riwayat repo.

## Pengumpulan

Kumpulkan di NUUN sebelum **31 Desember 2026 pukul 22.55**: link repository GitHub
(public) dan link aplikasi online hasil deploy.
