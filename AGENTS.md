# AGENTS.md — Sistem Informasi Obat di Apotek

Proyek tugas akhir berkelompok (maksimal 3 orang) untuk dua mata kuliah sekaligus:
**Pemrograman Web** dan **Database 2**. Baca file ini sebelum mengubah kode apa pun.

## Stack wajib

- Backend: **PHP native** (tanpa Laravel/framework PHP lain), dijalankan Apache dari XAMPP.
- Frontend: HTML, **Bootstrap 5**, CSS custom, JavaScript vanilla + DOM manipulation.
- Database: **MongoDB Atlas** (replica set, agar multi-document transaction bisa dipakai),
  diakses lewat library resmi `mongodb/mongodb` (Composer) + extension PHP `mongodb`.
- Deploy: Docker image PHP-Apache (Render/Railway) + MongoDB Atlas.
  Jangan pakai shared hosting PHP biasa (extension `mongodb` umumnya tidak tersedia).

### Dilarang

- Node.js/Express, MariaDB/MySQL/PDO, trigger, stored procedure (rencana lama di proposal).
- Meniru mockup UI di proposal — UI harus dibuat baru.
- Meng-commit `.env`, `vendor/`, `node_modules/`, kredensial, atau connection string asli.
- Membuat seluruh aplikasi dalam satu tahap/prompt. Kerjakan per tahap (lihat urutan di bawah),
  tes, lalu commit sebelum lanjut.

## Syarat teknis yang harus terpenuhi

- Minimal 3 halaman; UI responsif; state loading, kosong (empty), dan error yang informatif.
- Login & logout (session PHP), dua peran: **Pemilik** dan **Karyawan**.
- Validasi di sisi client **dan** server.
- CRUD lengkap + **soft delete** (`deleted_at`) dan restore.
- Method HTTP yang sesuai (GET/POST/PUT/PATCH/DELETE) dengan status code yang benar.
- Minimal 1 external API publik (rencana: openFDA, dipanggil dari PHP via cURL).
- Pemisahan logika bisnis dan tampilan (repository/service terpisah dari halaman).
- Semua kredensial di `.env`; sediakan `.env.example` tanpa nilai asli.

## Cakupan fitur

- Pengelolaan obat, batch obat, dan supplier.
- Transaksi penjualan (kasir) dengan baris item dinamis (DOM manipulation).
- Notifikasi stok menipis dan batch mendekati kedaluwarsa.
- Laporan (omzet, obat terlaris, nilai stok, pembelian per supplier, dll).

## Struktur folder

```text
sistem-informasi-obat-apotek/        # di C:\xampp\htdocs\
├─ AGENTS.md
├─ README.md
├─ .gitignore
├─ .env.example
├─ .htaccess                          # lindungi .env, app/, database/, vendor/
├─ Dockerfile                         # PHP-Apache + ext mongodb + composer install
├─ composer.json / composer.lock      # keduanya wajib di-commit
├─ login.php, dashboard.php, ...      # halaman (tampilan saja)
├─ api/                               # endpoint JSON, mis. api/health.php
├─ app/
│  ├─ config/                         # loader .env, koneksi MongoDB Client
│  ├─ repositories/                   # akses collection MongoDB
│  ├─ services/                       # logika bisnis (kasir, notifikasi, laporan)
│  └─ helpers/                        # response JSON, validasi, auth/session
├─ assets/                            # css/, js/ custom
└─ database/mongodb/
   ├─ indexes.js
   ├─ validation.js                   # $jsonSchema per collection utama
   ├─ seed.js
   └─ aggregations.md                 # dokumentasi pipeline yang dipakai aplikasi
```

## Desain collection MongoDB

Jangan sekadar memindahkan tabel relasional menjadi collection.

- `users` — username, password_hash, role (`pemilik`|`karyawan`), deleted_at
- `medicines` — sku, nama, kategori, harga_jual, stok_minimum, deleted_at
- `suppliers` — nama, alamat, telepon, deleted_at
- `medicine_batches` — medicine_id, supplier_id, nomor_batch, stok, harga_beli,
  tanggal_masuk, tanggal_kedaluwarsa, deleted_at
- `sales` — user_id, total, created_at, `items` (array dokumen ter-embed:
  medicine_id, batch_id, nama obat, nomor batch, qty, harga satuan, subtotal).
  Item di-embed karena selalu dibaca bersama transaksinya dan menyimpan snapshot
  nama/harga saat penjualan terjadi.
