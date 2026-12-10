---
description: Mengerjakan satu modul SRS secara terstruktur (rencana → implementasi → test → laporan)
---

Input: nama/nomor modul (mis. `04-stok`).

1. Baca `.agent/rules/*`, `docs/srs/README.md`, `docs/srs/99-open-questions.md`, dan `docs/srs/<modul>.md`.
2. Periksa kode yang sudah ada: `database/migrations`, `app/Models`, `app/Services`, `routes/`. **Jangan duplikasi** model/tabel yang sudah ada; ikuti skema yang ada.
3. Buat **implementation plan** singkat: daftar FR yang dicakup, file yang dibuat/diubah, dependensi ke modul lain, asumsi [TBC]. **Berhenti dan tunggu persetujuan saya.**
4. Setelah disetujui, implementasi berurutan: migrasi (hanya jika kurang) → model/relasi → service → FormRequest → controller → policy/middleware → view → route di `routes/modules/<modul>.php` → seeder fiktif.
5. Tulis Feature test untuk setiap item *Acceptance criteria* (termasuk uji akses ditolak per peran). Jalankan test sampai hijau.
6. Cek aturan keras: offline (tanpa CDN), role di server, transaksi atomik, soft delete, tanpa data pembeli.
7. Laporan akhir: tabel FR → ✅ selesai / ⚠️ sebagian / ❌ belum; daftar file diubah; asumsi TBC yang dipakai; hal yang perlu diputuskan.
8. Sarankan pesan commit Conventional Commits. **Jangan commit/push otomatis.**

Batas: hanya sentuh file modul ini. Perubahan di file bersama (layout, `routes/web.php`, `AppServiceProvider`) minimal dan sebutkan di laporan.
