<?php

namespace App\Services\StockOpname;

use App\Models\Barang;
use App\Models\DetailStockOpname;
use App\Models\StockOpname;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class StockOpnameSummaryService
{
    /**
     * Susun ringkasan lengkap satu sesi stock opname:
     * - baris detail per batch beserta selisih unit & nilai rupiah (#81)
     * - pembanding dinamis dari sesi Final triwulan sebelumnya (#85)
     * - agregasi per barang (#81)
     * - daftar & total selisih kurang / lebih (#82)
     *
     * @return array{
     *     previous_session: ?StockOpname,
     *     rows: Collection<int, array<string, mixed>>,
     *     barang_summaries: Collection<int, array<string, mixed>>,
     *     kurang: array{batch_count: int, barang_count: int, total_unit: int, total_nilai: float, items: Collection<int, array<string, mixed>>},
     *     lebih: array{batch_count: int, barang_count: int, total_unit: int, total_nilai: float, items: Collection<int, array<string, mixed>>},
     *     sesuai_count: int,
     *     discrepancy_batch_count: int,
     *     discrepancy_barang_count: int,
     *     net_unit: int,
     *     net_nilai: float,
     *     missing_reason_count: int,
     *     active_barang_without_batch: Collection<int, Barang>
     * }
     */
    public function build(StockOpname $stockOpname): array
    {
        $details = DetailStockOpname::query()
            ->select('detail_stock_opname.*')
            ->join('batch_barang', 'batch_barang.id_batch_barang', '=', 'detail_stock_opname.id_batch_barang')
            ->join('barang', 'barang.id_barang', '=', 'batch_barang.id_barang')
            ->where('detail_stock_opname.id_stock_opname', $stockOpname->id_stock_opname)
            ->with(['batchBarang.barang.satuanJual'])
            ->orderBy('barang.kode_barang')
            ->orderBy('batch_barang.tanggal_kadaluarsa')
            ->orderBy('batch_barang.nomor_batch')
            ->get();

        $previousSession = $this->findPreviousFinalSession($stockOpname);
        $previousStocksByBatch = $this->mapPreviousStocks($previousSession);

        $today = Carbon::today();
        $nearEdLimit = $today->copy()->addDays(90);

        $rows = $details->map(function (DetailStockOpname $detail) use ($previousStocksByBatch, $today, $nearEdLimit): array {
            $batch = $detail->batchBarang;
            $barang = $batch?->barang;

            $stokSistem = (int) $detail->stok_sistem;
            $stokFisik = (int) $detail->stok_fisik;
            $selisih = $stokFisik - $stokSistem;
            $hargaBeli = (float) $detail->harga_beli_snapshot;
            $nilaiSelisih = round($selisih * $hargaBeli, 2);
            $alasan = trim((string) ($detail->alasan ?? ''));

            $prevStokFisik = $previousStocksByBatch->has($detail->id_batch_barang)
                ? (int) $previousStocksByBatch->get($detail->id_batch_barang)
                : null;

            $deltaDariLalu = $prevStokFisik !== null ? $stokFisik - $prevStokFisik : null;

            $edDate = $batch?->tanggal_kadaluarsa;
            $isExpired = $edDate !== null && $edDate->lt($today);
            $isNearEd = $edDate !== null && ! $isExpired && $edDate->lte($nearEdLimit);

            $statusSelisih = $selisih < 0 ? 'kurang' : ($selisih > 0 ? 'lebih' : 'sesuai');

            return [
                'id_detail_opname' => $detail->id_detail_opname,
                'id_batch_barang' => $detail->id_batch_barang,
                'id_barang' => $barang?->id_barang,
                'kode_barang' => $barang?->kode_barang ?? '-',
                'nama_barang' => $barang?->nama_barang ?? 'Barang tidak ditemukan',
                'jenis_barang' => $barang?->jenis_barang ?? '-',
                'satuan_jual' => $barang?->satuanJual?->nama_satuan ?? 'Unit',
                'nomor_batch' => $batch?->nomor_batch ?? '-',
                'tanggal_kadaluarsa' => $edDate,
                'ed_label' => $edDate !== null ? $edDate->translatedFormat('M Y') : '-',
                'status_karantina' => (bool) ($batch?->status_karantina ?? false),
                'is_expired' => $isExpired,
                'is_near_ed' => $isNearEd,
                'stok_batch_terkini' => (int) ($batch?->stok ?? 0),
                'prev_stok_fisik' => $prevStokFisik,
                'delta_dari_lalu' => $deltaDariLalu,
                'stok_sistem' => $stokSistem,
                'stok_fisik' => $stokFisik,
                'selisih' => $selisih,
                'harga_beli_snapshot' => $hargaBeli,
                'nilai_selisih' => $nilaiSelisih,
                'status_selisih' => $statusSelisih,
                'alasan' => $alasan,
                'butuh_alasan' => $selisih !== 0 && $alasan === '',
            ];
        })->values();

        // Agregasi per barang (#81)
        $barangSummaries = $rows
            ->groupBy('id_barang')
            ->map(function (Collection $group): array {
                $first = $group->first();
                $hasPrev = $group->contains(fn (array $row): bool => $row['prev_stok_fisik'] !== null);

                return [
                    'id_barang' => $first['id_barang'],
                    'kode_barang' => $first['kode_barang'],
                    'nama_barang' => $first['nama_barang'],
                    'jenis_barang' => $first['jenis_barang'],
                    'satuan_jual' => $first['satuan_jual'],
                    'batch_count' => $group->count(),
                    'prev_stok_fisik' => $hasPrev ? (int) $group->sum(fn (array $row): int => (int) ($row['prev_stok_fisik'] ?? 0)) : null,
                    'stok_sistem' => (int) $group->sum('stok_sistem'),
                    'stok_fisik' => (int) $group->sum('stok_fisik'),
                    'selisih' => (int) $group->sum('selisih'),
                    'harga_beli_snapshot' => (float) $first['harga_beli_snapshot'],
                    'nilai_selisih' => round((float) $group->sum('nilai_selisih'), 2),
                ];
            })
            ->values();

        // Daftar & total selisih kurang / lebih (#82)
        $kurangItems = $rows->where('status_selisih', 'kurang')->values();
        $lebihItems = $rows->where('status_selisih', 'lebih')->values();

        $kurangTotalUnit = (int) $kurangItems->sum(fn (array $row): int => abs($row['selisih']));
        $kurangTotalNilai = round((float) $kurangItems->sum(fn (array $row): float => abs($row['nilai_selisih'])), 2);
        $lebihTotalUnit = (int) $lebihItems->sum('selisih');
        $lebihTotalNilai = round((float) $lebihItems->sum('nilai_selisih'), 2);

        $discrepancyRows = $rows->filter(fn (array $row): bool => $row['selisih'] !== 0);

        $activeBarangWithoutBatch = Barang::query()
            ->where('status', 'Aktif')
            ->when(
                $stockOpname->cakupan !== 'Semua Barang',
                fn ($query) => $query->where('jenis_barang', $stockOpname->cakupan)
            )
            ->doesntHave('batchBarang')
            ->orderBy('kode_barang')
            ->get(['id_barang', 'kode_barang', 'nama_barang']);

        return [
            'previous_session' => $previousSession,
            'rows' => $rows,
            'barang_summaries' => $barangSummaries,
            'kurang' => [
                'batch_count' => $kurangItems->count(),
                'barang_count' => $kurangItems->pluck('id_barang')->unique()->count(),
                'total_unit' => $kurangTotalUnit,
                'total_nilai' => $kurangTotalNilai,
                'items' => $kurangItems,
            ],
            'lebih' => [
                'batch_count' => $lebihItems->count(),
                'barang_count' => $lebihItems->pluck('id_barang')->unique()->count(),
                'total_unit' => $lebihTotalUnit,
                'total_nilai' => $lebihTotalNilai,
                'items' => $lebihItems,
            ],
            'sesuai_count' => $rows->where('status_selisih', 'sesuai')->count(),
            'discrepancy_batch_count' => $discrepancyRows->count(),
            'discrepancy_barang_count' => $discrepancyRows->pluck('id_barang')->unique()->count(),
            'net_unit' => $lebihTotalUnit - $kurangTotalUnit,
            'net_nilai' => round($lebihTotalNilai - $kurangTotalNilai, 2),
            'missing_reason_count' => $rows->where('butuh_alasan', true)->count(),
            'active_barang_without_batch' => $activeBarangWithoutBatch,
        ];
    }

    /**
     * Cari sesi opname Final terakhir sebelum sesi yang sedang dilihat.
     * Mendukung perbandingan kronologis lintas format kode periode lama (YYYY-Q#) maupun rentang tanggal (YYYYMMDD-YYYYMMDD).
     */
    protected function findPreviousFinalSession(StockOpname $current): ?StockOpname
    {
        $currentEndDate = CreateStockOpnameService::parsePeriodEndDate($current->periode);

        return StockOpname::query()
            ->where('status', 'Final')
            ->where('id_stock_opname', '!=', $current->id_stock_opname)
            ->get()
            ->filter(function (StockOpname $candidate) use ($current, $currentEndDate): bool {
                $candidateEndDate = CreateStockOpnameService::parsePeriodEndDate($candidate->periode);

                if ($candidateEndDate < $currentEndDate) {
                    return true;
                }

                return $candidateEndDate === $currentEndDate
                    && $candidate->id_stock_opname < $current->id_stock_opname;
            })
            ->sortByDesc(function (StockOpname $candidate): string {
                $endDate = CreateStockOpnameService::parsePeriodEndDate($candidate->periode);
                $confirmedTs = $candidate->tanggal_konfirmasi?->format('YmdHis') ?? '00000000000000';
                $paddedId = str_pad((string) $candidate->id_stock_opname, 10, '0', STR_PAD_LEFT);

                return "{$endDate}|{$confirmedTs}|{$paddedId}";
            })
            ->first();
    }

    /**
     * Petakan stok fisik sesi opname Final sebelumnya berdasarkan id_batch_barang.
     *
     * @return Collection<int, int>
     */
    protected function mapPreviousStocks(?StockOpname $previousSession): Collection
    {
        if ($previousSession === null) {
            return collect();
        }

        return DetailStockOpname::query()
            ->where('id_stock_opname', $previousSession->id_stock_opname)
            ->pluck('stok_fisik', 'id_batch_barang');
    }
}
