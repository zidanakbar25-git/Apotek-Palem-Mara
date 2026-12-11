---
description: Audit modul yang sudah dibuat terhadap SRS (tanpa mengubah kode)
---

Input: nama modul.
1. Baca `docs/srs/<modul>.md` dan `.agent/rules/*`.
2. Telusuri kode terkait. Untuk setiap FR dan acceptance criteria, tandai ✅/⚠️/❌ dengan referensi file:baris.
3. Periksa: hak akses server-side, atomisitas stok, soft delete, aset offline, kebocoran harga beli/laba ke KASIR, N+1 query.
4. Keluarkan daftar temuan berurutan prioritas. **Jangan ubah kode.**
