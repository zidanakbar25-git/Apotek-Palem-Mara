# Konfirmasi Terbuka [TBC] + Asumsi Sementara untuk Agent

Pakai asumsi ini sampai apotek mengonfirmasi. Letakkan tiap asumsi di **config/enum/Policy** agar mudah diganti, dan beri komentar `// TBC: <no>`.

| # | Topik | Asumsi sementara |
|---|---|---|
| 1 | Batch & FEFO | Stok per batch sejak awal; FEFO otomatis. |
| 2 | Retur penjualan | Item retur kembali ke batch asal. |
| 3 | Diskon II & markup | Diskon II bertingkat; `markup_factor` config default 1.0 (rumus murni BR-04). |
| 4 | HPP / nilai persediaan | Harga beli terakhir; konsinyasi dikecualikan. |
| 5 | Status Terbatas | stok ≤ stok_minimum. Peringatan hampir kedaluwarsa: belum diimplementasi. |
| 6 | Pembulatan & jam shift | Tanpa pembulatan; shift pagi < 14:00, malam ≥ 14:00 (config). |
| 7 | Retur supplier | Kurangi stok & sisa tagihan, bukan total pembelian. |
| 8 | Kedaluwarsa | Berlaku sampai akhir bulan tertera. |
| 9 | Prekursor | Ditandai lewat `jenis`; contoh Actifed dicek saat impor. |
| 10 | Sisa akhir konsinyasi | Ditunda (Prio 2). |
| 11 | Ringkasan opname | Tampilkan jenis barang **dan** unit. |
| 12 | Hak akses Staf | Staf boleh lihat harga beli & catat penerimaan (Policy mudah diubah). Konfirmasi opname = Apoteker. |
| 13 | NFR-03/07 | 5x gagal → kunci 15 mnt; transaksi kasir ≤ 2 mnt. |
| 14 | Offline | Satu komputer, akses lokal; backup ke folder yang bisa dikonfigurasi. |
| 15 | Opname parsial | Tidak ada; hanya triwulan. |
| 16 | Daftar belanja | Usulan = stok minimum − stok saat ini; kedaluwarsa dikeluarkan via FR-130. |
| 17 | Konsinyasi | Harga beli & jual manual. |
| 18 | Foto | Maks 2 MB, 1 foto per obat. |
