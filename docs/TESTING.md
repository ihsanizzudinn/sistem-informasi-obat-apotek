# Catatan Pengujian

Dokumen ini mencatat pengujian manual aplikasi Sistem Informasi Obat di Apotek oleh setiap anggota kelompok. Setiap anggota menambahkan hasil pengujiannya sendiri pada hari ia melakukan pengujian.

## 27 Desember 2026 — Ihsan

Pengujian lokal di Windows (PHP 8.3, MongoDB lokal, server `php -S localhost:8080`):

- `composer install` berhasil: `mongodb/mongodb 1.20.0` terpasang bersih.
- `php database/seed.php` berhasil: index dan validator 6 collection dibuat, data awal terisi 2 user, 3 supplier, 8 obat, 9 batch.
- Login sebagai pemilik berhasil dan dashboard menampilkan total obat 8, supplier 3, obat di bawah stok minimum 2, batch kedaluwarsa dalam 30 hari 3.
- Kasir: batch Betadine BTD-2309 yang sudah kedaluwarsa tampil nonaktif dan tidak bisa dipilih.
- Tes penjualan Paracetamol 500 mg batch PCM-2401 sebanyak 2 item: total Rp 16.000, riwayat penjualan tercatat, stok batch berkurang 120 menjadi 118 dan stok total Paracetamol 138 menjadi 136.

## 28 Desember 2026 — Ihsan

- Repository GitHub sempat kosong karena push yang menimpa riwayat; dipulihkan dari commit sebelum penghapusan sehingga seluruh file aplikasi dan riwayat commit ketiga anggota kembali utuh di branch `main`.
- `database/seed.php` ditambahkan ke repository agar setup database bisa dijalankan lewat PHP CLI tanpa Mongosh.


## 28 Desember 2026 — Baihaqi

- Halaman Batch & Stok Gudang tampil dengan daftar batch awal dan status kedaluwarsa.
- Tambah batch baru berhasil tersimpan dan muncul di daftar (batch AMX-2403).
- Edit batch AMX-2403 mengalami error dan perubahan tidak tersimpan.
- Hapus batch AMX-2403 berhasil, hilang dari daftar aktif.
- Validasi stok minus (-54) pada form batch ditolak (`Value must be greater than or equal to 1`).
- Halaman Supplier menampilkan 3 supplier awal.
- Tambah supplier baru (PT Ihsan Izzudin) berhasil dan muncul di daftar.
- Ubah supplier mengalami error saat disimpan.
- Hapus supplier berhasil (soft delete), hilang dari daftar utama, dan muncul kembali saat "Tampilkan yang terhapus" dibuka beserta tombol Pulihkan.
- Validasi nama supplier kosong ditolak browser (`Please fill out this field.`).

## 29 Desember 2026 — Ihsan

- Login sebagai pemilik berhasil setelah MongoDB lokal dan file .env dipastikan benar; percobaan pertama sempat gagal dengan pesan "Tidak dapat terhubung ke database. Pastikan MongoDB berjalan dan .env benar."
- Halaman Laporan tampil dengan filter periode, tombol Cetak / Ekspor PDF, dan kartu ringkasan omzet, item terjual, estimasi laba kotor, nilai stok gudang, obat kedaluwarsa, dan stok kritis.
- Bagian laporan penjualan per hari, obat terlaris, stok menipis/kritis, dan batch kedaluwarsa/hampir kedaluwarsa tampil sesuai data.
- Halaman Notifikasi tampil dengan keterangan jumlah notifikasi belum dibaca dan peringatan dini otomatis.
- Filter "Hanya yang belum dibaca" berfungsi; tombol "Tandai Semua Dibaca" berhasil dengan pesan "Semua notifikasi ditandai sudah dibaca."
- Edit batch ORL-2405 (Oralit Sachet) berhasil disimpan, jumlah masuk berubah dari 25 menjadi 26 dan stok tabel ikut berubah, dengan pesan "Batch ORL-2405 diperbarui."
- Edit supplier PT Anugrah Argon Medica berhasil disimpan dengan pesan "Supplier PT Anugrah Argon Medica diperbarui."
- Kesimpulan: fitur edit batch dan supplier berfungsi normal di clone lengkap; error edit yang ditemukan Baihaqi pada 28 Desember kemungkinan berasal dari konfigurasi lokal, bukan kode aplikasi.

## 29 Desember 2026 — Baihaqi

- Menjalankan aplikasi secara lokal di `localhost:8000` dan masuk menggunakan akun `pemilik`.
- Pengujian menu Info Obat dengan kata kunci `ibuprofen` belum berhasil menampilkan data openFDA karena muncul pesan `Gagal menghubungi openFDA (timeout/jaringan): SSL certificate problem: unable to get local issuer certificate Coba lagi beberapa saat.` serta peringatan `Deprecated: Function curl_close() is deprecated since 8.5...` pada bagian atas halaman.
- Pengujian menu Info Obat dengan kata kunci acak `xyzabs` juga belum dapat memastikan tampilan pesan hasil kosong karena proses permintaan terhenti pada kendala sertifikat SSL yang sama (`unable to get local issuer certificate`).
- Pengujian endpoint `http://localhost:8000/api/health.php` melalui browser: [tuliskan hasil yang muncul, misalnya mengembalikan respons `ok` atau rincian tampilannya].


