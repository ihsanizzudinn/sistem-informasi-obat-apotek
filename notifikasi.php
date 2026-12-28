<?php
require_once __DIR__ . '/app/bootstrap.php';
require_once __DIR__ . '/views/partials/layout.php';
requireLogin();
if (requestMethod() === 'POST') {
    csrfCheck();
    $aksi = $_POST['aksi'] ?? '';
    if ($aksi === 'periksa') {
        $hasil = NotifikasiService::periksa();
        flash('success', "Pemeriksaan stok minimum & kedaluwarsa selesai ({$hasil['diperiksa_pada']}). {$hasil['notifikasi_relevan']} kondisi perlu perhatian.");
    } elseif ($aksi === 'baca') {
        NotificationRepository::markRead($_POST['id'] ?? '');
        flash('success', 'Notifikasi ditandai sudah dibaca.');
    } elseif ($aksi === 'baca_semua') {
        NotificationRepository::markAllRead();
        flash('success', 'Semua notifikasi ditandai sudah dibaca.');
    }
    redirect('notifikasi.php' . (isset($_POST['belum']) ? '?belum=1' : ''));
}
$hanyaBelum = isset($_GET['belum']);
$rows = NotificationRepository::all($hanyaBelum);
layoutHeader('Notifikasi & Peringatan Dini', 'notifikasi');
?>
<div class="d-flex flex-wrap gap-2 mb-3">
  <form method="post"><?= csrfField() ?><input type="hidden" name="aksi" value="periksa">
    <button class="btn btn-teal" type="submit">Jalankan Pemeriksaan Manual</button></form>
  <form method="post"><?= csrfField() ?><input type="hidden" name="aksi" value="baca_semua">
    <button class="btn btn-outline-success" type="submit">Tandai Semua Dibaca</button></form>
  <a class="btn btn-outline-secondary" href="notifikasi.php<?= $hanyaBelum ? '' : '?belum=1' ?>">
    <?= $hanyaBelum ? 'Tampilkan semua' : 'Filter belum dibaca' ?></a>
</div>
<p class="text-muted small">Pemeriksaan manual adalah pengganti trigger <code>trg_peringatan_stok_minimum</code> dan
stored procedure <code>cek_kadaluwarsa()</code> pada rancangan MariaDB: logikanya dijalankan service PHP dengan
aggregation MongoDB, hasilnya disimpan ke collection <code>notifications</code>.</p>
<?php if (!$rows): ?><div class="card"><?php emptyState('Tidak ada notifikasi. Klik "Jalankan Pemeriksaan Manual" untuk memeriksa stok & kedaluwarsa.'); ?></div>
<?php else: ?>
<div class="card p-2"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
<thead><tr><th>Waktu</th><th>Tipe</th><th>Judul & Pesan</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
<?php foreach ($rows as $n): ?>
<tr class="<?= empty($n['is_read']) ? '' : 'text-muted' ?>">
  <td class="text-nowrap"><?= fmtDate($n['created_at'], 'd-m-Y H:i') ?></td>
  <td><span class="badge <?= ($n['tipe'] ?? '') === 'kedaluwarsa' ? 'bg-danger' : 'bg-warning text-dark' ?>"><?= e(str_replace('_', ' ', $n['tipe'] ?? '-')) ?></span></td>
  <td><strong><?= e($n['judul']) ?></strong><br><span class="small"><?= e($n['pesan']) ?></span></td>
  <td><?= empty($n['is_read']) ? '<span class="badge bg-primary">Belum dibaca</span>' : '<span class="badge bg-secondary">Sudah dibaca</span>' ?></td>
  <td><?php if (empty($n['is_read'])): ?>
    <form method="post"><?= csrfField() ?><input type="hidden" name="aksi" value="baca">
      <input type="hidden" name="id" value="<?= e($n['_id']) ?>">
      <?php if ($hanyaBelum): ?><input type="hidden" name="belum" value="1"><?php endif; ?>
      <button class="btn btn-sm btn-outline-success" type="submit">Tandai dibaca</button></form>
  <?php endif; ?></td>
</tr>
<?php endforeach; ?>
</tbody></table></div></div>
<?php endif; layoutFooter(); ?>
