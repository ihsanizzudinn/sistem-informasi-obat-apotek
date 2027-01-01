<?php
require_once __DIR__ . '/app/bootstrap.php';
if (currentUser()) redirect('dashboard.php');
$error = null;
if (requestMethod() === 'POST') {
    csrfCheck();
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    if ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        try {
            $user = UserRepository::findByUsername($username);
            if ($user && password_verify($password, $user['password_hash'] ?? '')) {
                session_regenerate_id(true);
                $_SESSION['user'] = ['id' => (string)$user['_id'], 'username' => $user['username'], 'role' => $user['role']];
                redirect('dashboard.php');
            }
            catatError('login', 'Login gagal untuk username: ' . $username, 'warning');
            $error = 'Username atau password salah.';
        } catch (Throwable $ex) {
            catatError('login', $ex->getMessage());
            $error = 'Tidak dapat terhubung ke database. Pastikan MongoDB berjalan dan .env benar.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Login - Sistem Informasi Obat di Apotek</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="assets/css/app.css" rel="stylesheet">
</head>
<body>
<div class="login-wrap">
  <div class="card login-card shadow p-4">
    <div class="text-center mb-3">
      <div class="fs-1">💊</div>
      <h1 class="h4 mb-0">Apotek Sehat</h1>
      <p class="text-muted small">Sistem Informasi Obat di Apotek</p>
    </div>
    <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
    <form method="post" novalidate>
      <?= csrfField() ?>
      <div class="mb-3">
        <label class="form-label" for="username">Username</label>
        <input class="form-control" id="username" name="username" required minlength="3" autocomplete="username"
               value="<?= e($_POST['username'] ?? '') ?>">
        <div class="invalid-feedback">Username minimal 3 karakter.</div>
      </div>
      <div class="mb-3">
        <label class="form-label" for="password">Password</label>
        <input class="form-control" type="password" id="password" name="password" required minlength="6" autocomplete="current-password">
        <div class="invalid-feedback">Password minimal 6 karakter.</div>
      </div>
      <button class="btn btn-teal w-100" type="submit">Masuk</button>
    </form>
    <p class="text-muted small mt-3 mb-0">Akun demo ada di README (pemilik / karyawan).</p>
  </div>
</div>
<script>
// Validasi client-side (Bootstrap) sebelum submit; server tetap memvalidasi ulang.
document.querySelector('form').addEventListener('submit', function (ev) {
  if (!this.checkValidity()) { ev.preventDefault(); this.classList.add('was-validated'); }
});
</script>
<script src="assets/js/app.js"></script>
</body>
</html>
