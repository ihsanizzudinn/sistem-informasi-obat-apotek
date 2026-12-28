<?php
function currentUser(): ?array { return $_SESSION['user'] ?? null; }
function requireLogin(): array {
    $u = currentUser();
    if (!$u) redirect('login.php');
    return $u;
}
function requireRole(string $role): array {
    $u = requireLogin();
    if (($u['role'] ?? '') !== $role) {
        http_response_code(403);
        flash('danger', 'Halaman ini khusus Pemilik.');
        redirect('dashboard.php');
    }
    return $u;
}
function isPemilik(): bool { return (currentUser()['role'] ?? '') === 'pemilik'; }
