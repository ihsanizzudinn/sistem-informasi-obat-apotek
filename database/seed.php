<?php
// Seed database apotek lewat PHP (pengganti mongosh bila tidak tersedia).
// Jalankan dari folder proyek:  php database/seed.php
// PERINGATAN: script ini mengosongkan collection apotek lalu mengisi ulang data contoh.
// Isi sama dengan database/mongodb/indexes.js + validation.js + seed.js.
if (php_sapi_name() !== 'cli') { http_response_code(403); exit('Hanya untuk CLI.'); }

$root = dirname(__DIR__);
require_once $root . '/app/config/env.php';
loadEnv($root . '/.env');
require_once $root . '/vendor/autoload.php';
require_once $root . '/app/config/database.php';

use MongoDB\BSON\UTCDateTime;

$db = db();
$collections = ['users', 'medicines', 'suppliers', 'medicine_batches', 'sales', 'notifications'];
foreach ($collections as $c) { $db->selectCollection($c)->deleteMany([]); }

// --- Index (sama dengan indexes.js) ---
$db->users->createIndex(['username' => 1], ['unique' => true]);
$db->medicines->createIndex(['sku' => 1], ['unique' => true]);
$db->medicines->createIndex(['nama' => 'text', 'kategori' => 'text']);
$db->medicine_batches->createIndex(['medicine_id' => 1, 'tanggal_kedaluwarsa' => 1]);
$db->medicine_batches->createIndex(['nomor_batch' => 1]);
$db->medicine_batches->createIndex(['supplier_id' => 1]);
$db->sales->createIndex(['created_at' => -1]);
$db->notifications->createIndex(['is_read' => 1, 'created_at' => -1]);
$db->notifications->createIndex(['dedupe_key' => 1], ['unique' => true]);
echo "Index selesai dibuat.\n";

// --- Validasi $jsonSchema (sama dengan validation.js) ---
$schemas = [
    'users' => ['bsonType' => 'object', 'required' => ['username', 'password_hash', 'role'],
        'properties' => ['username' => ['bsonType' => 'string'], 'password_hash' => ['bsonType' => 'string'],
            'role' => ['enum' => ['pemilik', 'karyawan']], 'deleted_at' => ['bsonType' => ['date', 'null']]]],
    'medicines' => ['bsonType' => 'object', 'required' => ['sku', 'nama', 'kategori', 'harga_jual', 'stok_minimum'],
        'properties' => ['sku' => ['bsonType' => 'string'], 'nama' => ['bsonType' => 'string'],
            'kategori' => ['bsonType' => 'string'],
            'harga_jual' => ['bsonType' => ['int', 'long', 'double'], 'minimum' => 0],
            'stok_minimum' => ['bsonType' => ['int', 'long'], 'minimum' => 0],
            'deleted_at' => ['bsonType' => ['date', 'null']]]],
    'suppliers' => ['bsonType' => 'object', 'required' => ['nama', 'alamat', 'telepon'],
        'properties' => ['nama' => ['bsonType' => 'string'], 'alamat' => ['bsonType' => 'string'],
            'telepon' => ['bsonType' => 'string'], 'deleted_at' => ['bsonType' => ['date', 'null']]]],
    'medicine_batches' => ['bsonType' => 'object',
        'required' => ['medicine_id', 'supplier_id', 'nomor_batch', 'stok', 'jumlah_masuk', 'harga_beli', 'tanggal_masuk', 'tanggal_kedaluwarsa'],
        'properties' => ['medicine_id' => ['bsonType' => 'objectId'], 'supplier_id' => ['bsonType' => 'objectId'],
            'nomor_batch' => ['bsonType' => 'string'],
            'stok' => ['bsonType' => ['int', 'long'], 'minimum' => 0],
            'jumlah_masuk' => ['bsonType' => ['int', 'long'], 'minimum' => 1],
            'harga_beli' => ['bsonType' => ['int', 'long', 'double'], 'minimum' => 0],
            'tanggal_masuk' => ['bsonType' => 'date'], 'tanggal_kedaluwarsa' => ['bsonType' => 'date'],
            'deleted_at' => ['bsonType' => ['date', 'null']]]],
    'sales' => ['bsonType' => 'object', 'required' => ['items', 'total', 'created_at'],
        'properties' => ['items' => ['bsonType' => 'array', 'minItems' => 1,
                'items' => ['bsonType' => 'object',
                    'required' => ['medicine_id', 'batch_id', 'nama_obat', 'nomor_batch', 'qty', 'harga_satuan', 'subtotal'],
                    'properties' => ['qty' => ['bsonType' => ['int', 'long'], 'minimum' => 1]]]],
            'total' => ['bsonType' => ['int', 'long', 'double'], 'minimum' => 0],
            'created_at' => ['bsonType' => 'date']]],
    'notifications' => ['bsonType' => 'object', 'required' => ['tipe', 'judul', 'pesan', 'is_read', 'dedupe_key'],
        'properties' => ['tipe' => ['enum' => ['stok_minimum', 'mendekati_kedaluwarsa', 'kedaluwarsa']],
            'judul' => ['bsonType' => 'string'], 'pesan' => ['bsonType' => 'string'],
            'is_read' => ['bsonType' => 'bool'], 'dedupe_key' => ['bsonType' => 'string']]],
];
$existing = [];
foreach ($db->listCollections() as $info) { $existing[] = $info->getName(); }
foreach ($schemas as $nama => $schema) {
    $validator = ['$jsonSchema' => $schema];
    if (in_array($nama, $existing, true)) {
        foreach ($db->command(['collMod' => $nama, 'validator' => $validator,
            'validationLevel' => 'moderate', 'validationAction' => 'warn']) as $r) { /* jalankan */ }
    } else {
        $db->createCollection($nama, ['validator' => $validator,
            'validationLevel' => 'moderate', 'validationAction' => 'warn']);
    }
    echo "validator: $nama\n";
}
echo "Validasi \$jsonSchema selesai.\n";

