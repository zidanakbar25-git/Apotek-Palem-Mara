# Konteks Proyek: Sistem Informasi Manajemen Apotek Palem Mara

Aplikasi web **offline** (localhost/jaringan lokal apotek) untuk inventaris + POS apotek. Dikerjakan tim 4 orang (Team Mie Ayam Mantap, UNJANI). Saya hanya mengerjakan **modul tertentu**; modul lain dikerjakan anggota tim lain.

Sumber kebenaran: `docs/srs/*.md` (turunan SRS v1.2). Jika ada konflik, SRS menang. Jika SRS bertanda **[TBC]**, pakai asumsi di `docs/srs/99-open-questions.md` dan tandai kode dengan komentar `// TBC: <topik>`.

## Stack (EDIT sesuai proyek)
- Laravel: [ISI versi]  | PHP: [ISI]
- Frontend: [ISI: Blade+Tailwind / Livewire / Inertia]
- DB: [ISI: MySQL/MariaDB/SQLite]
- PDF: `barryvdh/laravel-dompdf` | Excel: `maatwebsite/excel` (keduanya jalan offline)
- Test: [ISI: Pest/PHPUnit]

## Empat peran
| Peran | Akses |
|---|---|
| OWNER | Hanya melihat/ekspor semua laporan. Tidak mengubah data. |
| APOTEKER | Semua fitur. |
| STAF | CRUD obat & master (kategori, margin, supplier, satuan), stock opname. Penerimaan barang [TBC]. Tidak lihat laba & nilai persediaan. |
| KASIR | Penjualan, riwayat transaksi sendiri, cek ketersediaan. Tidak lihat harga beli, supplier, laba, nilai persediaan. |

## Aturan keras (jangan dilanggar)
1. **Offline total**: tanpa CDN, Google Fonts, atau skrip eksternal. Semua aset lokal (npm → `public/build`).
2. **Hak akses di server** (middleware/policy), bukan hanya menyembunyikan menu.
3. **Soft delete** untuk barang & akun. Tidak ada hapus permanen.
4. **Mutasi stok + kartu stok dalam satu `DB::transaction`**. Stok tidak boleh negatif.
5. **Catatan perubahan append-only** (tidak ada update/delete).
6. **Tidak menyimpan identitas pembeli** (UU PDP). Data seeder/uji harus fiktif.
7. Bahasa UI: Indonesia. Rupiah tanpa desimal (`Rp 12.654`), tanggal format Indonesia, zona WIB (`Asia/Jakarta`).
8. Pembayaran **tunai saja**.

## Batas kerja (tim 4 orang)
- Kerjakan hanya modul yang saya sebut. Jangan refactor/rename file milik modul lain.
- Skema DB: **ikuti migrasi & ERD yang sudah ada** di `database/migrations`. Jangan ubah tabel yang sudah ada tanpa konfirmasi; jika perlu kolom baru, buat migrasi baru dan beri tahu saya.
- Route per modul di `routes/modules/<modul>.php` (di-include satu baris dari `routes/web.php`) agar minim konflik merge.
- Layout/komponen bersama: pakai yang sudah ada; jika belum ada, buat minimal dan beri tahu saya.
- Git: Conventional Commits (`feat(kasir): ...`), branch per fitur, jangan push ke `main`.
