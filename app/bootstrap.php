<?php
// Titik masuk bersama semua halaman: .env, autoload Composer, session, helper.
$root = dirname(__DIR__);
require_once $root . '/app/config/env.php';
loadEnv($root . '/.env');
if (!is_file($root . '/vendor/autoload.php')) {
    http_response_code(500);
    exit('Folder vendor belum ada. Jalankan "composer install" di folder proyek terlebih dahulu.');
}
require_once $root . '/vendor/autoload.php';
require_once $root . '/app/config/database.php';
require_once $root . '/app/helpers/helpers.php';
require_once $root . '/app/helpers/auth.php';
require_once $root . '/app/helpers/error_log.php';
require_once $root . '/app/repositories/Repositories.php';
require_once $root . '/app/services/Services.php';

pasangPencatatError();

if (session_status() === PHP_SESSION_NONE) {
    session_name(env('SESSION_NAME', 'apotek_session'));
    session_start();
}
