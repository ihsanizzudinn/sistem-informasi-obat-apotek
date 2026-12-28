// Seed data awal - Sistem Informasi Obat di Apotek
// Jalankan: mongosh "mongodb://localhost:27017/apotek" seed.js
// Atlas   : mongosh "mongodb+srv://USER:PASSWORD@cluster.../apotek" seed.js
// PERINGATAN: script ini mengosongkan collection apotek lalu mengisi ulang data contoh.
db = db.getSiblingDB("apotek");
["users", "medicines", "suppliers", "medicine_batches", "sales", "notifications"].forEach(function (c) {
  db[c].deleteMany({});
});

var sekarang = new Date();
function hariDariSekarang(n) { var d = new Date(); d.setDate(d.getDate() + n); return d; }

// Akun demo (password di-hash bcrypt, diverifikasi PHP password_verify):
//   pemilik  / pemilik123    (role Pemilik)
//   karyawan / karyawan123   (role Karyawan)
db.users.insertMany([
  { username: "pemilik",  password_hash: "$2b$10$2BGHYn9f40hXyUSFm/ZbjuACDsVsB9G0.7BGAUlvUpsyWF3DcMD/W", role: "pemilik",  deleted_at: null, created_at: sekarang },
  { username: "karyawan", password_hash: "$2b$10$B/CbaIJm1eTIyLB.Q0mkEejSD/I2MBQtuCXgon8J1P9vurrb.Lagm", role: "karyawan", deleted_at: null, created_at: sekarang }
]);

var sup1 = db.suppliers.insertOne({ nama: "PT Kimia Farma Trading", alamat: "Jl. Veteran No. 9, Jakarta Pusat", telepon: "021-3847709", deleted_at: null, created_at: sekarang }).insertedId;
var sup2 = db.suppliers.insertOne({ nama: "PT Anugrah Argon Medica", alamat: "Jl. Bintaro Raya No. 10, Jakarta Selatan", telepon: "021-7355600", deleted_at: null, created_at: sekarang }).insertedId;
var sup3 = db.suppliers.insertOne({ nama: "PT Enseval Putera Megatrading", alamat: "Jl. Pulo Lentut No. 10, Jakarta Timur", telepon: "021-46822442", deleted_at: null, created_at: sekarang }).insertedId;

var obatData = [
  ["OBT-001", "Paracetamol 500 mg", "Analgesik", 8000, 20],
  ["OBT-002", "Amoxicillin 500 mg", "Antibiotik", 15000, 15],
  ["OBT-003", "Ibuprofen 400 mg", "Analgesik", 12000, 10],
  ["OBT-004", "Cetirizine 10 mg", "Antihistamin", 10000, 10],
  ["OBT-005", "Omeprazole 20 mg", "Antasida", 18000, 10],
  ["OBT-006", "Vitamin C 500 mg", "Vitamin", 25000, 15],
  ["OBT-007", "Betadine Antiseptik 30 ml", "Antiseptik", 22000, 5],
  ["OBT-008", "Oralit Sachet", "Elektrolit", 3000, 30]
];
var obatId = {};
obatData.forEach(function (o) {
  obatId[o[0]] = db.medicines.insertOne({
    sku: o[0], nama: o[1], kategori: o[2], harga_jual: o[3], stok_minimum: o[4],
    deleted_at: null, created_at: sekarang
  }).insertedId;
});

// Batch contoh: ada yang aman, mendekati kedaluwarsa (<=30 hari), sudah kedaluwarsa, dan stok menipis.
var batchData = [
  // sku, supplier, nomor_batch, stok/jumlah_masuk, harga_beli, masuk (hari lalu), kedaluwarsa (hari dari sekarang)
  ["OBT-001", sup1, "PCM-2401", 120, 4500, -60, 300],
  ["OBT-001", sup1, "PCM-2312", 18, 4300, -200, 20],
  ["OBT-002", sup2, "AMX-2402", 60, 9000, -45, 240],
  ["OBT-003", sup2, "IBU-2403", 8, 7000, -90, 180],
  ["OBT-004", sup3, "CTZ-2401", 45, 5500, -30, 365],
  ["OBT-005", sup1, "OMP-2311", 12, 11000, -150, 12],
  ["OBT-006", sup3, "VTC-2404", 80, 15000, -20, 400],
  ["OBT-007", sup2, "BTD-2309", 6, 14000, -300, -5],
  ["OBT-008", sup1, "ORL-2405", 25, 1500, -15, 500]
];
batchData.forEach(function (b) {
  db.medicine_batches.insertOne({
    medicine_id: obatId[b[0]], supplier_id: b[1], nomor_batch: b[2],
    stok: b[3], jumlah_masuk: b[3], harga_beli: b[4],
    tanggal_masuk: hariDariSekarang(b[5]), tanggal_kedaluwarsa: hariDariSekarang(b[6]),
    deleted_at: null, created_at: sekarang
  });
});

print("Seed selesai: 2 user, 3 supplier, 8 obat, 9 batch.");
print("Login demo -> pemilik/pemilik123, karyawan/karyawan123");
