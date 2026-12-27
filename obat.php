<?php
require_once __DIR__ . '/app/bootstrap.php';
require_once __DIR__ . '/views/partials/layout.php';
requireLogin();
$method = requestMethod();
if ($method !== 'GET') {
    csrfCheck();
    try {
        if ($method === 'POST') { // tambah
            $sku = strtoupper(trim($_POST['sku'] ?? ''));
            $nama = trim($_POST['nama'] ?? ''); $kategori = trim($_POST['kategori'] ?? '');
            $harga = filter_var($_POST['harga_jual'] ?? null, FILTER_VALIDATE_INT);
            $minimum = filter_var($_POST['stok_minimum'] ?? null, FILTER_VALIDATE_INT);
            if ($sku === '' || $nama === '' || $kategori === '' || $harga === false || $harga < 0 || $minimum === false || $minimum < 0) {
                throw new InvalidArgumentException('Semua field wajib diisi; harga dan stok minimum harus bilangan bulat ≥ 0.');
            }
            if (MedicineRepository::skuDipakai($sku)) throw new InvalidArgumentException("SKU $sku sudah dipakai obat lain.");
            MedicineRepository::create(['sku' => $sku, 'nama' => $nama, 'kategori' => $kategori,
                'harga_jual' => $harga, 'stok_minimum' => $minimum]);
            flash('success', "Obat $nama berhasil ditambahkan (stok awal 0, isi lewat Batch).");
        } elseif ($method === 'PUT') { // ubah
            $id = $_POST['id'] ?? '';
            $sku = strtoupper(trim($_POST['sku'] ?? ''));
            $nama = trim($_POST['nama'] ?? ''); $kategori = trim($_POST['kategori'] ?? '');
            $harga = filter_var($_POST['harga_jual'] ?? null, FILTER_VALIDATE_INT);
            $minimum = filter_var($_POST['stok_minimum'] ?? null, FILTER_VALIDATE_INT);
            if (!oid($id) || $sku === '' || $nama === '' || $kategori === '' || $harga === false || $harga < 0 || $minimum === false || $minimum < 0) {
                throw new InvalidArgumentException('Data obat tidak valid.');
            }
            if (MedicineRepository::skuDipakai($sku, $id)) throw new InvalidArgumentException("SKU $sku sudah dipakai obat lain.");
            MedicineRepository::update($id, ['sku' => $sku, 'nama' => $nama, 'kategori' => $kategori,
                'harga_jual' => $harga, 'stok_minimum' => $minimum]);
            flash('success', "Obat $nama berhasil diperbarui.");
        } elseif ($method === 'DELETE') {
            MedicineRepository::softDelete($_POST['id'] ?? '');
            flash('success', 'Obat dihapus (soft delete) dan dapat dipulihkan.');
        } elseif ($method === 'PATCH') {
            MedicineRepository::restore($_POST['id'] ?? '');
            flash('success', 'Obat berhasil dipulihkan.');
        }
    } catch (Throwable $ex) { flash('danger', $ex->getMessage()); }
    redirect('obat.php' . (isset($_POST['tampilkan_terhapus']) ? '?terhapus=1' : ''));
}
$tampilkanTerhapus = isset($_GET['terhapus']);
$edit = isset($_GET['edit']) ? MedicineRepository::find($_GET['edit']) : null;
$rows = MedicineRepository::allWithStock('', false, $tampilkanTerhapus);
layoutHeader('Data Obat', 'obat');
?>
<div class="card p-3 mb-4">
  <h2 class="h5"><?= $edit ? 'Ubah Obat' : 'Tambah Obat Baru' ?></h2>
  <form method="post" class="row g-2">
    <?= csrfField() ?>
    <?php if ($edit): ?><input type="hidden" name="_method" value="PUT"><input type="hidden" name="id" value="<?= e($edit['_id']) ?>"><?php endif; ?>
    <div class="col-md-2"><label class="form-label">SKU</label>
      <input class="form-control" name="sku" required maxlength="30" value="<?= e($edit['sku'] ?? '') ?>"></div>
    <div class="col-md-3"><label class="form-label">Nama Obat</label>
      <input class="form-control" name="nama" required maxlength="100" value="<?= e($edit['nama'] ?? '') ?>"></div>
    <div class="col-md-2"><label class="form-label">Kategori</label>
      <input class="form-control" name="kategori" required maxlength="50" value="<?= e($edit['kategori'] ?? '') ?>" placeholder="mis. Analgesik"></div>
    <div class="col-md-2"><label class="form-label">Harga Jual (Rp)</label>
      <input class="form-control" type="number" name="harga_jual" required min="0" step="1" value="<?= e($edit['harga_jual'] ?? '') ?>"></div>
    <div class="col-md-2"><label class="form-label">Stok Minimum</label>
      <input class="form-control" type="number" name="stok_minimum" required min="0" step="1" value="<?= e($edit['stok_minimum'] ?? '10') ?>"></div>
    <div class="col-md-1 d-flex align-items-end"><button class="btn btn-teal w-100" type="submit"><?= $edit ? 'Simpan' : 'Tambah' ?></button></div>
  </form>
  <?php if ($edit): ?><a href="obat.php" class="small">Batal mengubah</a><?php endif; ?>
