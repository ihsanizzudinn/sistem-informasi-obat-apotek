<?php
use MongoDB\BSON\ObjectId;
use MongoDB\BSON\UTCDateTime;

// Service: logika bisnis. Halaman PHP hanya memanggil service/repository lalu menampilkan hasil.

class KasirService {
    /**
     * Checkout penjualan. $items: [ ['batch_id'=>..., 'qty'=>...], ... ]
     * Mengembalikan dokumen sales. Melempar InvalidArgumentException/RuntimeException bila tidak valid.
     * Di MongoDB Atlas (replica set) memakai multi-document transaction.
     * Di MongoDB lokal standalone memakai fallback: update bersyarat stok cukup + kompensasi (kembalikan stok) bila gagal di tengah.
     */
    public static function checkout(array $items, array $user): array {
        if (!$items) throw new InvalidArgumentException('Keranjang kosong. Tambahkan minimal satu item.');

        // Gabungkan batch yang sama, validasi qty.
        $gabung = [];
        foreach ($items as $it) {
            $batchId = (string)($it['batch_id'] ?? '');
            $qty = filter_var($it['qty'] ?? null, FILTER_VALIDATE_INT);
            if (!oid($batchId)) throw new InvalidArgumentException('Batch tidak valid.');
            if ($qty === false || $qty < 1) throw new InvalidArgumentException('Jumlah (qty) harus bilangan bulat minimal 1.');
            $gabung[$batchId] = ($gabung[$batchId] ?? 0) + $qty;
        }

        // Validasi batch, obat, kedaluwarsa, stok; susun item ter-embed dengan snapshot nama/harga.
        $lines = []; $total = 0;
        foreach ($gabung as $batchId => $qty) {
            $batch = BatchRepository::find($batchId);
            if (!$batch || !empty($batch['deleted_at'])) throw new RuntimeException('Batch tidak ditemukan / sudah dihapus.');
            $sisaHari = daysUntil($batch['tanggal_kedaluwarsa'] ?? null);
            if ($sisaHari !== null && $sisaHari < 0) {
                throw new RuntimeException('Batch ' . $batch['nomor_batch'] . ' sudah kedaluwarsa (' . fmtDate($batch['tanggal_kedaluwarsa']) . '), penjualan diblokir.');
            }
            if (($batch['stok'] ?? 0) < $qty) {
                throw new RuntimeException('Stok batch ' . $batch['nomor_batch'] . ' tidak mencukupi (tersisa ' . (int)$batch['stok'] . ').');
            }
            $obat = MedicineRepository::find($batch['medicine_id']);
            if (!$obat || !empty($obat['deleted_at'])) throw new RuntimeException('Data obat untuk batch ' . $batch['nomor_batch'] . ' tidak ditemukan.');
            $harga = (int)$obat['harga_jual'];
            $lines[] = [
                'medicine_id' => $obat['_id'], 'batch_id' => $batch['_id'],
                'nama_obat' => $obat['nama'], 'nomor_batch' => $batch['nomor_batch'],
                'tanggal_kedaluwarsa' => $batch['tanggal_kedaluwarsa'],
                'qty' => $qty, 'harga_satuan' => $harga, 'subtotal' => $harga * $qty,
            ];
            $total += $harga * $qty;
        }

        $sale = [
            'user_id' => oid($user['id']), 'username' => $user['username'],
            'items' => $lines, 'total' => $total, 'created_at' => nowUtc(),
        ];

        if (self::isReplicaSet()) {
            $session = mongoClient()->startSession();
            try {
                $session->startTransaction();
                foreach ($lines as $l) self::kurangiStok($l, $session);
                $res = SaleRepository::create($sale, $session);
                $session->commitTransaction();
                $sale['_id'] = $res->getInsertedId();
            } catch (Throwable $ex) {
                try { $session->abortTransaction(); } catch (Throwable $ignored) {}
                throw $ex;
            } finally { $session->endSession(); }
        } else {
            // Fallback standalone: kurangi satu per satu dengan syarat stok cukup; bila gagal, kembalikan yang sudah terkurangi.
            $sudah = [];
            try {
                foreach ($lines as $l) { self::kurangiStok($l, null); $sudah[] = $l; }
                $res = SaleRepository::create($sale);
                $sale['_id'] = $res->getInsertedId();
            } catch (Throwable $ex) {
                foreach ($sudah as $l) {
                    col('medicine_batches')->updateOne(['_id' => $l['batch_id']], ['$inc' => ['stok' => $l['qty']]]);
                }
                throw $ex;
            }
        }
        return $sale;
    }

