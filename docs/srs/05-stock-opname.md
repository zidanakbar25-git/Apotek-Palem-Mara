# Modul 05 — Stock Opname Triwulan (Sprint 2, Prio 1; FR-060/061 Prio 2)

**Peran akses:** APOTEKER & STAF isi; **konfirmasi = APOTEKER** [TBC: siapa yang konfirmasi]. OWNER lihat laporan.

## Kebutuhan
| FR | Ringkas |
|---|---|
| 047 | Buat sesi opname untuk satu triwulan, status `draf`. |
| 048 | Simpan snapshot stok sistem tiap barang saat sesi dibuat. |
| 049 | Isi stok fisik per barang. |
| 050 | Simpan draf (tidak mengubah stok sistem). |
| 051 | Lanjutkan dari draf. |
| 052 | selisih = fisik − sistem. |
| 053 | nilai selisih = selisih × harga beli. |
| 054 | Daftar selisih kurang & lebih + jumlah jenis barang, jumlah unit, total nilai per kelompok. [TBC: "jumlah item" = jenis atau unit] |
| 055 | Alasan wajib tiap selisih. |
| 056 | Konfirmasi → status `final`, tidak bisa diubah. |
| 057 | Saat konfirmasi stok sistem = stok fisik. |
| 058 | Kartu stok jenis `opname` + jumlah + alasan. |
| 059 | Sesi berikutnya menampilkan hasil triwulan lalu sbg stok awal/pembanding. |
| 060/061 (P2) | Cetak / ekspor Excel lembar hitung (kolom fisik kosong). |

## Catatan implementasi
- Penyesuaian stok per batch: tentukan strategi (mis. selisih dialokasikan ke batch FEFO terdekat) → **tanyakan saya sebelum implementasi**; catat sbg `// TBC`.
- Konfirmasi dalam satu transaksi: update stok via `StockService::adjust()`, kartu stok, catatan perubahan (FR-113).
- Sesi `final` read-only di level policy & model.

## Halaman/route
`/opname` (list), `/opname/create`, `/opname/{id}` (isi), `POST /opname/{id}/draf`, `POST /opname/{id}/konfirmasi`.

## Acceptance criteria
- [ ] Simpan draf tidak mengubah stok; buka ulang melanjutkan isian.
- [ ] Konfirmasi ditolak jika ada selisih tanpa alasan.
- [ ] Setelah konfirmasi: stok = fisik, kartu stok & catatan perubahan terbentuk, sesi tidak bisa diedit.
- [ ] Ringkasan kurang/lebih benar (jenis, unit, nilai).
