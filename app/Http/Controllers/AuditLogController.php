<?php

namespace App\Http\Controllers;

use App\Http\Requests\Audit\FilterAuditLogRequest;
use App\Models\ActivityLog;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Throwable;

class AuditLogController extends Controller
{
    /**
     * Tampilkan halaman Riwayat Perubahan / Audit Log bersifat baca-saja beserta filter (APM-281 / FR-116, FR-117).
     */
    public function index(FilterAuditLogRequest $request): View
    {
        $validated = $request->validated();

        $tanggal = trim((string) ($validated['tanggal'] ?? ''));
        $tanggalDari = trim((string) ($validated['tanggal_dari'] ?? ''));
        $tanggalSampai = trim((string) ($validated['tanggal_sampai'] ?? ''));
        $jenis = trim((string) ($validated['jenis'] ?? ''));
        $pelaku = trim((string) ($validated['pelaku'] ?? ''));

        $logs = new LengthAwarePaginator(
            items: collect(),
            total: 0,
            perPage: 25,
            currentPage: 1,
            options: ['path' => $request->url(), 'query' => $request->query()],
        );

        try {
            if (Schema::hasTable('activity_log')) {
                $logs = ActivityLog::query()
                    ->with(['user' => fn ($query) => $query->withTrashed()])
                    ->filterTanggal($tanggal)
                    ->filterRentangTanggal($tanggalDari, $tanggalSampai)
                    ->filterJenis($jenis)
                    ->filterPelaku($pelaku)
                    ->orderByDesc('tanggal')
                    ->orderByDesc('id_activity')
                    ->paginate(25)
                    ->withQueryString();
            }
        } catch (Throwable) {
            // Gunakan paginator kosong jika koneksi database belum aktif
        }

        $hasActiveFilter = $tanggal !== ''
            || $tanggalDari !== ''
            || $tanggalSampai !== ''
            || $jenis !== ''
            || $pelaku !== '';

        return view('audit.index', [
            'pageTitle' => 'Riwayat Perubahan',
            'pageSubtitle' => 'Catatan kronologis perubahan harga, penyesuaian stok, dan koreksi transaksi.',
            'logs' => $logs,
            'jenisOptions' => [
                ActivityLog::AKTIVITAS_HARGA_JUAL,
                ActivityLog::AKTIVITAS_HARGA_BELI,
                ActivityLog::AKTIVITAS_PENYESUAIAN_STOK,
                ActivityLog::AKTIVITAS_PEMBATALAN_RETUR,
                ActivityLog::AKTIVITAS_LAINNYA,
            ],
            'filters' => [
                'tanggal' => $tanggal,
                'tanggal_dari' => $tanggalDari,
                'tanggal_sampai' => $tanggalSampai,
                'jenis' => $jenis,
                'pelaku' => $pelaku,
            ],
            'hasActiveFilter' => $hasActiveFilter,
        ]);
    }
}