    private static function kurangiStok(array $line, $session): void {
        $opts = $session ? ['session' => $session] : [];
        $res = col('medicine_batches')->updateOne(
            ['_id' => $line['batch_id'], 'stok' => ['$gte' => $line['qty']]] + aktif(),
            ['$inc' => ['stok' => -$line['qty']]],
            $opts
        );
        if ($res->getModifiedCount() !== 1) {
            throw new RuntimeException('Stok batch ' . $line['nomor_batch'] . ' berubah / tidak mencukupi saat checkout. Transaksi dibatalkan.');
        }
    }

    private static function isReplicaSet(): bool {
        try {
            $hello = db()->command(['hello' => 1])->toArray()[0] ?? [];
            return !empty($hello['setName']);
        } catch (Throwable $ex) { return false; }
    }
}

class NotifikasiService {
    // Pengganti trigger trg_peringatan_stok_minimum + stored procedure cek_kadaluwarsa():
    // pemeriksaan dijalankan service PHP memakai aggregation, hasilnya disimpan ke collection notifications.
    public static function periksa(): array {
        $dibuat = 0; $hariIni = date('Y-m-d');
        foreach (MedicineRepository::allWithStock() as $o) {
            if (($o['stok_total'] ?? 0) <= ($o['stok_minimum'] ?? 0)) {
                NotificationRepository::upsertByKey("stok-minimum-{$o['_id']}-$hariIni", [
                    'tipe' => 'stok_minimum', 'medicine_id' => $o['_id'],
                    'judul' => 'Stok minimum: ' . $o['nama'],
                    'pesan' => "Stok {$o['nama']} tersisa {$o['stok_total']} (batas minimum {$o['stok_minimum']}). Segera pesan ulang ke supplier.",
                ]);
                $dibuat++;
            }
        }
        $batas = new UTCDateTime((time() + 30 * 86400) * 1000);
        $batches = col('medicine_batches')->find(
            ['tanggal_kedaluwarsa' => ['$lte' => $batas], 'stok' => ['$gt' => 0]] + aktif(),
            ['sort' => ['tanggal_kedaluwarsa' => 1]]
        );
        foreach ($batches as $b) {
            $obat = MedicineRepository::find($b['medicine_id']);
            $nama = $obat['nama'] ?? '(obat terhapus)';
            $sisa = daysUntil($b['tanggal_kedaluwarsa']);
            $tipe = ($sisa !== null && $sisa < 0) ? 'kedaluwarsa' : 'mendekati_kedaluwarsa';
            NotificationRepository::upsertByKey("$tipe-{$b['_id']}-$hariIni", [
                'tipe' => $tipe, 'batch_id' => $b['_id'], 'medicine_id' => $b['medicine_id'],
                'judul' => ($tipe === 'kedaluwarsa' ? 'Sudah kedaluwarsa: ' : 'Mendekati kedaluwarsa: ') . $nama,
                'pesan' => "Batch {$b['nomor_batch']} ($nama) kedaluwarsa " . fmtDate($b['tanggal_kedaluwarsa']) .
                           ($sisa !== null ? " ($sisa hari lagi)" : '') . ", sisa stok {$b['stok']}.",
            ]);
            $dibuat++;
        }
        return ['diperiksa_pada' => date('d-m-Y H:i'), 'notifikasi_relevan' => $dibuat];
    }
}

