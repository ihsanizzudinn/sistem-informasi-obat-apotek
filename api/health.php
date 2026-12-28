<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';
try {
    db()->command(['ping' => 1]);
    jsonResponse(['status' => 'ok', 'database' => env('MONGODB_DATABASE', 'apotek'), 'waktu' => date('c')]);
} catch (Throwable $ex) {
    jsonResponse(['status' => 'error', 'pesan' => 'MongoDB tidak terhubung: ' . $ex->getMessage()], 503);
}
