# Modul 11 — Catatan Perubahan / Audit Log (Sprint 1–2, Prio 1; FR-114/115 Prio 2)

**Peran akses:** lihat & filter = OWNER & APOTEKER. Tulis = otomatis oleh sistem. **Read-only, append-only.**

## Kebutuhan
| FR | Ringkas |
|---|---|
| 111 | Catat ubah harga jual: nilai lama, baru, pelaku, waktu. |
| 112 | Catat ubah harga beli (idem). |
| 113 | Catat penyesuaian stok (opname/koreksi): jumlah, alasan, pelaku, waktu. |
| 114 (P2) | Catat pembatalan/retur transaksi: transaksi, alasan, pelaku, waktu. |
| 115 (P2) | Catat koreksi penerimaan. |
| 116 | Halaman riwayat perubahan (tabel read-only). |
| 117 | Filter tanggal, jenis, pengguna. |

## Implementasi
- `ChangeLogService::record(type, subject, old, new, reason = null)` → dipanggil modul lain (jangan hardcode di controller).
- Model `ChangeLog`: override `update/delete` untuk throw exception (BR-37); tanpa route edit/hapus.
- Jenis: `harga_jual`, `harga_beli`, `penyesuaian_stok`, `batal_transaksi`, `retur_transaksi`, `koreksi_penerimaan`.
- Pelaku = `auth()->id()`; waktu WIB.

## Acceptance criteria
- [ ] Ubah harga → 1 baris dengan lama/baru/pelaku/waktu.
- [ ] Upaya update/delete `ChangeLog` melempar exception (test).
- [ ] Filter tanggal/jenis/pengguna bekerja; Kasir/Staf tidak bisa membuka halaman.
