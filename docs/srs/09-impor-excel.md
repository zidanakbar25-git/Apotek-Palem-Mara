# Modul 09 — Impor Data dari Excel (Sprint 3, Prio 1; FR-106–108 Prio 2)

**Peran akses:** APOTEKER & STAF.

## Kebutuhan
| FR | Ringkas |
|---|---|
| 101 | Unduh template Excel (.xlsx) impor barang + stok awal. |
| 102 | Validasi tiap baris setelah upload. |
| 103 | Pratinjau: baris valid vs bermasalah + alasan, **sebelum** simpan. |
| 104 | Simpan baris valid sebagai data barang. |
| 105 | Stok awal → kartu stok jenis `stok_awal` (+ batch). |
| 106 (P2) | Impor ulang tanpa duplikat [TBC: update atau lewati → default: lewati]. |
| 107 (P2) | Ringkasan berhasil/gagal. |
| 108 (P2) | Simpan riwayat impor. |

## Validasi (BR-33)
kolom wajib terisi · tipe data sesuai · tanpa duplikat · isi kemasan > 0 · kategori dikenal · tanggal kedaluwarsa valid, **termasuk nama bulan Indonesia** (`Agu, Mei, Des, Okt`, …) format `Sep-2028`.

## Implementasi
- `maatwebsite/excel`; parser tanggal khusus bulan Indonesia (mapping Jan, Feb, Mar, Apr, Mei, Jun, Jul, Agu, Sep, Okt, Nov, Des).
- Dua tahap: upload → simpan hasil validasi sementara (session/tabel temp) → konfirmasi simpan (transaksi).
- Reuse `StockService::increase()` untuk stok awal; jangan menulis stok langsung.
- Batas ukuran file wajar; tolak selain .xlsx.

## Acceptance criteria
- [ ] Template terunduh dengan kolom benar.
- [ ] File berisi baris salah → pratinjau menandai alasan; hanya baris valid yang tersimpan.
- [ ] "Agu-2027" dan "Des-2026" terbaca benar.
- [ ] Stok awal muncul di kartu stok.
