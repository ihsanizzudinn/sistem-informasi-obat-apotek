<?php
use MongoDB\BSON\ObjectId;
use MongoDB\BSON\Regex;
use MongoDB\BSON\UTCDateTime;

// Repository: satu-satunya layer yang mengakses collection MongoDB.
class UserRepository {
    public static function findByUsername(string $u): ?array {
        return col('users')->findOne(['username' => $u] + aktif());
    }
    public static function all(bool $termasukTerhapus = false): array {
        $filter = $termasukTerhapus ? [] : aktif();
        return iterator_to_array(col('users')->find($filter, ['sort' => ['username' => 1]]));
    }
    public static function find($id): ?array { $o = oid($id); return $o ? col('users')->findOne(['_id' => $o]) : null; }
    public static function create(array $d) { return col('users')->insertOne($d + ['deleted_at' => null, 'created_at' => nowUtc()]); }
    public static function update($id, array $set) { return col('users')->updateOne(['_id' => oid($id)], ['$set' => $set]); }
    public static function softDelete($id) { return self::update($id, ['deleted_at' => nowUtc()]); }
    public static function restore($id) { return self::update($id, ['deleted_at' => null]); }
}

class MedicineRepository {
    // Daftar obat + stok total hasil aggregation dari batch aktif (stok tidak disimpan di dokumen obat).
    public static function allWithStock(string $q = '', bool $hanyaMinimum = false, bool $termasukTerhapus = false): array {
        $match = $termasukTerhapus ? [] : aktif();
        if ($q !== '') $match['$or'] = [
            ['nama' => new Regex(preg_quote($q, '/'), 'i')],
            ['sku'  => new Regex(preg_quote($q, '/'), 'i')],
            ['kategori' => new Regex(preg_quote($q, '/'), 'i')],
        ];
        $pipeline = [
            ['$match' => $match],
            ['$lookup' => ['from' => 'medicine_batches', 'localField' => '_id', 'foreignField' => 'medicine_id', 'as' => 'batches']],
            ['$addFields' => ['stok_total' => ['$sum' => ['$map' => [
                'input' => ['$filter' => ['input' => '$batches', 'as' => 'b', 'cond' => ['$eq' => [['$ifNull' => ['$$b.deleted_at', null]], null]]]],
                'as' => 'b', 'in' => '$$b.stok',
            ]]]]],
            ['$project' => ['batches' => 0]],
            ['$sort' => ['nama' => 1]],
        ];
        $rows = iterator_to_array(col('medicines')->aggregate($pipeline));
        if ($hanyaMinimum) $rows = array_values(array_filter($rows, fn($r) => ($r['stok_total'] ?? 0) <= ($r['stok_minimum'] ?? 0)));
        return $rows;
    }
    public static function find($id): ?array { $o = oid($id); return $o ? col('medicines')->findOne(['_id' => $o]) : null; }
    public static function skuDipakai(string $sku, $kecualiId = null): bool {
        $f = ['sku' => $sku] + aktif();
        if ($kecualiId) $f['_id'] = ['$ne' => oid($kecualiId)];
        return col('medicines')->countDocuments($f) > 0;
    }
    public static function create(array $d) { return col('medicines')->insertOne($d + ['deleted_at' => null, 'created_at' => nowUtc()]); }
    public static function update($id, array $set) { return col('medicines')->updateOne(['_id' => oid($id)], ['$set' => $set]); }
    public static function softDelete($id) { return self::update($id, ['deleted_at' => nowUtc()]); }
    public static function restore($id) { return self::update($id, ['deleted_at' => null]); }
}

class SupplierRepository {
    public static function all(bool $termasukTerhapus = false): array {
        return iterator_to_array(col('suppliers')->find($termasukTerhapus ? [] : aktif(), ['sort' => ['nama' => 1]]));
    }
    public static function find($id): ?array { $o = oid($id); return $o ? col('suppliers')->findOne(['_id' => $o]) : null; }
    public static function create(array $d) { return col('suppliers')->insertOne($d + ['deleted_at' => null, 'created_at' => nowUtc()]); }
    public static function update($id, array $set) { return col('suppliers')->updateOne(['_id' => oid($id)], ['$set' => $set]); }
    public static function softDelete($id) { return self::update($id, ['deleted_at' => nowUtc()]); }
    public static function restore($id) { return self::update($id, ['deleted_at' => null]); }
}