</div>
<div class="d-flex justify-content-between align-items-center mb-2">
  <h2 class="h5 mb-0">Daftar Obat</h2>
  <a class="btn btn-outline-secondary btn-sm" href="obat.php<?= $tampilkanTerhapus ? '' : '?terhapus=1' ?>">
    <?= $tampilkanTerhapus ? 'Sembunyikan yang terhapus' : 'Tampilkan yang terhapus' ?></a>
</div>
<?php if (!$rows): ?><div class="card"><?php emptyState('Belum ada data obat. Tambahkan lewat form di atas.'); ?></div>
<?php else: ?>
<div class="card p-2"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
<thead><tr><th>SKU</th><th>Nama</th><th>Kategori</th><th>Harga Jual</th><th>Stok Total</th><th>Minimum</th><th>Status</th><th>Aksi</th></tr></thead>
<tbody>
<?php foreach ($rows as $o): $terhapus = !empty($o['deleted_at']); $minimum = ($o['stok_total'] ?? 0) <= ($o['stok_minimum'] ?? 0); ?>
<tr class="<?= $terhapus ? 'table-secondary' : '' ?>">
  <td><?= e($o['sku']) ?></td><td><strong><?= e($o['nama']) ?></strong></td><td><?= e($o['kategori']) ?></td>
  <td><?= rupiah($o['harga_jual']) ?></td><td><?= e($o['stok_total']) ?></td><td><?= e($o['stok_minimum']) ?></td>
  <td><?php if ($terhapus): ?><span class="badge bg-secondary">Terhapus</span>
      <?php elseif ($minimum): ?><span class="badge bg-danger">Stok Minimum</span>
      <?php else: ?><span class="badge bg-success">Stok Aman</span><?php endif; ?></td>
  <td class="text-nowrap">
    <?php if (!$terhapus): ?>
      <a class="btn btn-sm btn-outline-primary" href="obat.php?edit=<?= e($o['_id']) ?>">Ubah</a>
      <form method="post" class="d-inline" data-confirm="Hapus obat <?= e($o['nama']) ?>? Data dapat dipulihkan.">
        <?= csrfField() ?><input type="hidden" name="_method" value="DELETE"><input type="hidden" name="id" value="<?= e($o['_id']) ?>">
        <button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button></form>
    <?php else: ?>
      <form method="post" class="d-inline">
        <?= csrfField() ?><input type="hidden" name="_method" value="PATCH"><input type="hidden" name="id" value="<?= e($o['_id']) ?>">
        <input type="hidden" name="tampilkan_terhapus" value="1">
        <button class="btn btn-sm btn-outline-success" type="submit">Pulihkan</button></form>
    <?php endif; ?>
  </td>
</tr>
<?php endforeach; ?>
</tbody></table></div></div>
<?php endif; layoutFooter(); ?>
