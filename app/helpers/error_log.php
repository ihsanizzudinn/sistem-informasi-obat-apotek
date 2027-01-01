<?php
// Pencatat error aplikasi: tiap request/fitur yang gagal dicatat ke collection
// error_logs di MongoDB, lalu ditampilkan di halaman Log Error (khusus Pemilik).
// Pencatatan tidak boleh membuat aplikasi ikut gagal, jadi semua dibungkus try/catch.

function catatError(string $sumber, string $pesan, string $level = 'error'): void {
    try {
        $u = function_exists('currentUser') ? currentUser() : null;
        col('error_logs')->insertOne([
            'waktu'   => new MongoDB\BSON\UTCDateTime(),
            'level'   => $level,               // error | warning
            'sumber'  => $sumber,              // halaman/fitur, mis. login, kasir, openfda
            'method'  => $_SERVER['REQUEST_METHOD'] ?? 'CLI',
            'url'     => $_SERVER['REQUEST_URI'] ?? '-',
            'pesan'   => $pesan,
            'user'    => $u['username'] ?? '-',
            'role'    => $u['role'] ?? '-',
            'ip'      => $_SERVER['REMOTE_ADDR'] ?? '-',
        ]);
    } catch (Throwable $ignored) {
        // Database sedang bermasalah: lewati pencatatan, jangan ganggu request utama.
    }
}

// Tangkap error PHP yang tidak tertangani catch mana pun (fatal, warning, notice).
function pasangPencatatError(): void {
    set_error_handler(function (int $severity, string $message, string $file, int $line): bool {
        if (!(error_reporting() & $severity)) return false;
        $level = in_array($severity, [E_WARNING, E_USER_WARNING, E_NOTICE, E_USER_NOTICE, E_DEPRECATED], true)
            ? 'warning' : 'error';
        catatError(basename($file) . ':' . $line, $message, $level);
        return false; // biarkan PHP tetap menampilkan/mencatat seperti biasa
    });
    set_exception_handler(function (Throwable $ex): void {
        catatError(basename($ex->getFile()) . ':' . $ex->getLine(), $ex->getMessage());
        http_response_code(500);
        echo 'Terjadi kesalahan pada aplikasi. Silakan kembali ke halaman sebelumnya.';
    });
}
