<?php
require_once __DIR__ . '/app/bootstrap.php';
require_once __DIR__ . '/views/partials/layout.php';
$user = requireLogin();
if (requestMethod() === 'POST') {
    csrfCheck();
    try {
        $items = [];
        foreach ($_POST['batch_id'] ?? [] as $i => $batchId) {
            if (trim((string)$batchId) === '') continue;
            $items[] = ['batch_id' => $batchId, 'qty' => $_POST['qty'][$i] ?? null];
        }
        $sale = KasirService::checkout($items, $user);
        flash('success', 'Penjualan berhasil disimpan. Total ' . rupiah($sale['total']) . '.');
        redirect('riwayat.php');
    } catch (Throwable $ex) {
        flash('danger', 'Penjualan gagal: ' . $ex->getMessage());
        redirect('kasir.php');
    }
}
// Data untuk form kasir: batch aktif stok > 0 beserta nama obat & harga jual.
$batches = array_filter(BatchRepository::allWithRelations(), fn($b) => ($b['stok'] ?? 0) > 0);
$options = [];
foreach ($batches as $b) {
    $sisa = daysUntil($b['tanggal_kedaluwarsa']);
    $options[] = [
        'id' => (string)$b['_id'], 'nama' => $b['nama_obat'], 'batch' => $b['nomor_batch'],
        'kedaluwarsa' => fmtDate($b['tanggal_kedaluwarsa']), 'sisa_hari' => $sisa,
        'stok' => (int)$b['stok'], 'harga' => (int)$b['harga_jual'],
    ];
}
layoutHeader('Kasir / Transaksi Penjualan', 'kasir');
?>
<?php if (!$options): ?>
<div class="card"><?php emptyState('Tidak ada batch dengan stok tersedia. Catat barang masuk dulu di menu Batch & Stok Gudang.'); ?></div>
<?php else: ?>
<div class="card p-3">
  <p class="text-muted small">Pilih obat per batch (tanggal kedaluwarsa ditampilkan; batch kedaluwarsa diblokir server),
     isi jumlah, subtotal & total dihitung otomatis. Stok batch berkurang saat transaksi disimpan.</p>
  <form method="post" id="form-kasir">
    <?= csrfField() ?>
    <div class="table-responsive"><table class="table align-middle" id="tabel-item">
      <thead><tr><th style="min-width:320px">Obat — Batch (Kedaluwarsa)</th><th>Harga</th><th>Stok</th><th style="width:120px">Qty</th><th>Subtotal</th><th></th></tr></thead>
      <tbody id="item-rows"></tbody>
    </table></div>
    <div class="d-flex justify-content-between align-items-center">
      <button type="button" class="btn btn-outline-success" id="tambah-baris">+ Tambah Baris</button>
      <div class="fs-5">Total: <strong id="total-harga">Rp 0</strong></div>
    </div>
    <button class="btn btn-teal w-100 mt-3" type="submit">Simpan Penjualan</button>
  </form>
</div>
<script>
var BATCHES = <?= json_encode(array_values($options), JSON_UNESCAPED_UNICODE) ?>;
var tbody = document.getElementById('item-rows');
function rupiah(n){ return 'Rp ' + n.toLocaleString('id-ID'); }
function buatBaris(){
  var tr = document.createElement('tr');
  var opts = '<option value="">- pilih obat / batch -</option>';
  BATCHES.forEach(function(b){
    var label = b.nama + ' — Batch ' + b.batch + ' (kedaluwarsa ' + b.kedaluwarsa + (b.sisa_hari < 0 ? ', SUDAH KEDALUWARSA' : ', ' + b.sisa_hari + ' hari lagi') + ')';
    opts += '<option value="' + b.id + '" data-harga="' + b.harga + '" data-stok="' + b.stok + '"' + (b.sisa_hari < 0 ? ' disabled' : '') + '>' + label + '</option>';
  });
  tr.innerHTML =
    '<td><select class="form-select batch-select" name="batch_id[]" required>' + opts + '</select></td>' +
    '<td class="harga">-</td><td class="stok">-</td>' +
    '<td><input class="form-control qty" type="number" name="qty[]" min="1" value="1" required></td>' +
    '<td class="subtotal">Rp 0</td>' +
    '<td><button type="button" class="btn btn-sm btn-outline-danger hapus-baris">Hapus</button></td>';
  tbody.appendChild(tr);
  tr.querySelector('.batch-select').addEventListener('change', hitung);
  tr.querySelector('.qty').addEventListener('input', hitung);
  tr.querySelector('.hapus-baris').addEventListener('click', function(){ tr.remove(); hitung(); });
}
function hitung(){
  var total = 0;
  tbody.querySelectorAll('tr').forEach(function(tr){
    var sel = tr.querySelector('.batch-select');
    var opt = sel.options[sel.selectedIndex];
    var harga = opt ? parseInt(opt.getAttribute('data-harga') || '0', 10) : 0;
    var stok  = opt ? opt.getAttribute('data-stok') : '-';
    var qty   = parseInt(tr.querySelector('.qty').value || '0', 10);
    if (opt && opt.value && qty > parseInt(stok, 10)) {
      tr.querySelector('.qty').setCustomValidity('Qty melebihi stok batch (' + stok + ').');
    } else { tr.querySelector('.qty').setCustomValidity(''); }
    tr.querySelector('.harga').textContent = harga ? rupiah(harga) : '-';
    tr.querySelector('.stok').textContent = stok || '-';
    tr.querySelector('.subtotal').textContent = rupiah(harga * (qty || 0));
    total += harga * (qty || 0);
  });
  document.getElementById('total-harga').textContent = rupiah(total);
}
document.getElementById('tambah-baris').addEventListener('click', buatBaris);
buatBaris();
</script>
<?php endif; layoutFooter(); ?>
