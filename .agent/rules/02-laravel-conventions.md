# Konvensi Kode Laravel

- **Controller tipis.** Logika bisnis di `app/Services/*` (mis. `StockService`, `PriceCalculator`, `ChangeLogService`, `ShoppingListService`). Validasi di `FormRequest`.
- **Semua mutasi stok lewat `StockService`** (satu pintu): `increase()`, `decrease()` (FEFO), `adjust()`, `restore()`. Di dalamnya: `DB::transaction` + lock baris batch (`lockForUpdate`) + tulis kartu stok.
- **Role**: enum `Role` (OWNER, APOTEKER, STAF, KASIR) + middleware `role:` + Policy. Cek server-side di tiap route.
- **Uang**: simpan integer/decimal(15,0)? ikuti migrasi yang ada; hitung dengan `bcmath`/integer, bukan float.
- **Soft delete**: `SoftDeletes` pada Barang & User. Status aktif/nonaktif terpisah dari soft delete.
- **Catatan perubahan**: model append-only; blokir `update`/`delete` di level model (throw exception).
- **Seeder**: data fiktif, ±5 baris per tabel master; user demo 4 peran (`owner`, `apoteker`, `staf`, `kasir`).
- **Format**: helper `rupiah()` dan `tanggal_id()`; locale `id`, timezone `Asia/Jakarta`.
- **Test**: tiap modul punya Feature test untuk acceptance criteria di `docs/srs/<modul>.md`, termasuk uji **akses ditolak** untuk peran yang tidak berhak.
- **Nama**: tabel/kolom ikuti migrasi yang sudah ada; kelas & method bahasa Inggris, label UI bahasa Indonesia.
- Jangan tambah package berbayar / yang butuh internet saat runtime.
