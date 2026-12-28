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

- Halaman Batch & Stok Gudang tampil dengan daftar batch awal dan status kedaluwarsa[cite: 10].
- Tambah batch baru berhasil tersimpan dan muncul di daftar (tercatat batch AMX-2403 dan BTD-2309 beserta penambahan stok)[cite: 11, 12].
- Edit/ubah batch AMX-2403 mengalami error/tidak tersimpan sesuai yang diinginkan[cite: 13, 14].
- Hapus batch AMX-2403 terhapus/menghilang dari daftar aktif.
- Validasi stok minus (-54) pada form batch ditolak oleh validasi form (`Value must be greater than or equal to 1`)[cite: 15, 16].
- Halaman Supplier menampilkan 3 supplier awal[cite: 17].
- Tambah supplier baru (`PT Ihsan Izzudin`) berhasil dan muncul di daftar supplier[cite: 18].
- Ubah supplier (`PT Ihsan Izzudin`) mengalami error saat diubah/disimpan[cite: 19].
- Hapus supplier (`PT Ihsan Izzudin`) berhasil (`Supplier dihapus (soft delete).`), hilang dari daftar utama, dan muncul kembali saat `Tampilkan yang terhapus` dibuka beserta tombol `Pulihkan`[cite: 20, 21, 22].
- Validasi nama supplier kosong saat tambah supplier ditolak browser (`Please fill out this field.`)[cite: 23].