- `notifications` — tipe, judul, pesan, medicine_id/batch_id terkait, is_read,
  created_at, dedupe_key

Aturan data:

- Stok total obat **dihitung** dari aggregation atas batch aktif, tidak disimpan
  berulang di dokumen obat.
- Query daftar normal wajib memfilter `deleted_at` kosong/null; restore mengosongkannya.
- Index minimal: `users.username` unik, `medicines.sku` unik, pencarian nama obat,
  `medicine_batches.medicine_id + tanggal_kedaluwarsa`, `medicine_batches.nomor_batch`,
  `sales.created_at`, `notifications.is_read + created_at`.
- Aggregation yang dipakai aplikasi: total stok per obat, obat di bawah stok minimum,
  batch kedaluwarsa ≤ 30 hari, nilai stok per kategori, omzet per hari/bulan,
  obat terlaris, pembelian per supplier, ringkasan dashboard.

## Transaksi kasir (wajib atomik)

Checkout berjalan dalam MongoDB transaction (karena itu Atlas/replica set):

1. Validasi semua ObjectId, qty, batch, stok, dan tanggal kedaluwarsa.
2. Kurangi stok tiap batch dengan syarat stok masih mencukupi.
3. Simpan dokumen `sales` dengan item ter-embed.
4. Commit jika semua berhasil; abort/rollback jika satu item gagal.

## Environment

`.env` lokal (tidak di-commit):

```env
APP_ENV=development
APP_URL=http://localhost/sistem-informasi-obat-apotek
MONGODB_URI=mongodb+srv://username:password@cluster.mongodb.net/
MONGODB_DATABASE=apotek
SESSION_NAME=apotek_session
```

- Loader `.env` juga harus membaca environment variable production (saat deploy,
  `MONGODB_URI` diisi lewat dashboard platform, bukan file).
- Network Access Atlas: izinkan IP laptop saat development; saat deploy izinkan IP
  server, atau `0.0.0.0/0` hanya bila platform tidak memberi IP tetap — dengan
  password kuat dan database user yang hanya boleh mengakses database `apotek`.
- Cek environment Windows sebelum mulai:

```bat
php -v
php -i | findstr /I "Thread Architecture"
composer --version
php -m | findstr /I "mongodb curl openssl mbstring"
```

  `php_mongodb.dll` harus sesuai versi PHP, TS/NTS, dan arsitektur x86/x64,
  ditaruh di folder `ext` XAMPP lalu diaktifkan di `php.ini`.

## Git & pengumpulan

- Repo GitHub **public**; seluruh anggota kelompok wajib punya riwayat commit aktif.
- `.gitignore` minimal:

```gitignore
.env
.env.*
!.env.example
vendor/
node_modules/
*.log
.DS_Store
```

- Setiap tahap selesai: tes → commit (pesan jelas, per fitur) → push.
- Deploy percobaan dilakukan sejak `login.php` + `GET /api/health.php` berhasil,
  bukan menunggu semua fitur selesai.
- Pengumpulan: link GitHub + link aplikasi online.

## Urutan pengerjaan

1. Fondasi: struktur folder, `.gitignore`, `.env.example`, loader `.env`,
   koneksi MongoDB, helper JSON/status code, `GET /api/health.php` (ping MongoDB),
   `login.php` (Bootstrap, UI baru), `.htaccess`, `Dockerfile`, README setup.
2. Collection, index, `$jsonSchema` validation, dan seed.
3. Login, logout, session, dan role Pemilik/Karyawan.
4. CRUD obat + soft delete + restore.
5. Supplier dan batch.
6. Kasir (baris item dinamis + MongoDB transaction).
7. Dashboard, notifikasi stok/kedaluwarsa, dan laporan (aggregation).
8. External API openFDA via cURL (tangani timeout, hasil kosong, dan error).
9. Responsive UI + loading/empty/error state di semua halaman.
10. Testing menyeluruh dan deploy final.

## Definisi selesai per tahap

- Sintaks PHP bersih (`php -l`), halaman/endpoint teruji lewat Apache di
  `http://localhost/sistem-informasi-obat-apotek/...`.
- Tidak ada kredensial asli di kode maupun commit.
- Laporkan file yang berubah dan hasil pengujian sebelum lanjut ke tahap berikutnya.
