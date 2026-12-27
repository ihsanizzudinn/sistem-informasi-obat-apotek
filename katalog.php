<?php
require_once __DIR__ . '/app/bootstrap.php';
require_once __DIR__ . '/views/partials/layout.php';
requireLogin();
$q = trim($_GET['q'] ?? '');
$hanyaMinimum = isset($_GET['minimum']);
$error = null; $obat = [];
try { $obat = MedicineRepository::allWithStock($q, $hanyaMinimum); }
catch (Throwable $ex) { $error = 'Gagal memuat katalog: ' . $ex->getMessage(); }
layoutHeader('Katalog Obat', 'katalog');
?>
<form class="row g-2 mb-3" method="get" data-no-loading>
  <div class="col-md-6"><input class="form-control" name="q" placeholder="Cari nama, SKU, atau kategori obat..." value="<?= e($q) ?>"></div>
  <div class="col-auto form-check align-self-center ms-2">
    <input class="form-check-input" type="checkbox" name="minimum" id="minimum" <?= $hanyaMinimum ? 'checked' : '' ?>>
    <label class="form-check-label" for="minimum">Hanya stok minimum</label>
  </div>
  <div class="col-auto"><button class="btn btn-teal" type="submit">Cari</button></div>
</form>
<?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div>
<?php elseif (!$obat): ?><div class="card"><?php emptyState('Tidak ada obat yang cocok dengan pencarian.'); ?></div>
<?php else: ?>
<div class="card p-2"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
<thead><tr><th>SKU</th><th>Nama Obat</th><th>Kategori</th><th>Harga Jual</th><th>Stok</th><th>Batas Minimum</th><th>Status</th></tr></thead>
<tbody>
<?php foreach ($obat as $o): $minimum = ($o['stok_total'] ?? 0) <= ($o['stok_minimum'] ?? 0); ?>
<tr>
  <td><?= e($o['sku']) ?></td><td><strong><?= e($o['nama']) ?></strong></td><td><?= e($o['kategori']) ?></td>
  <td><?= rupiah($o['harga_jual']) ?></td><td><?= e($o['stok_total']) ?></td><td><?= e($o['stok_minimum']) ?></td>
  <td><?= $minimum ? '<span class="badge bg-danger">Stok Minimum</span>' : '<span class="badge bg-success">Stok Aman</span>' ?></td>
</tr>
<?php endforeach; ?>
</tbody></table></div></div>
<?php endif; layoutFooter(); ?>
