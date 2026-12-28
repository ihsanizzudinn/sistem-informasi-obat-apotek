<?php
require_once __DIR__ . '/app/bootstrap.php';
require_once __DIR__ . '/views/partials/layout.php';
requireRole('pemilik');
$dari = $_GET['dari'] ?? date('Y-m-01'); $sampai = $_GET['sampai'] ?? date('Y-m-d');
$from = dateToUtc($dari);
$to = null; $d = dateToUtc($sampai);
if ($d) $to = new MongoDB\BSON\UTCDateTime($d->toDateTime()->getTimestamp() * 1000 + 86399000);
$stok = LaporanService::stokDanNilai();
$masuk = LaporanService::barangMasukPerSupplier();
$jual = LaporanService::penjualanPeriode($from, $to);
$terlaris = LaporanService::obatTerlaris(10);
layoutHeader('Laporan Manajerial', 'laporan');
?>
<form class="row g-2 mb-4" method="get" data-no-loading>
  <div class="col-auto"><label class="form-label">Periode penjualan dari</label>
    <input class="form-control" type="date" name="dari" value="<?= e($dari) ?>"></div>
  <div class="col-auto"><label class="form-label">Sampai</label>
    <input class="form-control" type="date" name="sampai" value="<?= e($sampai) ?>"></div>
  <div class="col-auto d-flex align-items-end"><button class="btn btn-teal" type="submit">Tampilkan</button></div>
</form>

<h2 class="h5">1. Laporan Penjualan & Ringkasan Pendapatan</h2>
<div class="row g-3 mb-4">
  <div class="col-md-4"><div class="card stat-card p-3"><div class="text-muted small">Transaksi</div><div class="angka"><?= e($jual['transaksi']) ?></div></div></div>
  <div class="col-md-4"><div class="card stat-card p-3"><div class="text-muted small">Unit Terjual</div><div class="angka"><?= e($jual['unit']) ?></div></div></div>
  <div class="col-md-4"><div class="card stat-card p-3"><div class="text-muted small">Omzet (kotor)</div><div class="angka"><?= rupiah($jual['omzet']) ?></div></div></div>
</div>

<h2 class="h5">2. Obat Terlaris</h2>
<?php if (!$terlaris): ?><div class="card mb-4"><?php emptyState('Belum ada penjualan.'); ?></div>
<?php else: ?>
<div class="card p-2 mb-4"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
<thead><tr><th>Nama Obat</th><th>Total Qty</th><th>Transaksi</th><th>Pendapatan</th></tr></thead><tbody>
<?php foreach ($terlaris as $t): ?>
<tr><td><strong><?= e($t['_id']) ?></strong></td><td><?= e($t['total_qty']) ?></td><td><?= e($t['transaksi']) ?></td><td><?= rupiah($t['total_pendapatan']) ?></td></tr>
<?php endforeach; ?></tbody></table></div></div>
<?php endif; ?>

<h2 class="h5">3. Laporan Stok & Nilai Stok</h2>
<p class="text-muted small">Total unit: <strong><?= e($stok['total_unit']) ?></strong> —
   estimasi nilai aset stok (stok × harga jual): <strong><?= rupiah($stok['total_nilai']) ?></strong></p>
<?php if (!$stok['rows']): ?><div class="card mb-4"><?php emptyState('Belum ada data obat.'); ?></div>
<?php else: ?>
<div class="card p-2 mb-4"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
<thead><tr><th>SKU</th><th>Nama</th><th>Kategori</th><th>Harga Jual</th><th>Stok</th><th>Nilai Stok</th></tr></thead><tbody>
<?php foreach ($stok['rows'] as $r): ?>
<tr><td><?= e($r['sku']) ?></td><td><strong><?= e($r['nama']) ?></strong></td><td><?= e($r['kategori']) ?></td>
<td><?= rupiah($r['harga_jual']) ?></td><td><?= e($r['stok_total']) ?></td><td><?= rupiah($r['nilai_stok']) ?></td></tr>
<?php endforeach; ?></tbody></table></div></div>
<?php endif; ?>

<h2 class="h5">4. Laporan Barang Masuk per Supplier</h2>
<?php if (!$masuk): ?><div class="card"><?php emptyState('Belum ada barang masuk.'); ?></div>
<?php else: ?>
<div class="card p-2"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
<thead><tr><th>Supplier</th><th>Jumlah Batch</th><th>Total Unit Masuk</th><th>Total Pengeluaran Pengadaan</th></tr></thead><tbody>
<?php foreach ($masuk as $m): ?>
<tr><td><strong><?= e($m['_id']) ?></strong></td><td><?= e($m['jumlah_batch']) ?></td>
<td><?= e($m['total_unit_masuk']) ?></td><td><?= rupiah($m['total_pengeluaran']) ?></td></tr>
<?php endforeach; ?></tbody></table></div></div>
<?php endif; layoutFooter(); ?>
