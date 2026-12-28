<?php
// Endpoint JSON katalog obat (GET) — dipakai pencarian instan / integrasi lain.
require_once dirname(__DIR__) . '/app/bootstrap.php';
if (!currentUser()) jsonResponse(['error' => 'Belum login.'], 401);
if (requestMethod() !== 'GET') jsonResponse(['error' => 'Method tidak diizinkan.'], 405);
try {
    $rows = MedicineRepository::allWithStock(trim($_GET['q'] ?? ''));
    $data = array_map(fn($o) => [
        'id' => (string)$o['_id'], 'sku' => $o['sku'], 'nama' => $o['nama'],
        'kategori' => $o['kategori'], 'harga_jual' => (int)$o['harga_jual'],
        'stok_total' => (int)$o['stok_total'], 'stok_minimum' => (int)$o['stok_minimum'],
    ], $rows);
    jsonResponse(['data' => $data]);
} catch (Throwable $ex) {
    jsonResponse(['error' => $ex->getMessage()], 500);
}
