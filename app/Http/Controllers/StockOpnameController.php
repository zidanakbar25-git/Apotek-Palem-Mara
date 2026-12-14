<?php

namespace App\Http\Controllers;

use App\Http\Requests\StockOpname\ConfirmStockOpnameRequest;
use App\Http\Requests\StockOpname\SaveStockOpnameDraftRequest;
use App\Http\Requests\StockOpname\StoreStockOpnameRequest;
use App\Models\StockOpname;
use App\Models\User;
use App\Services\StockOpname\ConfirmStockOpnameService;
use App\Services\StockOpname\CreateStockOpnameService;
use App\Services\StockOpname\SaveStockOpnameDraftService;
use App\Services\StockOpname\StockOpnameSummaryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use InvalidArgumentException;

class StockOpnameController extends Controller
{
    public function __construct(
        public CreateStockOpnameService $createService,
        public SaveStockOpnameDraftService $saveDraftService,
        public StockOpnameSummaryService $summaryService,
        public ConfirmStockOpnameService $confirmService,
    ) {}

    /**
     * Tampilkan halaman utama Stock Opname (pilih sesi, input/draf, ringkasan selisih, pembanding, konfirmasi).
     */
    public function index(Request $request): View|JsonResponse
    {
        $sessions = StockOpname::query()
            ->with(['userDraf:id_user,nama_lengkap,role', 'userValidasi:id_user,nama_lengkap,role'])
            ->withCount('detailStockOpname')
            ->get()
            ->sortByDesc(function (StockOpname $session): string {
                $endDate = CreateStockOpnameService::parsePeriodEndDate($session->periode);
                $paddedId = str_pad((string) $session->id_stock_opname, 10, '0', STR_PAD_LEFT);

                return "{$endDate}|{$paddedId}";
            })
            ->values();

        $selectedId = $request->integer('opname');
        $activeOpname = $selectedId > 0
            ? $sessions->firstWhere('id_stock_opname', $selectedId)
            : ($sessions->firstWhere('status', 'Draf') ?? $sessions->first());

        $summary = $activeOpname !== null ? $this->summaryService->build($activeOpname) : null;

        [$suggestedStartDate, $suggestedEndDate] = $this->suggestNextDateRange($sessions->first());

        /** @var User $user */
        $user = $request->user();

        if ($request->expectsJson()) {
            return response()->json([
                'sessions' => $sessions,
                'active_opname' => $activeOpname,
                'summary' => $summary,
            ]);
        }

        return view('opname.index', [
            'pageTitle' => 'Stock Opname',
            'pageSubtitle' => 'Pencocokan stok fisik berkala sesuai rentang periode dan penyesuaian stok.',
            'sessions' => $sessions,
            'activeOpname' => $activeOpname,
            'activePeriodDisplay' => $activeOpname !== null
                ? CreateStockOpnameService::formatPeriodDisplay($activeOpname->periode)
                : null,
            'summary' => $summary,
            'cakupanOptions' => CreateStockOpnameService::CAKUPAN_OPTIONS,
            'suggestedStartDate' => $suggestedStartDate,
            'suggestedEndDate' => $suggestedEndDate,
            'canDraft' => $user->hasPermission('opname:draft'),
            'canFinalize' => $user->hasPermission('opname:final'),
        ]);
    }