class LaporanService {
    public static function stokDanNilai(): array {
        $rows = MedicineRepository::allWithStock();
        $totalNilai = 0; $totalUnit = 0;
        foreach ($rows as &$r) {
            $r['nilai_stok'] = ($r['stok_total'] ?? 0) * ($r['harga_jual'] ?? 0);
            $totalNilai += $r['nilai_stok']; $totalUnit += $r['stok_total'] ?? 0;
        }
        return ['rows' => $rows, 'total_nilai' => $totalNilai, 'total_unit' => $totalUnit];
    }
    // Barang masuk per supplier (aggregation: $lookup supplier + $group).
    public static function barangMasukPerSupplier(): array {
        $pipeline = [
            ['$match' => aktif()],
            ['$lookup' => ['from' => 'suppliers', 'localField' => 'supplier_id', 'foreignField' => '_id', 'as' => 'supplier']],
            ['$addFields' => ['nama_supplier' => ['$ifNull' => [['$arrayElemAt' => ['$supplier.nama', 0]], '-']]]],
            ['$group' => [
                '_id' => '$nama_supplier',
                'jumlah_batch' => ['$sum' => 1],
                'total_unit_masuk' => ['$sum' => '$jumlah_masuk'],
                'total_pengeluaran' => ['$sum' => ['$multiply' => ['$jumlah_masuk', '$harga_beli']]],
            ]],
            ['$sort' => ['total_pengeluaran' => -1]],
        ];
        return iterator_to_array(col('medicine_batches')->aggregate($pipeline));
    }
    public static function penjualanPeriode(?UTCDateTime $from, ?UTCDateTime $to): array {
        $sales = SaleRepository::between($from, $to);
        $omzet = 0; $unit = 0;
        foreach ($sales as $s) { $omzet += $s['total'] ?? 0; foreach ($s['items'] ?? [] as $i) $unit += $i['qty'] ?? 0; }
        return ['sales' => $sales, 'transaksi' => count($sales), 'unit' => $unit, 'omzet' => $omzet];
    }
    // Obat terlaris (aggregation: $unwind items ter-embed + $group).
    public static function obatTerlaris(int $limit = 10): array {
        $pipeline = [
            ['$unwind' => '$items'],
            ['$group' => [
                '_id' => '$items.nama_obat',
                'total_qty' => ['$sum' => '$items.qty'],
                'total_pendapatan' => ['$sum' => '$items.subtotal'],
                'transaksi' => ['$sum' => 1],
            ]],
            ['$sort' => ['total_qty' => -1]],
            ['$limit' => $limit],
        ];
        return iterator_to_array(col('sales')->aggregate($pipeline));
    }
    public static function ringkasanDashboard(): array {
        $awalHari = dateToUtc(date('Y-m-d'));
        $penjualanHariIni = self::penjualanPeriode($awalHari, null);
        $obat = MedicineRepository::allWithStock();
        $stokMinimum = count(array_filter($obat, fn($o) => ($o['stok_total'] ?? 0) <= ($o['stok_minimum'] ?? 0)));
        $batas = new UTCDateTime((time() + 30 * 86400) * 1000);
        $batchKedaluwarsa = col('medicine_batches')->countDocuments(
            ['tanggal_kedaluwarsa' => ['$lte' => $batas], 'stok' => ['$gt' => 0]] + aktif());
        return [
            'total_obat' => count($obat),
            'total_supplier' => col('suppliers')->countDocuments(aktif()),
            'omzet_hari_ini' => $penjualanHariIni['omzet'],
            'transaksi_hari_ini' => $penjualanHariIni['transaksi'],
            'stok_minimum' => $stokMinimum,
            'batch_kedaluwarsa' => $batchKedaluwarsa,
            'notifikasi_belum_dibaca' => NotificationRepository::unreadCount(),
        ];
    }
}

class OpenFdaService {
    // External API publik openFDA (tanpa API key) dipanggil dari PHP via cURL.
    public static function cariObat(string $keyword): array {
        $url = 'https://api.fda.gov/drug/label.json?limit=5&search=' .
               urlencode('openfda.brand_name:"' . $keyword . '" OR openfda.generic_name:"' . $keyword . '"');
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10, CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_HTTPHEADER => ['Accept: application/json'],
            ]);
            $body = curl_exec($ch);
            $errno = curl_errno($ch); $error = curl_error($ch);
            $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
            if ($errno) return ['ok' => false, 'pesan' => 'Gagal menghubungi openFDA (timeout/jaringan): ' . $error, 'hasil' => []];
        } else {
            // Server tanpa extension cURL: pakai stream HTTP bawaan PHP.
            $ctx = stream_context_create(['http' => [
                'timeout' => 10, 'ignore_errors' => true,
                'header' => "Accept: application/json\r\n",
            ]]);
            $body = @file_get_contents($url, false, $ctx);
            $status = 0;
            foreach ($http_response_header ?? [] as $h) {
                if (preg_match('#^HTTP/\S+ (\d+)#', $h, $m)) $status = (int)$m[1];
            }
            if ($body === false) return ['ok' => false, 'pesan' => 'Gagal menghubungi openFDA (timeout/jaringan).', 'hasil' => []];
        }
        if ($status === 404) return ['ok' => true, 'pesan' => 'Tidak ada hasil untuk kata kunci tersebut di openFDA.', 'hasil' => []];
        if ($status !== 200 || !$body) return ['ok' => false, 'pesan' => "openFDA mengembalikan status HTTP $status.", 'hasil' => []];
        $json = json_decode($body, true);
        $hasil = [];
        foreach ($json['results'] ?? [] as $r) {
            $hasil[] = [
                'brand_name' => $r['openfda']['brand_name'][0] ?? '-',
                'generic_name' => $r['openfda']['generic_name'][0] ?? '-',
                'manufacturer' => $r['openfda']['manufacturer_name'][0] ?? '-',
                'purpose' => isset($r['purpose'][0]) ? (function_exists('mb_substr') ? mb_substr($r['purpose'][0], 0, 300) : substr($r['purpose'][0], 0, 300)) : '-',
                'warnings' => isset($r['warnings'][0]) ? (function_exists('mb_substr') ? mb_substr($r['warnings'][0], 0, 300) : substr($r['warnings'][0], 0, 300)) : '-', 
            ];
        }
        return ['ok' => true, 'pesan' => count($hasil) . ' hasil ditemukan.', 'hasil' => $hasil];
    }
}
