<?php
require_once __DIR__ . '/app/bootstrap.php';
require_once __DIR__ . '/views/partials/layout.php';
$user = requireLogin();
$error = null; $ringkasan = null; $terlaris = []; $notifikasi = [];
try {
    // Notifikasi stok minimum & kedaluwarsa diperiksa otomatis tiap dashboard dibuka.
    NotifikasiService::periksa();
    $ringkasan = LaporanService::ringkasanDashboard();
    $terlaris = LaporanService::obatTerlaris(5);
    $notifikasi = array_slice(NotificationRepository::all(true), 0, 5);
} catch (Throwable $ex) { $error = 'Gagal memuat data dashboard: ' . $ex->getMessage(); }
layoutHeader('Dashboard', 'dashboard');
if ($error) { echo '<div class="alert alert-danger">' . e($error) . '</div>'; layoutFooter(); exit; }
$kartu = [
    ['Total Obat', $ringkasan['total_obat']],
    ['Supplier', $ringkasan['total_supplier']],
    ['Omzet Hari Ini', rupiah($ringkasan['omzet_hari_ini'])],
    ['Transaksi Hari Ini', $ringkasan['transaksi_hari_ini']],
    ['Obat Stok Minimum', $ringkasan['stok_minimum']],
    ['Batch Kedaluwarsa ≤30 Hari', $ringkasan['batch_kedaluwarsa']],
    ['Notifikasi Belum Dibaca', $ringkasan['notifikasi_belum_dibaca']],
];
?>
<p class="text-muted">Selamat datang, <strong><?= e($user['username']) ?></strong> (<?= e(ucfirst($user['role'])) ?>).</p>
<div class="row g-3 mb-4">
<?php foreach ($kartu as [$label, $angka]): ?>
  <div class="col-6 col-lg-3"><div class="card stat-card p-3">
    <div class="text-muted small"><?= e($label) ?></div><div class="angka"><?= e($angka) ?></div>
  </div></div>
<?php endforeach; ?>
</div>
<div class="row g-3">
  <div class="col-lg-6"><div class="card p-3">
    <h2 class="h5">Obat Terlaris</h2>
    <?php if (!$terlaris): emptyState('Belum ada penjualan tercatat.'); else: ?>
    <ul class="list-group list-group-flush">
      <?php foreach ($terlaris as $t): ?>
      <li class="list-group-item d-flex justify-content-between">
        <span><?= e($t['_id']) ?></span>
        <span class="badge bg-success"><?= e($t['total_qty']) ?> unit</span></li>
      <?php endforeach; ?>
    </ul><?php endif; ?>
  </div></div>
  <div class="col-lg-6"><div class="card p-3">
    <h2 class="h5">Notifikasi Belum Dibaca</h2>
    <?php if (!$notifikasi): emptyState('Tidak ada notifikasi baru. Jalankan pemeriksaan di menu Notifikasi.'); else: ?>
    <ul class="list-group list-group-flush">
      <?php foreach ($notifikasi as $n): ?>
      <li class="list-group-item"><strong><?= e($n['judul']) ?></strong><br>
        <span class="text-muted small"><?= e($n['pesan']) ?></span></li>
      <?php endforeach; ?>
    </ul>
    <a class="btn btn-outline-success btn-sm mt-2" href="notifikasi.php">Lihat semua notifikasi</a>
    <?php endif; ?>
  </div></div>
</div>
<?php layoutFooter(); ?>
