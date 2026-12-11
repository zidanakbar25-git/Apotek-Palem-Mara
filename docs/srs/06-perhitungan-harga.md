# Modul 06 — Perhitungan Harga di Detail Obat (Sprint 1 → dipindah ke detail Sprint 3, Prio 1)

**Peran akses:** APOTEKER & STAF. Tidak ada menu kalkulator terpisah (FR-070 dihapus); dibuka dari halaman detail obat (bagian **Update Harga**).

## Kebutuhan
| FR | Ringkas |
|---|---|
| 062 | Input 6 kolom: harga satuan, jumlah, diskon I, diskon II, PPN, isi kemasan. Validasi angka; isi kemasan > 0. |
| 063 | Hitung harga beli per satuan jual. |
| 064 | Rincian berurutan: total → nilai diskon → setelah diskon → setelah PPN → per satuan jual. |
| 065 | Pilih kategori → tampilkan harga jual untuk beberapa % margin dalam rentang kategori. |
| 066 | Laba per satuan tiap pilihan. |
| 067 | Peringatan bila margin di luar rentang kategori (tetap boleh lanjut). |
| 068 | Simpan harga jual terpilih ke barang + catatan perubahan. |
| 126 | **Konsinyasi**: input harga beli & jual manual, tanpa diskon/PPN/margin/peringatan. |
| 069 (P2) | Tombol Kalkulator di item form penerimaan (prefill). |

## Implementasi
- Buat `PriceCalculator` (pure PHP, tanpa DB) → dipakai ulang modul 03. Config: `tarif_ppn=0.11`, `markup_factor=1.0`, `rounding=none` (semua **[TBC]**).
- Hitung di server; preview di UI boleh pakai Alpine/JS lokal, tapi nilai final tetap dihitung server.
- Pilihan margin: kelipatan 5% dalam [min, maks] kategori.

## Acceptance criteria (unit test wajib)
- [ ] 36.000, diskon I 5%, diskon II 0%, PPN 11%, isi 3 → 12.654.
- [ ] Harga jual margin 10% dari 12.654 = 13.919,4 × markup_factor (default 1.0).
- [ ] Margin 60% pada kategori 15–30% → peringatan muncul, simpan tetap bisa.
- [ ] Barang konsinyasi: form manual, tanpa peringatan.
- [ ] Simpan harga → `harga_jual` berubah + catatan perubahan (nilai lama/baru, pelaku, waktu).
