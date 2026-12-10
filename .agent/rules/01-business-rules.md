# Aturan Bisnis Inti (ringkas dari BR-01 s.d. BR-41)

## Harga (modul perhitungan harga & penerimaan)
- total = harga_satuan × jumlah
- setelah_diskon1 = total − total × diskon1%
- setelah_diskon2 = setelah_diskon1 − setelah_diskon1 × diskon2%  (bertingkat) **[TBC BR-01]**
- ppn = setelah_diskon × tarif_ppn (default 11%, configurable)
- harga_setelah_ppn = setelah_diskon + ppn
- **harga_beli_per_satuan_jual = harga_setelah_ppn ÷ (jumlah_kemasan × isi_per_kemasan)**
- harga_jual = harga_beli_per_satuan × (1 + margin%)  → faktor markup tambahan **[TBC BR-04]**: sediakan di config, default 1.0
- laba_per_satuan = harga_jual − harga_beli_per_satuan
- Contoh uji wajib lolos: 36.000, diskon I 5%, PPN 11%, isi 3 → **12.654**
- Pembulatan **[TBC]**: config, default tanpa pembulatan.
- Barang **konsinyasi**: harga beli & jual diinput manual, tanpa diskon/PPN/margin, tanpa peringatan rentang (BR-38).

## Margin per kategori (seed master kategori)
fast moving 15–30% · low moving 10–50% · barang >Rp80 ribu 10–25% · pertimbangan khusus 10–30% · konsinyasi 20–40% · alat kesehatan 20–45%.
Margin di luar rentang → **peringatan**, tetap boleh simpan.

## Stok
- Stok total barang = jumlah stok seluruh batch.
- Stok tidak boleh negatif; penjualan melebihi stok ditolak.
- **FEFO**: penjualan ambil batch kedaluwarsa terdekat dulu; lanjut batch berikutnya jika kurang.
- Batch kedaluwarsa: ditandai, **tidak ikut terjual**, masuk Daftar Belanja. Kedaluwarsa input bulan-tahun, berlaku **sampai akhir bulan** tsb.
- Stok menipis: `stok <= stok_minimum`. Habis: stok = 0.
- Stok sistem = stok awal + masuk − keluar ± penyesuaian.

## Opname
- Dilakukan tiap 3 bulan (triwulan). selisih = fisik − sistem; nilai selisih = selisih × harga beli.
- Wajib alasan per selisih sebelum konfirmasi. Setelah konfirmasi **final/tidak bisa diubah**; koreksi lewat opname baru.

## Transaksi
- Pembatalan & retur: **hanya Apoteker**, wajib alasan, masuk catatan perubahan.
- Shift pagi/malam ditentukan dari jam transaksi **[TBC batas jam]**.

## Validasi barang
- `isi_per_kemasan > 0`; barang ganda (nama + kekuatan sama) dicegah; barang bertransaksi hanya bisa dinonaktifkan.
- Satuan jual/beli dipilih dari master satuan baku.
- Foto: JPG/PNG, maks 2 MB **[TBC]**, 1 foto utama, simpan file di storage lokal, DB hanya simpan path.
