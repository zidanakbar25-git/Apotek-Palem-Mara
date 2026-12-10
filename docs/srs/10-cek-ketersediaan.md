# Modul 10 — Cek Ketersediaan Internal (Sprint 3, Prio 1)

**Peran akses:** KASIR & APOTEKER, di dalam aplikasi setelah login. **Tidak ada halaman publik.**

## Kebutuhan
| FR | Ringkas |
|---|---|
| 109 | Cari obat by nama → tampilkan obat **aktif** yang cocok. |
| 110 | Tampilkan status **Tersedia / Terbatas / Habis**. Tanpa harga beli & supplier. |

## Aturan status (BR-35, batas [TBC])
- Habis: stok total = 0 (hanya hitung batch tidak kedaluwarsa)
- Terbatas: 0 < stok ≤ stok_minimum
- Tersedia: stok > stok_minimum

## Implementasi
Response/view hanya memuat: nama, bentuk sediaan, status (opsional harga jual). Jangan pernah mengirim `harga_beli`, `supplier`.

## Acceptance criteria
- [ ] Barang nonaktif tidak muncul.
- [ ] Status sesuai tiga kondisi di atas.
- [ ] Tidak ada route tanpa auth; Owner/Staf tidak perlu akses menu ini.
