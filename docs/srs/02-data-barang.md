# Modul 02 — Data Barang, Master, Card & Foto (Sprint 1; card+foto Sprint 3, Prio 1)

**Peran akses:** APOTEKER & STAF (CRUD). KASIR hanya melihat via kasir/cek ketersediaan. OWNER tidak mengubah.

## Kebutuhan
| FR | Ringkas | Prio |
|---|---|---|
| 009 | Tambah barang: kode, nama, kandungan+kekuatan, bentuk sediaan, jenis, golongan, kategori, supplier, satuan jual, satuan beli, isi/kemasan, harga beli terakhir, harga jual, stok minimum. Status aktif. | 1 |
| 010 | Ubah barang dari detail (card). Perubahan harga → catatan perubahan. | 1 |
| 011 | Nonaktifkan barang (hilang dari kasir & cek ketersediaan; riwayat tetap). | 1 |
| 012 | Jenis: obat biasa, konsinyasi, alat kesehatan, prekursor. | 1 |
| 013 | Golongan: bebas, bebas terbatas, keras. | 1 |
| 014/015 | CRUD kategori + margin min/maks (%). | 1 |
| 016/017 | CRUD supplier: nama, kontak, jenis (kredit/COD/konsinyasi), tenor kredit. | 1 |
| 018 | Cari barang by nama. | 1 |
| 019 | Filter jenis/kategori/supplier. | 1 |
| 020 | Master satuan baku (strip, botol, sachet, box, pack, tube). | 2 |
| 123 | Daftar obat berbentuk **card**: foto, nama, bentuk sediaan, stok, status stok, harga jual. | 1 |
| 124 | Klik card → halaman **detail**: seluruh data, stok per batch, riwayat harga, tombol **Edit / Update Harga / Ganti Foto**. | 1 |
| 125 | Tambah/ganti/hapus foto (JPG/PNG, maks 2 MB TBC). Tanpa foto → gambar pengganti. | 1 |

## Aturan
- Barang ganda (nama+kekuatan sama) dicegah. Barang bertransaksi tidak bisa dihapus, hanya nonaktif.
- Satuan dipilih dari master (BR-16). `isi_per_kemasan > 0`.
- Foto: simpan di `storage/app/public/obat`, DB hanya path, rasio card seragam (`object-cover aspect-square`), ikut backup. Upload lama dihapus saat diganti.
- Harga beli **tidak tampil** untuk KASIR.
- Status stok di card: Tersedia / Menipis (stok ≤ min) / Habis.
- Seed kategori: lihat `.agent/rules/01-business-rules.md`.

## Halaman/route
`/obat` (card grid + search + filter), `/obat/create`, `/obat/{id}` (detail), `/obat/{id}/edit`, `POST /obat/{id}/foto`, `DELETE /obat/{id}/foto`, `/master/kategori`, `/master/supplier`, `/master/satuan`.

## Acceptance criteria
- [ ] CRUD obat & master berjalan; duplikat nama+kekuatan ditolak.
- [ ] Card menampilkan 6 info wajib; pencarian & filter bekerja.
- [ ] Detail menampilkan stok per batch & riwayat harga (data dari modul 03/04; tampilkan kosong jika belum ada).
- [ ] Upload >2 MB / format lain ditolak dengan pesan jelas.
- [ ] Nonaktif → tidak muncul di kasir.
- [ ] Ubah harga → baris di catatan perubahan (modul 11).
