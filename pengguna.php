<?php
require_once __DIR__ . '/app/bootstrap.php';
require_once __DIR__ . '/views/partials/layout.php';
$me = requireRole('pemilik');
$method = requestMethod();
if ($method !== 'GET') {
    csrfCheck();
    try {
        $aksi = $_POST['aksi'] ?? '';
        if ($method === 'POST' && $aksi === 'tambah') {
            $username = trim($_POST['username'] ?? ''); $password = $_POST['password'] ?? '';
            $role = $_POST['role'] ?? '';
            if (!preg_match('/^[a-zA-Z0-9._]{3,30}$/', $username)) throw new InvalidArgumentException('Username 3-30 karakter huruf/angka/titik/underscore.');
            if (strlen($password) < 6) throw new InvalidArgumentException('Password minimal 6 karakter.');
            if (!in_array($role, ['pemilik', 'karyawan'], true)) throw new InvalidArgumentException('Role tidak valid.');
            if (UserRepository::findByUsername($username)) throw new InvalidArgumentException("Username $username sudah dipakai.");
            UserRepository::create(['username' => $username, 'password_hash' => password_hash($password, PASSWORD_BCRYPT), 'role' => $role]);
            flash('success', "Pengguna $username ($role) ditambahkan.");
        } elseif ($method === 'PUT') { // ubah role
            $id = $_POST['id'] ?? ''; $role = $_POST['role'] ?? '';
            if (!oid($id) || !in_array($role, ['pemilik', 'karyawan'], true)) throw new InvalidArgumentException('Data tidak valid.');
            if ((string)$id === (string)$me['id'] && $role !== 'pemilik') throw new InvalidArgumentException('Anda tidak dapat menurunkan role akun sendiri.');
            UserRepository::update($id, ['role' => $role]);
            flash('success', 'Role pengguna diperbarui.');
        } elseif ($method === 'PATCH' && $aksi === 'reset_password') {
            $id = $_POST['id'] ?? ''; $password = $_POST['password_baru'] ?? '';
            if (!oid($id) || strlen($password) < 6) throw new InvalidArgumentException('Password baru minimal 6 karakter.');
            UserRepository::update($id, ['password_hash' => password_hash($password, PASSWORD_BCRYPT)]);
            flash('success', 'Password pengguna berhasil direset.');
        } elseif ($method === 'DELETE') {
            if ((string)($_POST['id'] ?? '') === (string)$me['id']) throw new InvalidArgumentException('Anda tidak dapat menghapus akun sendiri.');
            UserRepository::softDelete($_POST['id'] ?? '');
            flash('success', 'Pengguna dihapus (soft delete).');
        } elseif ($method === 'PATCH' && $aksi === 'pulihkan') {
            UserRepository::restore($_POST['id'] ?? '');
            flash('success', 'Pengguna dipulihkan.');
        }
    } catch (Throwable $ex) { flash('danger', $ex->getMessage()); }
    redirect('pengguna.php' . (isset($_POST['tampilkan_terhapus']) ? '?terhapus=1' : ''));
}
$tampilkanTerhapus = isset($_GET['terhapus']);
$rows = UserRepository::all($tampilkanTerhapus);
layoutHeader('Manajemen Pengguna', 'pengguna');
?>
<div class="card p-3 mb-4">
  <h2 class="h5">Tambah Pengguna</h2>
  <form method="post" class="row g-2">
    <?= csrfField() ?><input type="hidden" name="aksi" value="tambah">
    <div class="col-md-3"><label class="form-label">Username</label>
      <input class="form-control" name="username" required pattern="[a-zA-Z0-9._]{3,30}"></div>
    <div class="col-md-3"><label class="form-label">Password</label>
      <input class="form-control" type="password" name="password" required minlength="6"></div>
    <div class="col-md-3"><label class="form-label">Role</label>
      <select class="form-select" name="role" required>
        <option value="karyawan">Karyawan</option><option value="pemilik">Pemilik</option></select></div>
    <div class="col-md-3 d-flex align-items-end"><button class="btn btn-teal w-100" type="submit">Tambah Pengguna</button></div>
  </form>
