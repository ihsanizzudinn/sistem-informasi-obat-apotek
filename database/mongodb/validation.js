// Validasi $jsonSchema per collection utama (pengganti constraint tabel relasional).
// Jalankan setelah seed / sebelum data produksi. validationAction "warn" agar data lama tidak ditolak keras.
db = db.getSiblingDB("apotek");
function buatCollection(nama, schema) {
  if (db.getCollectionNames().includes(nama)) {
    db.runCommand({ collMod: nama, validator: { $jsonSchema: schema }, validationLevel: "moderate", validationAction: "warn" });
  } else {
    db.createCollection(nama, { validator: { $jsonSchema: schema }, validationLevel: "moderate", validationAction: "warn" });
  }
  print("validator:", nama);
}
buatCollection("users", {
  bsonType: "object", required: ["username", "password_hash", "role"],
  properties: {
    username: { bsonType: "string" }, password_hash: { bsonType: "string" },
    role: { enum: ["pemilik", "karyawan"] },
    deleted_at: { bsonType: ["date", "null"] }
  }
});
buatCollection("medicines", {
  bsonType: "object", required: ["sku", "nama", "kategori", "harga_jual", "stok_minimum"],
  properties: {
    sku: { bsonType: "string" }, nama: { bsonType: "string" }, kategori: { bsonType: "string" },
    harga_jual: { bsonType: ["int", "long", "double"], minimum: 0 },
    stok_minimum: { bsonType: ["int", "long"], minimum: 0 },
    deleted_at: { bsonType: ["date", "null"] }
  }
});
buatCollection("suppliers", {
  bsonType: "object", required: ["nama", "alamat", "telepon"],
  properties: { nama: { bsonType: "string" }, alamat: { bsonType: "string" }, telepon: { bsonType: "string" },
    deleted_at: { bsonType: ["date", "null"] } }
});
buatCollection("medicine_batches", {
  bsonType: "object",
  required: ["medicine_id", "supplier_id", "nomor_batch", "stok", "jumlah_masuk", "harga_beli", "tanggal_masuk", "tanggal_kedaluwarsa"],
  properties: {
    medicine_id: { bsonType: "objectId" }, supplier_id: { bsonType: "objectId" },
    nomor_batch: { bsonType: "string" },
    stok: { bsonType: ["int", "long"], minimum: 0 },
    jumlah_masuk: { bsonType: ["int", "long"], minimum: 1 },
    harga_beli: { bsonType: ["int", "long", "double"], minimum: 0 },
    tanggal_masuk: { bsonType: "date" }, tanggal_kedaluwarsa: { bsonType: "date" },
    deleted_at: { bsonType: ["date", "null"] }
  }
});
buatCollection("sales", {
  bsonType: "object", required: ["items", "total", "created_at"],
  properties: {
    items: { bsonType: "array", minItems: 1, items: {
      bsonType: "object", required: ["medicine_id", "batch_id", "nama_obat", "nomor_batch", "qty", "harga_satuan", "subtotal"],
      properties: { qty: { bsonType: ["int", "long"], minimum: 1 } }
    }},
    total: { bsonType: ["int", "long", "double"], minimum: 0 },
    created_at: { bsonType: "date" }
  }
});
buatCollection("notifications", {
  bsonType: "object", required: ["tipe", "judul", "pesan", "is_read", "dedupe_key"],
  properties: {
    tipe: { enum: ["stok_minimum", "mendekati_kedaluwarsa", "kedaluwarsa"] },
    judul: { bsonType: "string" }, pesan: { bsonType: "string" },
    is_read: { bsonType: "bool" }, dedupe_key: { bsonType: "string" }
  }
});
print("Validasi $jsonSchema selesai.");
