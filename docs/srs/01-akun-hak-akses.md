# Modul 01 — Akun & Hak Akses (Sprint 1, Prio 1)

**Peran akses:** kelola akun = APOTEKER. Login/logout = semua.

## Kebutuhan
| FR | Ringkas |
|---|---|
| 001 | Login username+password (hash). Gagal → pesan umum, tidak menyebut mana yang salah. Akun nonaktif tidak bisa login. |
| 002 | Logout (menu Keluar). |
| 003 | Sesi berakhir otomatis setelah 30 menit idle → redirect login. |
| 004 | Menu sesuai peran + proteksi route di server. |
| 005 | Tambah akun: nama, username (unik), password awal, peran; status aktif. |
| 006 | Ubah nama/peran akun. |
| 007 | Nonaktifkan akun (tidak dihapus; riwayat transaksi tetap terhubung). |
| 008 | Reset password oleh Apoteker. (Prio 2: ganti password sendiri via profil, wajib password lama.) |

## Tambahan NFR-03
Kunci sementara 15 menit setelah 5x gagal login berturut-turut (usulan; pakai `RateLimiter`).

## Halaman/route
`/login`, `POST /logout`, `/akun` (resource, apoteker), `/akun/{id}/reset-password`, `/akun/{id}/toggle-status`, `/profil/password`.

## Menu per peran
OWNER: Laporan · APOTEKER: semua · STAF: Data Obat, Master, Stock Opname, (Penerimaan TBC) · KASIR: Kasir, Riwayat Transaksi Saya, Cek Ketersediaan.

## Acceptance criteria
- [ ] Login benar → dashboard sesuai peran; salah → pesan umum.
- [ ] Akun nonaktif ditolak login.
- [ ] Idle 30 menit → logout otomatis.
- [ ] Kasir akses URL `/akun` langsung → 403.
- [ ] Username duplikat ditolak; password tersimpan hash.
- [ ] Seeder: 4 user demo (satu per peran).
