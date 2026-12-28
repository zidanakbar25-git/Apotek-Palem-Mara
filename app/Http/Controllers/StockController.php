<?php

namespace App\Http\Controllers;

use App\Http\Requests\Stok\QuarantineBatchRequest;
use App\Models\Barang;
use App\Models\BatchBarang;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use InvalidArgumentException;

class StockController extends Controller
{
    public function __construct(
        private readonly StockService $stockService,
    ) {}

    /**
     * Tampilkan halaman 2-tab: Stok per Batch & Kedaluwarsa dan Kartu Stok (FR-040, FR-041, FR-042).
     */
    public function index(Request $request): View
    {
        $activeTab = $request->query('tab') === 'kartu' ? 'kartu' : 'batch';

        $batches = BatchBarang::query()
            ->with(['barang.satuanJual', 'barang.supplier'])
            ->whereHas('barang', fn ($q) => $q->where('status', 'Aktif'))
            ->orderBy('id_barang')
            ->orderBy('tanggal_kadaluarsa')
            ->orderBy('id_batch_barang')
            ->get();

        $allBarang = Barang::query()
            ->with('satuanJual')
            ->where('status', 'Aktif')
            ->orderBy('kode_barang')
            ->orderBy('nama_barang')
            ->get();

        $selectedBarangId = (int) $request->query('barang', 0);
        $selectedBarang = $allBarang->firstWhere('id_barang', $selectedBarangId) ?? $allBarang->first();

        $mutasi = collect();
        if ($selectedBarang !== null) {
            $mutasi = $selectedBarang->kartuStok()
                ->with(['batchBarang', 'user'])
                ->orderByDesc('tanggal')
                ->orderByDesc('id_kartu_stok')
                ->get();
        }

        $expiredCount = BatchBarang::query()->expiredWithStock()->count();
        $nearEdThreshold = Carbon::now('Asia/Jakarta')->addDays(90)->endOfDay(); // TBC: 5 batas peringatan hampir kedaluwarsa

        return view('stok.index', [
            'pageTitle' => 'Stok Batch & Kartu Stok',
            'pageSubtitle' => 'Monitoring batch, kedaluwarsa, karantina ED, dan mutasi kartu stok.',
            'activeTab' => $activeTab,
            'batches' => $batches,
            'allBarang' => $allBarang,
            'selectedBarang' => $selectedBarang,
            'mutasi' => $mutasi,
            'expiredCount' => $expiredCount,
            'nearEdThreshold' => $nearEdThreshold,
        ]);
    }

    /**
     * Tampilkan kartu stok kronologis per barang (FR-042).
     */
    public function kartuStok(Request $request, Barang $barang): View
    {
        $jenisFilter = (string) $request->query('jenis', '');
        $dari = (string) $request->query('dari', '');
        $sampai = (string) $request->query('sampai', '');

        $mutasi = $barang->kartuStok()
            ->with(['batchBarang', 'user'])
            ->when($jenisFilter !== '', fn ($q) => $q->where('jenis_mutasi', $jenisFilter))
            ->when($dari !== '', fn ($q) => $q->whereDate('tanggal', '>=', $dari))
            ->when($sampai !== '', fn ($q) => $q->whereDate('tanggal', '<=', $sampai))
            ->orderByDesc('tanggal')
            ->orderByDesc('id_kartu_stok')
            ->get();

        $barang->load(['satuanJual', 'batchBarang' => fn ($q) => $q->orderBy('tanggal_kadaluarsa')]);

        return view('stok.kartu-stok', [
            'pageTitle' => "Kartu Stok — {$barang->nama_barang}",
            'pageSubtitle' => 'Riwayat mutasi masuk, keluar, opname, dan karantina kedaluwarsa per batch.',
            'barang' => $barang,
            'mutasi' => $mutasi,
            'jenisFilter' => $jenisFilter,
            'dari' => $dari,
            'sampai' => $sampai,
            'jenisOptions' => [
                'Barang Masuk',
                'Penjualan',
                'Pembatalan',
                'Retur Penjualan',
                'Retur Supplier',
                'Opname',
                'Karantina ED',
            ],
        ]);
    }

    /**
     * Tampilkan daftar batch yang telah melewati masa kedaluwarsa (FR-045, FR-130).
     */
    public function expiredBatches(): View
    {
        $batches = BatchBarang::query()
            ->with(['barang.satuanJual', 'barang.supplier'])
            ->expiredWithStock()
            ->orderBy('tanggal_kadaluarsa')
            ->get();

        return view('stok.batch-kedaluwarsa', [
            'pageTitle' => 'Batch Kedaluwarsa',
            'pageSubtitle' => 'Daftar batch lewat masa kedaluwarsa yang dikecualikan dari penjualan dan perlu dikeluarkan.',
            'batches' => $batches,
        ]);
    }

    /**
     * Keluarkan batch kedaluwarsa (khusus Apoteker, FR-130).
     */
    public function quarantine(QuarantineBatchRequest $request, BatchBarang $batch): RedirectResponse
    {
        $validated = $request->validated();
        $alasan = $validated['tindakan'];

        if (! empty($validated['catatan'])) {
            $alasan .= ' — '.trim((string) $validated['catatan']);
        }

        $redirectTarget = match ($validated['redirect_to'] ?? null) {
            'belanja' => 'belanja.index',
            'stok' => 'stok.index',
            default => 'stok.expired',
        };

        try {
            $this->stockService->quarantineExpired(
                batch: $batch,
                userId: (int) $request->user()->id_user,
                alasan: $alasan,
            );
        } catch (InvalidArgumentException $e) {
            return redirect()
                ->route($redirectTarget)
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route($redirectTarget)
            ->with('success', "Batch {$batch->nomor_batch} berhasil dikeluarkan (stok menjadi 0 dan tercatat di kartu stok).");
    }
}
