<?php
// Layout bersama: sidebar + topbar Bootstrap. Panggil layoutHeader('Judul', 'menu-aktif') dan layoutFooter().
function layoutHeader(string $judul, string $aktif = ''): void {
    $u = currentUser();
    $menus = [
        ['dashboard.php', 'Dashboard', 'dashboard'],
        ['katalog.php', 'Katalog Obat', 'katalog'],
        ['kasir.php', 'Kasir / Penjualan', 'kasir'],
        ['riwayat.php', 'Riwayat Penjualan', 'riwayat'],
        ['obat.php', 'Data Obat', 'obat'],
        ['batch.php', 'Batch & Stok Gudang', 'batch'],
        ['supplier.php', 'Supplier', 'supplier'],
        ['notifikasi.php', 'Notifikasi', 'notifikasi'],
        ['info-obat.php', 'Info Obat (openFDA)', 'info'],
    ];
    if (isPemilik()) {
        $menus[] = ['laporan.php', 'Laporan', 'laporan'];
        $menus[] = ['pengguna.php', 'Manajemen Pengguna', 'pengguna'];
        $menus[] = ['log-error.php', 'Log Error', 'log-error'];
    }
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($judul) ?> - Sistem Informasi Obat di Apotek</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="assets/css/app.css" rel="stylesheet">
</head>
<body>
<div class="container-fluid">
<div class="row">
<nav class="col-md-3 col-lg-2 sidebar p-3">
  <div class="brand mb-1">💊 Apotek Sehat</div>
  <div class="small mb-3">Sistem Informasi Obat</div>
  <ul class="nav flex-column">
  <?php foreach ($menus as [$url, $label, $key]): ?>
    <li class="nav-item"><a class="nav-link <?= $aktif === $key ? 'active' : '' ?>" href="<?= e($url) ?>"><?= e($label) ?></a></li>
  <?php endforeach; ?>
  </ul>
  <hr class="border-light">
  <div class="small">Masuk sebagai <strong><?= e($u['username'] ?? '-') ?></strong>
    <span class="badge bg-light text-dark"><?= e(ucfirst($u['role'] ?? '')) ?></span></div>
  <form method="post" action="logout.php" class="mt-2">
    <?= csrfField() ?>
    <button class="btn btn-outline-light btn-sm w-100" type="submit">Logout</button>
  </form>
</nav>
<main class="col-md-9 col-lg-10 p-4">
  <h1 class="h3 mb-3"><?= e($judul) ?></h1>
  <?php foreach (takeFlashes() as $f): ?>
    <div class="alert alert-<?= e($f['type']) ?> alert-dismissible fade show"><?= e($f['msg']) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
  <?php endforeach; ?>
<?php
}
function layoutFooter(): void { ?>
</main>
</div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/app.js"></script>
</body>
</html>
<?php }
function emptyState(string $pesan): void {
    echo '<div class="empty-state"><div class="fs-1">📭</div><p class="mb-0">' . e($pesan) . '</p></div>';
}
