<?php
require_once __DIR__ . '/app/bootstrap.php';
require_once __DIR__ . '/views/partials/layout.php';
requireLogin();
$dari = $_GET['dari'] ?? ''; $sampai = $_GET['sampai'] ?? '';
$from = $dari ? dateToUtc($dari) : null;
$to = null;
if ($sampai) { $d = dateToUtc($sampai); if ($d) $to = new MongoDB\BSON\UTCDateTime($d->toDateTime()->getTimestamp() * 1000 + 86399000); }
$hasil = LaporanService::penjualanPeriode($from, $to);
layoutHeader('Riwayat Penjualan', 'riwayat');
?>
<form class="row g-2 mb-3" method="get" data-no-loading>
  <div class="col-auto"><label class="form-label">Dari tanggal</label>
    <input class="form-control" type="date" name="dari" value="<?= e($dari) ?>"></div>
  <div class="col-auto"><label class="form-label">Sampai tanggal</label>
    <input class="form-control" type="date" name="sampai" value="<?= e($sampai) ?>"></div>
  <div class="col-auto d-flex align-items-end"><button class="btn btn-teal" type="submit">Filter</button></div>
  <div class="col-auto d-flex align-items-end"><a class="btn btn-outline-secondary" href="riwayat.php">Reset</a></div>
</form>
<div class="row g-3 mb-3">
  <div class="col-md-4"><div class="card stat-card p-3"><div class="text-muted small">Transaksi</div><div class="angka"><?= e($hasil['transaksi']) ?></div></div></div>
  <div class="col-md-4"><div class="card stat-card p-3"><div class="text-muted small">Unit Terjual</div><div class="angka"><?= e($hasil['unit']) ?></div></div></div>
  <div class="col-md-4"><div class="card stat-card p-3"><div class="text-muted small">Omzet</div><div class="angka"><?= rupiah($hasil['omzet']) ?></div></div></div>
</div>
<?php if (!$hasil['sales']): ?><div class="card"><?php emptyState('Tidak ada penjualan pada rentang tanggal tersebut.'); ?></div>
<?php else: ?>
<div class="card p-2"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
<thead><tr><th>Waktu</th><th>Kasir</th><th>Rincian Item (batch, qty, harga)</th><th>Total</th></tr></thead><tbody>
<?php foreach ($hasil['sales'] as $s): ?>
<tr>
  <td class="text-nowrap"><?= fmtDate($s['created_at'], 'd-m-Y H:i') ?></td>
  <td><?= e($s['username'] ?? '-') ?></td>
  <td><ul class="mb-0 ps-3">
    <?php foreach ($s['items'] ?? [] as $i): ?>
    <li><?= e($i['nama_obat']) ?> — batch <?= e($i['nomor_batch']) ?>, <?= e($i['qty']) ?> × <?= rupiah($i['harga_satuan']) ?> = <?= rupiah($i['subtotal']) ?></li>
    <?php endforeach; ?></ul></td>
  <td><strong><?= rupiah($s['total']) ?></strong></td>
</tr>
<?php endforeach; ?>
</tbody></table></div></div>
<?php endif; layoutFooter(); ?>
