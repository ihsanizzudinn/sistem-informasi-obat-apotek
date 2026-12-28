# Aggregation MongoDB yang Dipakai Aplikasi

Dokumen ini untuk UAS Basis Data 2: pipeline aggregation yang benar-benar dijalankan
aplikasi (lihat `app/repositories/Repositories.php` dan `app/services/Services.php`).

## 1. Stok total per obat (`MedicineRepository::allWithStock`)
Stok tidak disimpan di dokumen obat; dihitung dari batch aktif:
`$match` (deleted_at null + pencarian) → `$lookup` medicine_batches →
`$addFields stok_total` dengan `$sum` atas `$map`/`$filter` batch yang belum terhapus →
`$project` buang array batch → `$sort` nama.
Dipakai di Katalog, Data Obat, Laporan Stok, dan pemeriksaan stok minimum.

## 2. Batch + relasi obat/supplier (`BatchRepository::allWithRelations`)
`$match` → `$lookup` medicines → `$lookup` suppliers → `$addFields`
(nama_obat, harga_jual, nama_supplier via `$arrayElemAt` + `$ifNull`) → `$sort` tanggal_kedaluwarsa.
Dipakai di Batch & Stok Gudang dan Kasir (urutan FEFO: kedaluwarsa terdekat dulu).

## 3. Barang masuk per supplier (`LaporanService::barangMasukPerSupplier`)
`$match` batch aktif → `$lookup` suppliers → `$group` per nama supplier
(`$sum` batch, `$sum` jumlah_masuk, `$sum` jumlah_masuk × harga_beli) → `$sort` pengeluaran desc.

## 4. Obat terlaris (`LaporanService::obatTerlaris`)
`$unwind` items ter-embed pada sales → `$group` per nama_obat
(`$sum` qty, `$sum` subtotal, `$sum` transaksi) → `$sort` qty desc → `$limit`.

## 5. Omzet & ringkasan dashboard
Filter `created_at` pada sales (index `sales.created_at`), lalu dijumlahkan di service;
kartu dashboard menggabungkan countDocuments + aggregation stok + count batch
kedaluwarsa ≤ 30 hari.

## Pengganti trigger & stored procedure (rancangan MariaDB di proposal)
- `trg_validasi_stok_batch` + `trg_kurangi_stok_batch` → `KasirService::checkout()`:
  validasi stok/kedaluwarsa + `updateOne` bersyarat `stok >= qty` dengan `$inc`,
  dalam multi-document transaction di Atlas (replica set); fallback kompensasi di lokal standalone.
- `trg_cegah_obat_kadaluwarsa` → validasi tanggal kedaluwarsa di KasirService (blokir penjualan).
- `trg_update_stok_masuk/keluar` → stok total hasil aggregation batch (tidak ada kolom stok ganda).
- `trg_peringatan_stok_minimum` + `cek_kadaluwarsa()` → `NotifikasiService::periksa()`:
  aggregation stok + query batch kedaluwarsa ≤ 30 hari, upsert ke `notifications` dengan `dedupe_key` unik.
