// Index MongoDB - Sistem Informasi Obat di Apotek
// Jalankan di MongoDB Compass (tab Mongosh) atau mongosh:  mongosh "mongodb://localhost:27017/apotek" indexes.js
// Di Atlas: mongosh "mongodb+srv://.../apotek" indexes.js  (jangan commit connection string asli)
db = db.getSiblingDB("apotek");
db.users.createIndex({ username: 1 }, { unique: true });
db.medicines.createIndex({ sku: 1 }, { unique: true });
db.medicines.createIndex({ nama: "text", kategori: "text" });
db.medicine_batches.createIndex({ medicine_id: 1, tanggal_kedaluwarsa: 1 });
db.medicine_batches.createIndex({ nomor_batch: 1 });
db.medicine_batches.createIndex({ supplier_id: 1 });
db.sales.createIndex({ created_at: -1 });
db.notifications.createIndex({ is_read: 1, created_at: -1 });
db.notifications.createIndex({ dedupe_key: 1 }, { unique: true });
print("Index selesai dibuat.");