</div>
<div class="d-flex justify-content-between align-items-center mb-2">
  <h2 class="h5 mb-0">Daftar Pengguna</h2>
  <a class="btn btn-outline-secondary btn-sm" href="pengguna.php<?= $tampilkanTerhapus ? '' : '?terhapus=1' ?>">
    <?= $tampilkanTerhapus ? 'Sembunyikan yang terhapus' : 'Tampilkan yang terhapus' ?></a>
</div>
<?php if (!$rows): ?><div class="card"><?php emptyState('Belum ada pengguna.'); ?></div>
<?php else: ?>
<div class="card p-2"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
<thead><tr><th>Username</th><th>Role</th><th>Status</th><th>Ubah Role</th><th>Reset Password</th><th>Aksi</th></tr></thead><tbody>
<?php foreach ($rows as $u): $terhapus = !empty($u['deleted_at']); ?>
<tr class="<?= $terhapus ? 'table-secondary' : '' ?>">
  <td><strong><?= e($u['username']) ?></strong><?= (string)$u['_id'] === (string)$me['id'] ? ' <span class="badge bg-info text-dark">Anda</span>' : '' ?></td>
  <td><span class="badge <?= $u['role'] === 'pemilik' ? 'bg-success' : 'bg-primary' ?>"><?= e(ucfirst($u['role'])) ?></span></td>
  <td><?= $terhapus ? '<span class="badge bg-secondary">Terhapus</span>' : '<span class="badge bg-success">Aktif</span>' ?></td>
  <td><?php if (!$terhapus): ?>
    <form method="post" class="d-flex gap-1"><?= csrfField() ?>
      <input type="hidden" name="_method" value="PUT"><input type="hidden" name="id" value="<?= e($u['_id']) ?>">
      <select class="form-select form-select-sm" name="role">
        <option value="karyawan" <?= $u['role'] === 'karyawan' ? 'selected' : '' ?>>Karyawan</option>
        <option value="pemilik" <?= $u['role'] === 'pemilik' ? 'selected' : '' ?>>Pemilik</option></select>
      <button class="btn btn-sm btn-outline-primary" type="submit">Simpan</button></form>
  <?php endif; ?></td>
  <td><?php if (!$terhapus): ?>
    <form method="post" class="d-flex gap-1" data-confirm="Reset password <?= e($u['username']) ?>?"><?= csrfField() ?>
      <input type="hidden" name="_method" value="PATCH"><input type="hidden" name="aksi" value="reset_password">
      <input type="hidden" name="id" value="<?= e($u['_id']) ?>">
      <input class="form-control form-control-sm" type="password" name="password_baru" required minlength="6" placeholder="password baru">
      <button class="btn btn-sm btn-outline-warning" type="submit">Reset</button></form>
  <?php endif; ?></td>
  <td class="text-nowrap">
  <?php if (!$terhapus): ?>
    <form method="post" class="d-inline" data-confirm="Hapus pengguna <?= e($u['username']) ?>?"><?= csrfField() ?>
      <input type="hidden" name="_method" value="DELETE"><input type="hidden" name="id" value="<?= e($u['_id']) ?>">
      <button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button></form>
  <?php else: ?>
    <form method="post" class="d-inline"><?= csrfField() ?>
      <input type="hidden" name="_method" value="PATCH"><input type="hidden" name="aksi" value="pulihkan">
      <input type="hidden" name="id" value="<?= e($u['_id']) ?>"><input type="hidden" name="tampilkan_terhapus" value="1">
      <button class="btn btn-sm btn-outline-success" type="submit">Pulihkan</button></form>
  <?php endif; ?></td>
</tr>
<?php endforeach; ?>
</tbody></table></div></div>
<?php endif; layoutFooter(); ?>
