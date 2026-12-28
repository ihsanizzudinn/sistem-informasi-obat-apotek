<?php
require_once __DIR__ . '/app/bootstrap.php';
require_once __DIR__ . '/views/partials/layout.php';
requireLogin();
$method = requestMethod();
if ($method !== 'GET') {
    csrfCheck();
    try {
        if ($method === 'POST' || $method === 'PUT') {
            $nama = trim($_POST['nama'] ?? ''); $alamat = trim($_POST['alamat'] ?? ''); $telepon = trim($_POST['telepon'] ?? '');
            if ($nama === '' || $alamat === '' || !preg_match('/^[0-9+\-\s]{8,20}$/', $telepon)) {
                throw new InvalidArgumentException('Nama dan alamat wajib diisi; telepon harus 8-20 digit/karakter +-.');
            }
            $data = ['nama' => $nama, 'alamat' => $alamat, 'telepon' => $telepon];
            if ($method === 'POST') { SupplierRepository::create($data); flash('success', "Supplier $nama ditambahkan."); }
            else { SupplierRepository::update($_POST['id'] ?? '', $data); flash('success', "Supplier $nama diperbarui."); }
        } elseif ($method === 'DELETE') { SupplierRepository::softDelete($_POST['id'] ?? ''); flash('success', 'Supplier dihapus (soft delete).'); }
        elseif ($method === 'PATCH') { SupplierRepository::restore($_POST['id'] ?? ''); flash('success', 'Supplier dipulihkan.'); }
    } catch (Throwable $ex) { flash('danger', $ex->getMessage()); }
    redirect('supplier.php' . (isset($_POST['tampilkan_terhapus']) ? '?terhapus=1' : ''));
}
$tampilkanTerhapus = isset($_GET['terhapus']);
$edit = isset($_GET['edit']) ? SupplierRepository::find($_GET['edit']) : null;
$rows = SupplierRepository::all($tampilkanTerhapus);
layoutHeader('Supplier', 'supplier');
?>
<div class="card p-3 mb-4">
  <h2 class="h5"><?= $edit ? 'Ubah Supplier' : 'Tambah Supplier' ?></h2>
  <form method="post" class="row g-2">
    <?= csrfField() ?>
    <?php if ($edit): ?><input type="hidden" name="_method" value="PUT"><input type="hidden" name="id" value="<?= e($edit['_id']) ?>"><?php endif; ?>
    <div class="col-md-3"><label class="form-label">Nama Supplier</label>
      <input class="form-control" name="nama" required maxlength="100" value="<?= e($edit['nama'] ?? '') ?>"></div>
    <div class="col-md-5"><label class="form-label">Alamat</label>
      <input class="form-control" name="alamat" required maxlength="200" value="<?= e($edit['alamat'] ?? '') ?>"></div>
    <div class="col-md-2"><label class="form-label">Telepon</label>
      <input class="form-control" name="telepon" required pattern="[0-9+\-\s]{8,20}" value="<?= e($edit['telepon'] ?? '') ?>" placeholder="0812-xxxx"></div>
    <div class="col-md-2 d-flex align-items-end"><button class="btn btn-teal w-100" type="submit"><?= $edit ? 'Simpan' : 'Tambah' ?></button></div>
  </form>
  <?php if ($edit): ?><a href="supplier.php" class="small">Batal mengubah</a><?php endif; ?>
</div>
<div class="d-flex justify-content-between align-items-center mb-2">
  <h2 class="h5 mb-0">Daftar Supplier</h2>
  <a class="btn btn-outline-secondary btn-sm" href="supplier.php<?= $tampilkanTerhapus ? '' : '?terhapus=1' ?>">
    <?= $tampilkanTerhapus ? 'Sembunyikan yang terhapus' : 'Tampilkan yang terhapus' ?></a>
</div>
<?php if (!$rows): ?><div class="card"><?php emptyState('Belum ada supplier.'); ?></div>
<?php else: ?>
<div class="card p-2"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
<thead><tr><th>Nama</th><th>Alamat</th><th>Telepon</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
<?php foreach ($rows as $s): $terhapus = !empty($s['deleted_at']); ?>
<tr class="<?= $terhapus ? 'table-secondary' : '' ?>">
  <td><strong><?= e($s['nama']) ?></strong></td><td><?= e($s['alamat']) ?></td><td><?= e($s['telepon']) ?></td>
  <td><?= $terhapus ? '<span class="badge bg-secondary">Terhapus</span>' : '<span class="badge bg-success">Aktif</span>' ?></td>
  <td class="text-nowrap">
  <?php if (!$terhapus): ?>
    <a class="btn btn-sm btn-outline-primary" href="supplier.php?edit=<?= e($s['_id']) ?>">Ubah</a>
    <form method="post" class="d-inline" data-confirm="Hapus supplier <?= e($s['nama']) ?>?">
      <?= csrfField() ?><input type="hidden" name="_method" value="DELETE"><input type="hidden" name="id" value="<?= e($s['_id']) ?>">
      <button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button></form>
  <?php else: ?>
    <form method="post" class="d-inline"><?= csrfField() ?>
      <input type="hidden" name="_method" value="PATCH"><input type="hidden" name="id" value="<?= e($s['_id']) ?>">
      <input type="hidden" name="tampilkan_terhapus" value="1">
      <button class="btn btn-sm btn-outline-success" type="submit">Pulihkan</button></form>
  <?php endif; ?>
  </td></tr>
<?php endforeach; ?>
</tbody></table></div></div>
<?php endif; layoutFooter(); ?>
