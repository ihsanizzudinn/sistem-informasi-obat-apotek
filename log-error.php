<?php
require_once __DIR__ . '/app/bootstrap.php';
require_once __DIR__ . '/views/partials/layout.php';
requireRole('pemilik');

$level = $_GET['level'] ?? '';
$filter = in_array($level, ['error', 'warning'], true) ? ['level' => $level] : [];
$logs = [];
$error = null;
try {
    $logs = col('error_logs')->find($filter, ['sort' => ['waktu' => -1], 'limit' => 100])->toArray();
    $totalError = col('error_logs')->countDocuments(['level' => 'error']);
    $totalWarning = col('error_logs')->countDocuments(['level' => 'warning']);
} catch (Throwable $ex) {
    $error = 'Gagal memuat log error: ' . $ex->getMessage();
    $totalError = $totalWarning = 0;
}

layoutHeader('Log Error', 'log-error');
?>
<p class="text-muted">Catatan request dan fitur yang gagal, terbaru di atas. Halaman ini khusus Pemilik.</p>
<div class="row g-3 mb-3">
  <div class="col-md-3"><div class="card stat-card p-3"><div class="text-muted small">Total Error</div><div class="angka"><?= (int)$totalError ?></div></div></div>
  <div class="col-md-3"><div class="card stat-card p-3"><div class="text-muted small">Total Warning</div><div class="angka"><?= (int)$totalWarning ?></div></div></div>
</div>
<form method="get" class="row g-2 mb-3">
  <div class="col-auto">
    <select name="level" class="form-select">
      <option value="">Semua level</option>
      <option value="error" <?= $level === 'error' ? 'selected' : '' ?>>Error</option>
      <option value="warning" <?= $level === 'warning' ? 'selected' : '' ?>>Warning</option>
    </select>
  </div>
  <div class="col-auto"><button class="btn btn-teal" type="submit">Tampilkan</button></div>
  <div class="col-auto"><a class="btn btn-outline-secondary" href="log-error.php">Reset</a></div>
</form>
<?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
<?php if (!$logs && !$error): ?>
  <?php emptyState('Belum ada error tercatat. Aplikasi berjalan bersih.'); ?>
<?php else: ?>
<div class="table-responsive">
<table class="table table-striped align-middle">
  <thead><tr><th>Waktu</th><th>Level</th><th>Sumber</th><th>Request</th><th>Pesan</th><th>User</th></tr></thead>
  <tbody>
  <?php foreach ($logs as $log): ?>
    <tr>
      <td class="text-nowrap"><?= e(isset($log['waktu']) ? $log['waktu']->toDateTime()->setTimezone(new DateTimeZone('Asia/Jakarta'))->format('d-m-Y H:i:s') : '-') ?></td>
      <td><span class="badge bg-<?= ($log['level'] ?? '') === 'error' ? 'danger' : 'warning text-dark' ?>"><?= e($log['level'] ?? '-') ?></span></td>
      <td><?= e($log['sumber'] ?? '-') ?></td>
      <td class="text-nowrap"><?= e(($log['method'] ?? '-') . ' ' . ($log['url'] ?? '-')) ?></td>
      <td><?= e($log['pesan'] ?? '-') ?></td>
      <td><?= e(($log['user'] ?? '-') . ' (' . ($log['role'] ?? '-') . ')') ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<?php endif; ?>
<?php layoutFooter(); ?>
