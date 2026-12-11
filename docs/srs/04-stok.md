# Modul 04 — Stok, Batch, Kartu Stok & Kedaluwarsa (Sprint 2, Prio 1)

**Peran akses:** APOTEKER & STAF kelola; KASIR hanya lihat stok total/status.

## Kebutuhan
| FR | Ringkas |
|---|---|
| 039 | Setiap mutasi (penerimaan, penjualan, retur, pembatalan, opname) update stok **dalam transaksi yang sama**. |
| 040 | Daftar barang menampilkan stok total + rincian. |
| 041 | Tabel batch: no. batch, stok, kedaluwarsa. |
| 042 | Kartu stok per barang: tanggal, jenis, referensi, masuk, keluar, saldo, petugas. |
| 043 | Tandai stok menipis (≤ min) → masuk Daftar Belanja. |
| 044 | **FEFO** saat penjualan, lanjut batch berikutnya bila kurang. |
| 045 | Tandai batch lewat kedaluwarsa → masuk Daftar Belanja. [TBC: peringatan hampir kedaluwarsa & batas hari] |
| 046 | Batch kedaluwarsa dikecualikan dari penjualan. |
| 130 | Keluarkan batch kedaluwarsa (alasan: dimusnahkan/diretur) → stok batch 0, kartu stok, hilang dari Daftar Belanja. |

## Implementasi
- Buat `StockService` sebagai **satu-satunya pintu mutasi stok** (dipakai modul 03, 05, 07, 09).
- Jenis kartu stok: `stok_awal`, `penerimaan`, `penjualan`, `batal_penjualan`, `retur_penjualan`, `opname`, `retur_supplier`, `pengeluaran_kedaluwarsa`.
- `lockForUpdate()` pada batch saat decrease; throw exception jika stok kurang.
- Scope Eloquent: `Batch::scopeActive()` (stok>0 & belum kedaluwarsa), `Barang::scopeLowStock()`.

## Halaman/route
`/obat/{id}/kartu-stok`, `/stok/batch-kedaluwarsa`, `POST /batch/{id}/keluarkan`.

## Acceptance criteria
- [ ] Jual 15 dengan batch A (10, exp lebih dekat) & B (10) → A habis, B berkurang 5; 2 baris kartu stok.
- [ ] Batch kedaluwarsa tidak pernah terpilih.
- [ ] Stok negatif mustahil (test concurrency/guard).
- [ ] Saldo kartu stok konsisten dengan stok batch.
- [ ] Keluarkan batch kedaluwarsa → stok 0 + baris kartu stok + hilang dari Daftar Belanja.
