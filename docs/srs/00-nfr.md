# Kebutuhan Non-Fungsional (NFR-01 s.d. NFR-14)

| ID | Inti | Target |
|---|---|---|
| NFR-01 | Kinerja | Halaman <3 dtk; cari di kasir <1 dtk; simpan transaksi <2 dtk; laporan bulanan <10 dtk |
| NFR-02 | Kapasitas | ≥5 pengguna bersamaan, 5.000 item barang (index kolom nama/kode) |
| NFR-03 | Keamanan | Password hash; role dicek server; lindung SQLi/XSS/CSRF; sesi 30 menit idle; kunci akun 15 mnt setelah 5x gagal login (usulan) |
| NFR-04 | Privasi | Tanpa identitas pembeli; data uji fiktif |
| NFR-05 | Integritas | Stok & kartu stok atomik; soft delete; catatan perubahan tak bisa diubah |
| NFR-06 | Akurasi | Hasil hitung harga/stok = rumus Excel apotek |
| NFR-07 | Usability | UI Indonesia; Rupiah & tanggal Indonesia; pesan error menyebut sebab + solusi; transaksi kasir ≤2 menit |
| NFR-08 | Kompatibilitas | Chrome/Edge/Firefox terbaru; responsif komputer & tablet; struk cetak via browser |
| NFR-09 | Keandalan | Backup harian DB + folder foto ke disk lokal, retensi ≥7 hari (artisan command + scheduler) |
| NFR-10 | Maintainability | Modular, Git+PR, migrasi berversi |
| NFR-11 | Deployment | Server lokal, software gratis/open source |
| NFR-12 | Lokalisasi | WIB, Rupiah tanpa desimal |
| NFR-13 | Offline | Tanpa CDN/font/skrip luar |
| NFR-14 | Foto obat | JPG/PNG, maks 2 MB (TBC), file di folder lokal, ikut backup |
