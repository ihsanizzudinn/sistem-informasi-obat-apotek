<?php
require_once __DIR__ . '/app/bootstrap.php';
require_once __DIR__ . '/views/partials/layout.php';
requireLogin();
$q = trim($_GET['q'] ?? '');
$hasil = null;
if ($q !== '') $hasil = OpenFdaService::cariObat($q);
layoutHeader('Info Obat (External API openFDA)', 'info');
?>
<p class="text-muted small">Data diambil langsung dari API publik
<a href="https://open.fda.gov/apis/drug/label/" target="_blank" rel="noopener">openFDA Drug Label</a>
oleh PHP via cURL (timeout 10 detik). Contoh kata kunci: <em>paracetamol</em>, <em>ibuprofen</em>, <em>amoxicillin</em>.</p>
<form class="row g-2 mb-3" method="get">
  <div class="col-md-6"><input class="form-control" name="q" required minlength="3"
       placeholder="Nama obat (Inggris)..." value="<?= e($q) ?>"></div>
  <div class="col-auto"><button class="btn btn-teal" type="submit">Cari di openFDA</button></div>
</form>
<?php if ($hasil !== null): ?>
  <?php if (!$hasil['ok']): ?>
    <div class="alert alert-danger"><?= e($hasil['pesan']) ?> Coba lagi beberapa saat.</div>
  <?php elseif (!$hasil['hasil']): ?>
    <div class="card"><?php emptyState($hasil['pesan']); ?></div>
  <?php else: ?>
    <p class="text-success small"><?= e($hasil['pesan']) ?></p>
    <div class="row g-3">
    <?php foreach ($hasil['hasil'] as $r): ?>
      <div class="col-md-6"><div class="card p-3 h-100">
        <h2 class="h6"><?= e($r['brand_name']) ?> <span class="text-muted">(<?= e($r['generic_name']) ?>)</span></h2>
        <p class="small mb-1"><strong>Produsen:</strong> <?= e($r['manufacturer']) ?></p>
        <p class="small mb-1"><strong>Kegunaan:</strong> <?= e($r['purpose']) ?></p>
        <p class="small mb-0"><strong>Peringatan:</strong> <?= e($r['warnings']) ?></p>
      </div></div>
    <?php endforeach; ?>
    </div>
  <?php endif; ?>
<?php endif; layoutFooter(); ?>