    /**
     * Buat sesi Stock Opname baru berdasarkan rentang tanggal beserta salinan snapshot stok sistem (#79).
     */
    public function store(StoreStockOpnameRequest $request): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        try {
            $opname = $this->createService->execute($user, $request->validated());
        } catch (InvalidArgumentException $exception) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $exception->getMessage(),
                ], 422);
            }

            return back()
                ->withInput()
                ->with('open_new_opname_modal', true)
                ->withErrors(['periode' => $exception->getMessage()])
                ->with('error', $exception->getMessage());
        }

        $batchCount = $opname->detailStockOpname->count();
        $message = "Sesi draf \"{$opname->label}\" berhasil dibuat ({$batchCount} batch disalin dari stok sistem).";

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'data' => $opname,
            ], 201);
        }

        return redirect()
            ->route('opname.index', ['opname' => $opname->id_stock_opname])
            ->with('success', $message);
    }

    /**
     * Simpan perubahan input stok fisik & alasan selisih sebagai draf (#80, #81).
     */
    public function saveDraft(SaveStockOpnameDraftRequest $request, StockOpname $stockOpname): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        try {
            $result = $this->saveDraftService->execute(
                stockOpname: $stockOpname,
                user: $user,
                items: $request->validated('items'),
            );
        } catch (InvalidArgumentException $exception) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $exception->getMessage(),
                ], 422);
            }

            return back()->with('error', $exception->getMessage());
        }

        $message = $user->hasPermission('opname:final')
            ? "Draf {$stockOpname->label} tersimpan ({$result['updated_count']} baris diperbarui)."
            : "Draf {$stockOpname->label} tersimpan. Menunggu validasi final dari Apoteker.";

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'updated_count' => $result['updated_count'],
                'summary' => $this->summaryService->build($result['stock_opname']),
            ]);
        }

        return redirect()
            ->route('opname.index', ['opname' => $stockOpname->id_stock_opname])
            ->with('success', $message);
    }

    /**
     * Validasi alasan selisih, konfirmasi Final opname, sesuaikan stok batch, dan catat kartu stok (#83, #84).
     */
    public function confirm(ConfirmStockOpnameRequest $request, StockOpname $stockOpname): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        try {
            $result = $this->confirmService->execute(
                stockOpname: $stockOpname,
                user: $user,
                items: $request->validated('items'),
            );
        } catch (ValidationException $exception) {
            if ($request->expectsJson()) {
                throw $exception;
            }

            $firstError = collect($exception->errors())->flatten()->first()
                ?? 'Alasan selisih wajib diisi untuk setiap barang yang berselisih.';

            return back()
                ->withInput()
                ->withErrors($exception->errors())
                ->with('error', (string) $firstError);
        } catch (InvalidArgumentException $exception) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $exception->getMessage(),
                ], 422);
            }

            return back()->with('error', $exception->getMessage());
        }

        $adjusted = $result['adjusted_batches'];
        $message = $adjusted > 0
            ? "Stock Opname {$stockOpname->label} divalidasi Final! {$adjusted} batch disesuaikan dan dicatat di Kartu Stok."
            : "Stock Opname {$stockOpname->label} divalidasi Final tanpa selisih stok.";

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'data' => $result,
            ]);
        }

        return redirect()
            ->route('opname.index', ['opname' => $stockOpname->id_stock_opname])
            ->with('success', $message);
    }

    /**
     * Ekspor lembar hitung / hasil Stock Opname ke format Excel (.xls offline-ready).
     */
    public function exportExcel(Request $request, StockOpname $stockOpname): Response
    {
        $stockOpname->load(['userDraf', 'userValidasi']);
        $summary = $this->summaryService->build($stockOpname);

        /** @var User $user */
        $user = $request->user();

        $html = view('opname.export-excel', [
            'opname' => $stockOpname,
            'periodDisplay' => CreateStockOpnameService::formatPeriodDisplay($stockOpname->periode),
            'summary' => $summary,
            'printedBy' => $user->nama_lengkap,
        ])->render();

        $safePeriode = preg_replace('/[^A-Za-z0-9_-]/', '_', $stockOpname->periode) ?: 'opname';
        $filename = "stock_opname_{$safePeriode}.xls";

        return response("\xEF\xBB\xBF".$html, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    /**
     * Sarankan rentang tanggal bawaan berikutnya (mulai sehari setelah akhir sesi terakhir, default rentang 3 bulan).
     * Pengguna tetap bebas mengubah tanggal mulai maupun tanggal selesai sesuai kebutuhan operasional.
     *
     * @return array{0: string, 1: string}
     */
    protected function suggestNextDateRange(?StockOpname $latest): array
    {
        if ($latest !== null) {
            $lastEnd = CreateStockOpnameService::parsePeriodEndDate($latest->periode);
            if ($lastEnd !== '1970-01-01') {
                $start = Carbon::parse($lastEnd)->addDay();
                $end = $start->copy()->addMonthsNoOverflow(3)->subDay();

                return [$start->toDateString(), $end->toDateString()];
            }
        }

        $today = now()->timezone('Asia/Jakarta')->startOfMonth();
        $end = $today->copy()->addMonthsNoOverflow(3)->subDay();

        return [$today->toDateString(), $end->toDateString()];
    }
}
