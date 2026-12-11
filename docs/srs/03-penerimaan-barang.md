# Modul 03 — Penerimaan Barang (Sprint 2, Prio 1; FR-032–038 Prio 2)

**Peran akses:** APOTEKER; STAF **[TBC]** → buat via Policy yang mudah diubah (default: STAF boleh). Koreksi = hanya APOTEKER.

## Kebutuhan Prio 1
| FR | Ringkas |
|---|---|
| 021 | Header penerimaan: tanggal, supplier, no. faktur. |
| 022 | Item: barang, jumlah, harga satuan, diskon I, diskon II, PPN, no. batch, kedaluwarsa (bulan-tahun). |
| 023 | Hitung harga beli per satuan jual (lihat rules 01). |
| 024 | Tampilkan rincian hitung di form sebelum Simpan. |
| 025 | Validasi saat simpan; gagal → tidak tersimpan + pesan menunjuk isian. |
| 026 | Tambah stok per batch (buat batch baru bila belum ada). |
| 027 | Tulis kartu stok jenis `penerimaan` (tanggal, no. faktur sbg referensi, masuk, saldo, petugas). |
| 028 | Update harga beli terakhir barang. |
| 029 | Simpan riwayat harga beli (harga, tanggal, no. penerimaan). |
| 030 | Cari penerimaan by rentang tanggal / supplier. |
| 031 | Detail penerimaan: header, item, batch, rincian harga. |

## Validasi (BR-22)
jumlah > 0 · kedaluwarsa valid & belum lewat · no. batch terisi [TBC: semua barang?] · kedaluwarsa dianggap berlaku sampai akhir bulan.

## Implementasi
Seluruh simpan dalam **satu `DB::transaction`**: penerimaan + item + batch + kartu stok + harga beli terakhir + riwayat harga. Pakai `StockService::increase()` dan `PriceCalculator`.

## Prio 2 (hanya jika sprint inti selesai)
032 koreksi penerimaan (alasan wajib, selisih stok + kartu stok, catatan perubahan) · 033 faktur kredit: tenor → jatuh tempo · 034 status faktur otomatis (belum lunas/lunas/lewat tempo) · 035 pelunasan · 036–038 retur ke supplier (kurangi stok batch, kartu stok, kurangi sisa tagihan; total pembelian tetap).

## Halaman/route
`/penerimaan` (list+filter), `/penerimaan/create`, `/penerimaan/{id}`.

## Acceptance criteria
- [ ] Contoh 36.000 / 5% / 11% / isi 3 → harga beli per satuan **12.654**.
- [ ] Simpan sukses → batch, kartu stok, harga beli terakhir, riwayat harga semua terbentuk; salah satu gagal → semua rollback.
- [ ] Kedaluwarsa lewat / jumlah ≤0 ditolak.
- [ ] Batch sama (barang+no. batch) menambah stok batch yang ada.