// --- Data contoh (sama dengan seed.js) ---
$sekarang = new UTCDateTime();
$hari = fn(int $n) => new UTCDateTime((time() + $n * 86400) * 1000);

$db->users->insertMany([
    ['username' => 'pemilik',  'password_hash' => '$2b$10$2BGHYn9f40hXyUSFm/ZbjuACDsVsB9G0.7BGAUlvUpsyWF3DcMD/W', 'role' => 'pemilik',  'deleted_at' => null, 'created_at' => $sekarang],
    ['username' => 'karyawan', 'password_hash' => '$2b$10$B/CbaIJm1eTIyLB.Q0mkEejSD/I2MBQtuCXgon8J1P9vurrb.Lagm', 'role' => 'karyawan', 'deleted_at' => null, 'created_at' => $sekarang],
]);

$sup = [];
foreach ([
    ['PT Kimia Farma Trading', 'Jl. Veteran No. 9, Jakarta Pusat', '021-3847709'],
    ['PT Anugrah Argon Medica', 'Jl. Bintaro Raya No. 10, Jakarta Selatan', '021-7355600'],
    ['PT Enseval Putera Megatrading', 'Jl. Pulo Lentut No. 10, Jakarta Timur', '021-46822442'],
] as [$nama, $alamat, $telepon]) {
    $sup[] = $db->suppliers->insertOne(['nama' => $nama, 'alamat' => $alamat, 'telepon' => $telepon,
        'deleted_at' => null, 'created_at' => $sekarang])->getInsertedId();
}

$obatId = [];
foreach ([
    ['OBT-001', 'Paracetamol 500 mg', 'Analgesik', 8000, 20],
    ['OBT-002', 'Amoxicillin 500 mg', 'Antibiotik', 15000, 15],
    ['OBT-003', 'Ibuprofen 400 mg', 'Analgesik', 12000, 10],
    ['OBT-004', 'Cetirizine 10 mg', 'Antihistamin', 10000, 10],
    ['OBT-005', 'Omeprazole 20 mg', 'Antasida', 18000, 10],
    ['OBT-006', 'Vitamin C 500 mg', 'Vitamin', 25000, 15],
    ['OBT-007', 'Betadine Antiseptik 30 ml', 'Antiseptik', 22000, 5],
    ['OBT-008', 'Oralit Sachet', 'Elektrolit', 3000, 30],
] as [$sku, $nama, $kategori, $harga, $minimum]) {
    $obatId[$sku] = $db->medicines->insertOne(['sku' => $sku, 'nama' => $nama, 'kategori' => $kategori,
        'harga_jual' => $harga, 'stok_minimum' => $minimum,
        'deleted_at' => null, 'created_at' => $sekarang])->getInsertedId();
}

// sku, indeks supplier, nomor_batch, stok, harga_beli, masuk (hari), kedaluwarsa (hari)
foreach ([
    ['OBT-001', 0, 'PCM-2401', 120, 4500, -60, 300],
    ['OBT-001', 0, 'PCM-2312', 18, 4300, -200, 20],
    ['OBT-002', 1, 'AMX-2402', 60, 9000, -45, 240],
    ['OBT-003', 1, 'IBU-2403', 8, 7000, -90, 180],
    ['OBT-004', 2, 'CTZ-2401', 45, 5500, -30, 365],
    ['OBT-005', 0, 'OMP-2311', 12, 11000, -150, 12],
    ['OBT-006', 2, 'VTC-2404', 80, 15000, -20, 400],
    ['OBT-007', 1, 'BTD-2309', 6, 14000, -300, -5],
    ['OBT-008', 0, 'ORL-2405', 25, 1500, -15, 500],
] as [$sku, $s, $batch, $stok, $beli, $masuk, $kedaluwarsa]) {
    $db->medicine_batches->insertOne([
        'medicine_id' => $obatId[$sku], 'supplier_id' => $sup[$s], 'nomor_batch' => $batch,
        'stok' => $stok, 'jumlah_masuk' => $stok, 'harga_beli' => $beli,
        'tanggal_masuk' => $hari($masuk), 'tanggal_kedaluwarsa' => $hari($kedaluwarsa),
        'deleted_at' => null, 'created_at' => $sekarang,
    ]);
}

echo "Seed selesai: 2 user, 3 supplier, 8 obat, 9 batch.\n";
echo "Login demo -> pemilik/pemilik123, karyawan/karyawan123\n";
