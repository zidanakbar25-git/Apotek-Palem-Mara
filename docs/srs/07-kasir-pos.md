# Modul 07 — Kasir / POS (Sprint 3, Prio 1; FR-087 Prio 2)

**Peran akses:** KASIR (jual, riwayat sendiri); APOTEKER (semua riwayat, batal, retur). Staf tidak boleh batal.

## Kebutuhan
| FR | Ringkas |
|---|---|
| 071 | Cari barang aktif by nama/kode. |
| 072 | Hasil cari tampilkan harga jual + stok. |
| 073 | Tambah ke keranjang (qty awal 1); tolak jika > stok. |
| 074 | Ubah qty; tolak jika > stok. |
| 075 | Hapus baris. |
| 076 | Subtotal & total otomatis. |
| 077 | Input uang diterima → kembalian; tolak jika kurang. Tunai saja. |
| 078 | Simpan transaksi: no. otomatis, waktu, kasir. |
| 079 | Shift pagi/malam dari jam transaksi [TBC batas jam; config sementara]. |
| 080 | Kurangi stok batch (FEFO) + kartu stok `penjualan`. |
| 081 | Cetak struk via browser: nama apotek, no., waktu, kasir, item, total, bayar, kembalian. **Tanpa identitas pembeli.** |
| 082 | Batalkan transaksi (Apoteker, alasan wajib) → status `dibatalkan` + catatan perubahan. |
| 083 | Pembatalan mengembalikan stok ke batch asal + kartu stok. |
| 084 | Retur penjualan sebagian/seluruh item, alasan wajib (Apoteker). |
| 085 | Penyesuaian stok retur [TBC: kembali ke stok jual atau tidak → default: kembali ke batch asal]. |
| 086 | Cari riwayat by tanggal/no./kasir. Kasir hanya milik sendiri. |
| 087 (P2) | Peringatan di keranjang untuk golongan tertentu [TBC]. |

## Implementasi
- Simpan transaksi = satu `DB::transaction`: header, item (simpan `batch_id` per item/pecahan batch), kartu stok, update stok via `StockService::decrease()`.
- Nomor transaksi unik berformat mis. `TRX-YYYYMMDD-0001` (reset harian), aman dari race condition.
- Struk: view Blade khusus + CSS `@media print`; lebar kertas **[TBC]** → variabel CSS (default 58mm/80mm configurable).
- Pencarian <1 detik: index `nama`, `kode`; debounce di input.
- Kasir tidak melihat harga beli/laba/supplier (jangan kirim kolomnya di response).

## Halaman/route
`/kasir`, `POST /kasir/bayar`, `/kasir/struk/{id}`, `/transaksi` (riwayat), `POST /transaksi/{id}/batal`, `POST /transaksi/{id}/retur`.

## Acceptance criteria
- [ ] Alur cari → keranjang → bayar → struk berjalan; stok & kartu stok berkurang sesuai FEFO.
- [ ] Qty > stok ditolak; uang kurang ditolak; stok tidak pernah negatif.
- [ ] Kasir tidak bisa batal/retur (403); Apoteker bisa dengan alasan.
- [ ] Batal → stok kembali ke batch asal + catatan perubahan.
- [ ] Kasir A tidak melihat transaksi Kasir B.
- [ ] Simpan transaksi <2 detik pada data uji 5.000 barang.
