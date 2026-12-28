<?php
require_once __DIR__ . '/app/bootstrap.php';
require_once __DIR__ . '/views/partials/layout.php';
requireLogin();
$method = requestMethod();
if ($method !== 'GET') {
    csrfCheck();
    try {
        if ($method === 'POST' || $method === 'PUT') {
            $medicineId = oid($_POST['medicine_id'] ?? ''); $supplierId = oid($_POST['supplier_id'] ?? '');
            $nomor = strtoupper(trim($_POST['nomor_batch'] ?? ''));
            $jumlah = filter_var($_POST['jumlah_masuk'] ?? null, FILTER_VALIDATE_INT);
            $hargaBeli = filter_var($_POST['harga_beli'] ?? null, FILTER_VALIDATE_INT);
            $masuk = dateToUtc($_POST['tanggal_masuk'] ?? ''); $kedaluwarsa = dateToUtc($_POST['tanggal_kedaluwarsa'] ?? '');
            if (!$medicineId || !$supplierId || $nomor === '' || $jumlah === false || $jumlah < 1
                || $hargaBeli === false || $hargaBeli < 0 || !$masuk || !$kedaluwarsa) {
                throw new InvalidArgumentException('Semua field batch wajib valid; jumlah masuk minimal 1.');
            }
            if ($kedaluwarsa <= $masuk) throw new InvalidArgumentException('Tanggal kedaluwarsa harus setelah tanggal masuk.');
            $data = ['medicine_id' => $medicineId, 'supplier_id' => $supplierId, 'nomor_batch' => $nomor,
                'jumlah_masuk' => $jumlah, 'harga_beli' => $hargaBeli,
                'tanggal_masuk' => $masuk, 'tanggal_kedaluwarsa' => $kedaluwarsa];
            if ($method === 'POST') {
                BatchRepository::create($data + ['stok' => $jumlah]);
                flash('success', "Batch $nomor tercatat, stok obat bertambah $jumlah.");
            } else {
                $lama = BatchRepository::find($_POST['id'] ?? '');
                if (!$lama) throw new RuntimeException('Batch tidak ditemukan.');
                // Selisih jumlah masuk menyesuaikan stok tersisa agar konsisten.
                $data['stok'] = max(0, ($lama['stok'] ?? 0) + ($jumlah - ($lama['jumlah_masuk'] ?? 0)));
                BatchRepository::update($_POST['id'], $data);
                flash('success', "Batch $nomor diperbarui.");
            }
        } elseif ($method === 'DELETE') { BatchRepository::softDelete($_POST['id'] ?? ''); flash('success', 'Batch dihapus (soft delete).'); }
        elseif ($method === 'PATCH') { BatchRepository::restore($_POST['id'] ?? ''); flash('success', 'Batch dipulihkan.'); }
    } catch (Throwable $ex) { flash('danger', $ex->getMessage()); }
    redirect('batch.php' . (isset($_POST['tampilkan_terhapus']) ? '?terhapus=1' : ''));
}
$tampilkanTerhapus = isset($_GET['terhapus']);
$edit = isset($_GET['edit']) ? BatchRepository::find($_GET['edit']) : null;
$obatList = MedicineRepository::allWithStock();
$supplierList = SupplierRepository::all();
$rows = BatchRepository::allWithRelations($tampilkanTerhapus);
layoutHeader('Batch & Stok Gudang', 'batch');
?>
<div class="card p-3 mb-4">
  <h2 class="h5"><?= $edit ? 'Ubah Batch' : 'Pencatatan Barang Masuk / Batch Baru' ?></h2>
  <form method="post" class="row g-2">
    <?= csrfField() ?>
    <?php if ($edit): ?><input type="hidden" name="_method" value="PUT"><input type="hidden" name="id" value="<?= e($edit['_id']) ?>"><?php endif; ?>
    <div class="col-md-3"><label class="form-label">Obat</label>
      <select class="form-select" name="medicine_id" required>
        <option value="">- pilih obat -</option>
        <?php foreach ($obatList as $o): ?>
        <option value="<?= e($o['_id']) ?>" <?= ($edit && (string)$edit['medicine_id'] === (string)$o['_id']) ? 'selected' : '' ?>>
          <?= e($o['nama']) ?> (<?= e($o['sku']) ?>)</option>
        <?php endforeach; ?></select></div>
    <div class="col-md-3"><label class="form-label">Supplier</label>
      <select class="form-select" name="supplier_id" required>
        <option value="">- pilih supplier -</option>
        <?php foreach ($supplierList as $s): ?>
        <option value="<?= e($s['_id']) ?>" <?= ($edit && (string)$edit['supplier_id'] === (string)$s['_id']) ? 'selected' : '' ?>>
          <?= e($s['nama']) ?></option>
        <?php endforeach; ?></select></div>
    <div class="col-md-2"><label class="form-label">Nomor Batch</label>
      <input class="form-control" name="nomor_batch" required maxlength="40" value="<?= e($edit['nomor_batch'] ?? '') ?>"></div>
    <div class="col-md-2"><label class="form-label">Jumlah Masuk</label>
      <input class="form-control" type="number" name="jumlah_masuk" required min="1" value="<?= e($edit['jumlah_masuk'] ?? '') ?>"></div>
    <div class="col-md-2"><label class="form-label">Harga Beli / unit (Rp)</label>
      <input class="form-control" type="number" name="harga_beli" required min="0" value="<?= e($edit['harga_beli'] ?? '') ?>"></div>
    <div class="col-md-2"><label class="form-label">Tanggal Masuk</label>
      <input class="form-control" type="date" name="tanggal_masuk" required
             value="<?= $edit ? fmtDate($edit['tanggal_masuk'], 'Y-m-d') : date('Y-m-d') ?>"></div>
    <div class="col-md-2"><label class="form-label">Tanggal Kedaluwarsa</label>
      <input class="form-control" type="date" name="tanggal_kedaluwarsa" required
             value="<?= $edit ? fmtDate($edit['tanggal_kedaluwarsa'], 'Y-m-d') : '' ?>"></div>
    <div class="col-md-2 d-flex align-items-end"><button class="btn btn-teal w-100" type="submit"><?= $edit ? 'Simpan' : 'Catat Batch' ?></button></div>
  </form>
  <?php if ($edit): ?><a href="batch.php" class="small">Batal mengubah</a><?php endif; ?>
