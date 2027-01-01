<?php
http_response_code(404);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>404 - Halaman Tidak Ditemukan - Sistem Informasi Obat di Apotek</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="/assets/css/app.css" rel="stylesheet">
</head>
<body>
<div class="login-wrap">
  <div class="card login-card shadow p-4 text-center">
    <div class="fs-1 mb-2">💊</div>
    <h1 class="h4 mb-1">Apotek Sehat</h1>
    <p class="text-muted small">Sistem Informasi Obat di Apotek</p>
    <div class="display-4 fw-bold my-3" style="color:var(--teal-dark)">404</div>
    <h2 class="h5">Halaman tidak ditemukan</h2>
    <p class="text-muted">Alamat yang Anda buka tidak ada atau sudah dipindahkan. Periksa kembali alamatnya, atau kembali ke halaman utama.</p>
    <div class="d-grid gap-2 mt-3">
      <a class="btn btn-teal" href="/dashboard.php">Ke Dashboard</a>
      <a class="btn btn-outline-secondary" href="/login.php">Ke Halaman Login</a>
    </div>
  </div>
</div>
</body>
</html>