class BatchRepository {
    // Batch + nama obat + nama supplier lewat $lookup.
    public static function allWithRelations(bool $termasukTerhapus = false): array {
        $pipeline = [
            ['$match' => $termasukTerhapus ? [] : aktif()],
            ['$lookup' => ['from' => 'medicines', 'localField' => 'medicine_id', 'foreignField' => '_id', 'as' => 'obat']],
            ['$lookup' => ['from' => 'suppliers', 'localField' => 'supplier_id', 'foreignField' => '_id', 'as' => 'supplier']],
            ['$addFields' => [
                'nama_obat' => ['$ifNull' => [['$arrayElemAt' => ['$obat.nama', 0]], '(obat terhapus)']],
                'harga_jual' => ['$ifNull' => [['$arrayElemAt' => ['$obat.harga_jual', 0]], 0]],
                'nama_supplier' => ['$ifNull' => [['$arrayElemAt' => ['$supplier.nama', 0]], '-']],
            ]],
            ['$project' => ['obat' => 0, 'supplier' => 0]],
            ['$sort' => ['tanggal_kedaluwarsa' => 1]],
        ];
        return iterator_to_array(col('medicine_batches')->aggregate($pipeline));
    }
    public static function availableForMedicine($medicineId): array {
        return iterator_to_array(col('medicine_batches')->find(
            ['medicine_id' => oid($medicineId), 'stok' => ['$gt' => 0]] + aktif(),
            ['sort' => ['tanggal_kedaluwarsa' => 1]] // FEFO: kedaluwarsa terdekat dijual dulu
        ));
    }
    public static function find($id): ?array { $o = oid($id); return $o ? col('medicine_batches')->findOne(['_id' => $o]) : null; }
    public static function create(array $d) { return col('medicine_batches')->insertOne($d + ['deleted_at' => null, 'created_at' => nowUtc()]); }
    public static function update($id, array $set) { return col('medicine_batches')->updateOne(['_id' => oid($id)], ['$set' => $set]); }
    public static function softDelete($id) { return self::update($id, ['deleted_at' => nowUtc()]); }
    public static function restore($id) { return self::update($id, ['deleted_at' => null]); }
}

class SaleRepository {
    public static function create(array $d, $session = null) {
        $opts = $session ? ['session' => $session] : [];
        return col('sales')->insertOne($d, $opts);
    }
    public static function between(?UTCDateTime $from, ?UTCDateTime $to): array {
        $f = [];
        if ($from) $f['created_at']['$gte'] = $from;
        if ($to)   $f['created_at']['$lte'] = $to;
        return iterator_to_array(col('sales')->find($f, ['sort' => ['created_at' => -1]]));
    }
}

class NotificationRepository {
    public static function all(bool $hanyaBelumDibaca = false): array {
        $f = $hanyaBelumDibaca ? ['is_read' => false] : [];
        return iterator_to_array(col('notifications')->find($f, ['sort' => ['created_at' => -1], 'limit' => 200]));
    }
    public static function unreadCount(): int { return col('notifications')->countDocuments(['is_read' => false]); }
    public static function markRead($id) { return col('notifications')->updateOne(['_id' => oid($id)], ['$set' => ['is_read' => true]]); }
    public static function markAllRead() { return col('notifications')->updateMany(['is_read' => false], ['$set' => ['is_read' => true]]); }
    // Upsert berdasarkan dedupe_key agar pemeriksaan berulang tidak menggandakan notifikasi yang sama.
    public static function upsertByKey(string $key, array $doc): void {
        col('notifications')->updateOne(
            ['dedupe_key' => $key],
            ['$setOnInsert' => $doc + ['dedupe_key' => $key, 'is_read' => false, 'created_at' => nowUtc()]],
            ['upsert' => true]
        );
    }
}