</div>
<div class="d-flex justify-content-between align-items-center mb-2">
  <h2 class="h5 mb-0">Monitoring Batch & Kedaluwarsa</h2>
  <a class="btn btn-outline-secondary btn-sm" href="batch.php<?= $tampilkanTerhapus ? '' : '?terhapus=1' ?>">
    <?= $tampilkanTerhapus ? 'Sembunyikan yang terhapus' : 'Tampilkan yang terhapus' ?></a>
</div>
<?php if (!$rows): ?><div class="card"><?php emptyState('Belum ada batch. Catat barang masuk lewat form di atas.'); ?></div>
<?php else: ?>
<div class="card p-2"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
<thead><tr><th>Obat</th><th>Batch</th><th>Supplier</th><th>Stok</th><th>Harga Beli</th><th>Masuk</th><th>Kedaluwarsa</th><th>Sisa Hari</th><th>Status</th><th>Aksi</th></tr></thead>
<tbody>
<?php foreach ($rows as $b): $terhapus = !empty($b['deleted_at']); $sisa = daysUntil($b['tanggal_kedaluwarsa']); ?>
<tr class="<?= $terhapus ? 'table-secondary' : '' ?>">
  <td><strong><?= e($b['nama_obat']) ?></strong></td><td><?= e($b['nomor_batch']) ?></td><td><?= e($b['nama_supplier']) ?></td>
  <td><?= e($b['stok']) ?> / <?= e($b['jumlah_masuk']) ?></td><td><?= rupiah($b['harga_beli']) ?></td>
  <td><?= fmtDate($b['tanggal_masuk']) ?></td><td><?= fmtDate($b['tanggal_kedaluwarsa']) ?></td><td><?= e($sisa) ?></td>
  <td><?php if ($terhapus): ?><span class="badge bg-secondary">Terhapus</span>
      <?php elseif ($sisa !== null && $sisa < 0): ?><span class="badge bg-danger">Kedaluwarsa</span>
      <?php elseif ($sisa !== null && $sisa <= 30): ?><span class="badge bg-warning text-dark">Mendekati Kedaluwarsa</span>
      <?php else: ?><span class="badge bg-success">Aman</span><?php endif; ?></td>
  <td class="text-nowrap">
  <?php if (!$terhapus): ?>
    <a class="btn btn-sm btn-outline-primary" href="batch.php?edit=<?= e($b['_id']) ?>">Ubah</a>
    <form method="post" class="d-inline" data-confirm="Hapus batch <?= e($b['nomor_batch']) ?>?">
      <?= csrfField() ?><input type="hidden" name="_method" value="DELETE"><input type="hidden" name="id" value="<?= e($b['_id']) ?>">
      <button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button></form>
  <?php else: ?>
    <form method="post" class="d-inline"><?= csrfField() ?>
      <input type="hidden" name="_method" value="PATCH"><input type="hidden" name="id" value="<?= e($b['_id']) ?>">
      <input type="hidden" name="tampilkan_terhapus" value="1">
      <button class="btn btn-sm btn-outline-success" type="submit">Pulihkan</button></form>
  <?php endif; ?>
  </td></tr>
<?php endforeach; ?>
</tbody></table></div></div>
<?php endif; layoutFooter(); ?>
