# Modul 12 — Daftar Belanja (Sprint 3, Prio 1)

**Peran akses:** APOTEKER & STAF kelola/cetak; OWNER lihat sebagai laporan.

## Kebutuhan
| FR | Ringkas |
|---|---|
| 127 | Otomatis kumpulkan barang **habis**, **menipis** (≤ min), atau punya **batch kedaluwarsa**; tampilkan alasan masuk daftar. |
| 128 | Kelompokkan per supplier utama; tampil stok saat ini + **jumlah usulan beli = stok minimum − stok saat ini** [TBC]; qty bisa diubah sebelum cetak. |
| 129 | Cetak (browser) / ekspor PDF / Excel. |

## Implementasi
- `ShoppingListService::build()` — query dari stok batch aktif + status batch; satu barang bisa punya beberapa alasan.
- Barang tanpa supplier → kelompok "Tanpa supplier".
- Batch kedaluwarsa yang sudah dikeluarkan (FR-130) tidak muncul lagi.
- Perubahan qty hanya di sesi tampilan (tidak mengubah stok).

## Acceptance criteria
- [ ] Barang habis/menipis/kedaluwarsa muncul dengan alasan benar; yang sehat tidak muncul.
- [ ] Pengelompokan per supplier + usulan qty = min − stok (tidak negatif).
- [ ] Cetak & ekspor PDF/Excel sama dengan layar.
