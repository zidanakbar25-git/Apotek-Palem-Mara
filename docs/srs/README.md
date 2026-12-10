# Indeks Spesifikasi (turunan SRS Apotek Palem Mara v1.2)

Tiap file = satu modul. Beri agent **satu modul per sesi** (lihat workflow `/kerjakan-modul`).

| File | Modul | Sprint | FR |
|---|---|---|---|
| 01-akun-hak-akses.md | Akun & hak akses | 1 | 001–008 |
| 02-data-barang.md | Data barang, master, card, foto | 1 / 3 | 009–020, 123–125 |
| 03-penerimaan-barang.md | Penerimaan barang | 2 | 021–038 |
| 04-stok.md | Stok, batch, kartu stok, kedaluwarsa | 2 | 039–046, 130 |
| 05-stock-opname.md | Stock opname | 2 | 047–061 |
| 06-perhitungan-harga.md | Hitung harga & margin | 1 / 3 | 062–069, 126 |
| 07-kasir-pos.md | Kasir/POS | 3 | 071–087 |
| 08-laporan-dashboard.md | Laporan & dashboard | 3 | 088–100 |
| 09-impor-excel.md | Impor Excel | 3 | 101–108 |
| 10-cek-ketersediaan.md | Cek ketersediaan | 3 | 109–110 |
| 11-catatan-perubahan.md | Audit log | 1–2 | 111–117 |
| 12-daftar-belanja.md | Daftar belanja | 3 | 127–129 |
| 13-prio2-lanjutan.md | Konsinyasi, pengeluaran, dll | – | 118–122 |
| 00-nfr.md | Non-fungsional | – | NFR-01–14 |
| 99-open-questions.md | TBC + asumsi | – | – |

## Urutan dependensi
`01 Akun` → `02 Data barang` (+ `06 Harga`) → `11 Log` + `04 Stok` → `03 Penerimaan` → `05 Opname` → `07 Kasir` → `10 Cek` , `12 Daftar belanja` → `09 Impor` → `08 Laporan`.

## Modul saya
[ISI: tandai modul yang jadi bagianmu, mis. 02, 04, 06]
