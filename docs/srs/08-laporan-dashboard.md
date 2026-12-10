# Modul 08 — Laporan, Dashboard & Ekspor (Sprint 3, Prio 1; FR-097–100 Prio 2)

**Peran akses:** OWNER & APOTEKER semua laporan; STAF tanpa laba/nilai persediaan; KASIR tidak ada.

## Kebutuhan
| FR | Ringkas |
|---|---|
| 088 | Dashboard: jumlah transaksi + total penjualan hari ini. |
| 089 | Dashboard: barang stok menipis. |
| 090 | Dashboard: barang terlaris per periode (pilih periode). |
| 091 | Laporan penjualan harian **per shift** (pagi, malam, jumlah), dikelompokkan per minggu, total & rata-rata per bulan. |
| 092 | Laporan penjualan per periode + rincian per barang. |
| 093 | Laporan stok bulanan: stok awal, masuk, keluar, sisa, hasil opname, selisih (opname terisi pada bulan opname). |
| 094 | Laporan hasil opname per sesi: sistem, fisik, selisih, nilai, alasan. |
| 095 | Ekspor PDF (isi = layar). |
| 096 | Ekspor Excel (isi = layar). |
| 097–100 (P2) | Laba kotor · nilai persediaan · rekap fakturisasi per distributor · rekap prekursor (internal). **Hanya OWNER & APOTEKER** untuk laba/persediaan. |

## Implementasi
- Satu `ReportService` + kelas laporan per jenis; view yang sama dipakai untuk layar & PDF (dompdf); Excel via `maatwebsite/excel`.
- Hitung dari tabel transaksi/kartu stok; transaksi `dibatalkan` tidak dihitung.
- Laporan bulanan <10 detik → agregasi di SQL, index tanggal.
- Tata letak mengikuti Excel apotek (minta contoh berkas jika belum ada).
- Dashboard dibatasi per peran (Owner/Apoteker).

## Acceptance criteria
- [ ] Angka laporan = hitungan manual pada data seeder uji.
- [ ] PDF/Excel isi sama dengan layar.
- [ ] Staf/Kasir akses laporan laba → 403.
- [ ] Transaksi batal tidak masuk total penjualan.
