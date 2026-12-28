<?php

namespace App\Http\Controllers;

use App\Http\Requests\Belanja\BulkUpdateDaftarBelanjaQtyRequest;
use App\Http\Requests\Belanja\UpdateDaftarBelanjaQtyRequest;
use App\Models\Barang;
use App\Models\Supplier;
use App\Models\User;
use App\Services\DaftarBelanjaPdfService;
use App\Services\DaftarBelanjaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use InvalidArgumentException;

class DaftarBelanjaController extends Controller
{
    public function __construct(
        private readonly DaftarBelanjaService $daftarBelanjaService,
        private readonly DaftarBelanjaPdfService $pdfService,
    ) {}

    /**
     * Tampilkan halaman Daftar Belanja (Defekta) otomatis yang dikelompokkan per supplier utama.
     */
    public function index(Request $request): View
    {
        [$supplierId, $pemicu, $search] = $this->extractFilters($request);

        $data = $this->daftarBelanjaService->getGroupedBySupplier(
            supplierId: $supplierId,
            pemicu: $pemicu,
            search: $search,
        );

        // Ambil seluruh daftar supplier yang muncul pada data tanpa filter untuk dropdown filter
        $allData = $supplierId !== null || $pemicu !== '' || $search !== ''
            ? $this->daftarBelanjaService->getGroupedBySupplier()
            : $data;

        $suppliers = Supplier::query()
            ->orderBy('nama_supplier')
            ->get();

        /** @var User $user */
        $user = $request->user();

        return view('belanja.index', [
            'pageTitle' => 'Daftar Belanja (Defekta)',
            'pageSubtitle' => 'Daftar rencana belanja otomatis dari stok habis, menipis, dan batch kedaluwarsa per supplier utama.',
            'groups' => $data['groups'],
            'items' => $data['items'],
            'summary' => $data['summary'],
            'globalSummary' => $allData['summary'],
            'suppliers' => $suppliers,
            'pemicuOptions' => DaftarBelanjaService::ALLOWED_PEMICU_FILTERS,
            'activeSupplierId' => $supplierId,
            'activePemicu' => $pemicu,
            'activeSearch' => $search,
            'canManage' => $user->hasPermission('belanja:manage'),
            'canQuarantine' => $user->hasPermission('stok:quarantine_ed'),
            'printedBy' => $user->nama_lengkap,
        ]);
    }

    /**
     * Simpan perubahan jumlah beli untuk satu barang.
     */
    public function updateQty(UpdateDaftarBelanjaQtyRequest $request, Barang $barang): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $validated = $request->validated();

        try {
            $record = $this->daftarBelanjaService->updatePlannedQty(
                barang: $barang,
                rencanaQty: (int) $validated['rencana_qty'],
                user: $user,
                catatan: $validated['catatan'] ?? null,
            );
        } catch (InvalidArgumentException $e) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }

            return back()->with('error', $e->getMessage());
        }

        $message = "Jumlah beli {$barang->nama_barang} diperbarui menjadi {$record->rencana_qty}.";

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'rencana_qty' => $record->rencana_qty,
                'estimasi_subtotal' => round($record->rencana_qty * (float) $barang->harga_beli, 2),
            ]);
        }

        return back()->with('success', $message);
    }

    /**
     * Simpan perubahan jumlah beli secara massal (per supplier atau seluruh halaman).
     */
    public function bulkUpdateQty(BulkUpdateDaftarBelanjaQtyRequest $request): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $quantities = $request->validated('quantities');

        try {
            $updated = $this->daftarBelanjaService->bulkUpdatePlannedQty($quantities, $user);
        } catch (InvalidArgumentException $e) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }

            return back()->with('error', $e->getMessage());
        }

        $message = "Rencana jumlah beli berhasil disimpan ({$updated} item diperbarui).";

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'updated_count' => $updated,
            ]);
        }

        return back()->with('success', $message);
    }

    /**
     * Ekspor Daftar Belanja ke format Excel (.xls offline-ready).
     */
    public function exportExcel(Request $request): Response
    {
        [$supplierId, $pemicu, $search] = $this->extractFilters($request);
        $data = $this->daftarBelanjaService->getGroupedBySupplier($supplierId, $pemicu, $search);

        /** @var User $user */
        $user = $request->user();

        $html = view('belanja.export-excel', [
            'groups' => $data['groups'],
            'summary' => $data['summary'],
            'printedBy' => $user->nama_lengkap,
            'filterInfo' => $this->buildFilterLabel($supplierId, $pemicu, $search),
        ])->render();

        $dateStamp = Carbon::now('Asia/Jakarta')->format('Ymd');
        $suffix = $supplierId !== null ? "_sup{$supplierId}" : '';
        $filename = "daftar_belanja_{$dateStamp}{$suffix}.xls";

        return response("\xEF\xBB\xBF".$html, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    /**
     * Ekspor Daftar Belanja ke format PDF (generator PDF 1.4 murni PHP, 100% offline).
     */
    public function exportPdf(Request $request): Response
    {
        [$supplierId, $pemicu, $search] = $this->extractFilters($request);
        $data = $this->daftarBelanjaService->getGroupedBySupplier($supplierId, $pemicu, $search);

        /** @var User $user */
        $user = $request->user();

        $pdfBinary = $this->pdfService->generate(
            groups: $data['groups'],
            summary: $data['summary'],
            meta: [
                'printed_at' => Carbon::now('Asia/Jakarta')->format('d/m/Y H:i').' WIB',
                'printed_by' => $user->nama_lengkap,
                'filter_info' => $this->buildFilterLabel($supplierId, $pemicu, $search),
            ],
        );

        $dateStamp = Carbon::now('Asia/Jakarta')->format('Ymd');
        $suffix = $supplierId !== null ? "_sup{$supplierId}" : '';
        $filename = "daftar_belanja_{$dateStamp}{$suffix}.pdf";

        return response($pdfBinary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Content-Length' => (string) strlen($pdfBinary),
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    /**
     * @return array{0: ?int, 1: string, 2: string}
     */
    protected function extractFilters(Request $request): array
    {
        $rawSupplier = $request->integer('supplier');
        $supplierId = $rawSupplier > 0 ? $rawSupplier : null;

        $rawPemicu = trim((string) $request->query('pemicu', ''));
        $pemicu = in_array($rawPemicu, DaftarBelanjaService::ALLOWED_PEMICU_FILTERS, true)
            ? $rawPemicu
            : '';

        $search = trim((string) $request->query('search', ''));

        return [$supplierId, $pemicu, $search];
    }

    protected function buildFilterLabel(?int $supplierId, string $pemicu, string $search): string
    {
        $parts = [];

        if ($supplierId !== null) {
            $supplierName = Supplier::query()->whereKey($supplierId)->value('nama_supplier');
            $parts[] = 'Supplier: '.($supplierName ?: "#{$supplierId}");
        } else {
            $parts[] = 'Semua Supplier';
        }

        $parts[] = $pemicu !== '' ? "Pemicu: {$pemicu}" : 'Semua Pemicu';

        if ($search !== '') {
            $parts[] = "Kata kunci: {$search}";
        }

        return implode(' | ', $parts);
    }
}
