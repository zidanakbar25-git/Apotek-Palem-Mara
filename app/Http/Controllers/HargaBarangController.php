<?php

namespace App\Http\Controllers;

use App\Http\Requests\Harga\CalculateHargaRequest;
use App\Http\Requests\Harga\UpdateHargaBarangRequest;
use App\Models\Barang;
use App\Models\User;
use App\Services\Harga\PriceCalculatorService;
use App\Services\Harga\UpdateHargaBarangService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class HargaBarangController extends Controller
{
    public function __construct(
        public PriceCalculatorService $calculator,
        public UpdateHargaBarangService $updateService,
    ) {}

    /**
     * Tampilkan halaman mandiri (preview & operasional) kalkulator harga dan catatan perubahan harga per obat.
     */
    public function show(Request $request, Barang $barang): View
    {
        $barang->load(['kategori', 'supplier', 'satuanBeli', 'satuanJual']);

        $allProducts = Barang::query()
            ->select(['id_barang', 'kode_barang', 'nama_barang', 'jenis_barang'])
            ->orderBy('kode_barang')
            ->get();

        $prefill = array_filter([
            'unit_price' => $request->query('unit_price'),
            'qty' => $request->query('qty'),
            'pack_size' => $request->query('pack_size'),
            'disc1' => $request->query('disc1'),
            'disc2' => $request->query('disc2'),
            'ppn' => $request->query('ppn'),
            'custom_margin' => $request->query('custom_margin'),
            'referensi' => $request->query('referensi'),
        ], static fn (mixed $val): bool => $val !== null && $val !== '');

        return view('harga.show', [
            'barang' => $barang,
            'allProducts' => $allProducts,
            'prefill' => $prefill,
            'pageTitle' => 'Kalkulator Harga & Catatan Perubahan',
            'pageSubtitle' => "{$barang->kode_barang} • {$barang->nama_barang}",
        ]);
    }

    /**
     * Hitung simulasi harga beli per satuan, rekomendasi margin, dan evaluasi margin kustom (JSON).
     */
    public function calculate(CalculateHargaRequest $request, Barang $barang): JsonResponse
    {
        $validated = $request->validated();
        $summary = $this->calculator->buildCalculationSummary($barang, $validated);

        return response()->json([
            'barang' => [
                'id_barang' => $barang->id_barang,
                'kode_barang' => $barang->kode_barang,
                'nama_barang' => $barang->nama_barang,
                'jenis_barang' => $barang->jenis_barang,
                'kategori' => $barang->kategori?->nama_kategori,
            ],
            'data' => $summary,
        ]);
    }

    /**
     * Simpan harga beli & harga jual terpilih ke data barang sekaligus mencatat riwayat perubahan harga.
     */
    public function update(UpdateHargaBarangRequest $request, Barang $barang): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        try {
            $result = $this->updateService->execute($barang, $user, $request->validated());
        } catch (InvalidArgumentException $exception) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $exception->getMessage(),
                ], 422);
            }

            return back()
                ->withInput()
                ->withErrors(['harga' => $exception->getMessage()])
                ->with('error', $exception->getMessage());
        }

        $newBuyFormatted = 'Rp '.number_format((int) round($result['new_harga_beli']), 0, ',', '.');
        $newSellFormatted = 'Rp '.number_format((int) round($result['new_harga_jual']), 0, ',', '.');

        $message = $result['changed']
            ? "Harga {$barang->nama_barang} diperbarui (Beli {$newBuyFormatted} • Jual {$newSellFormatted})."
            : "Tidak ada perubahan nominal harga untuk {$barang->nama_barang}.";

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'changed' => $result['changed'],
                'warning_message' => $result['warning_message'],
                'barang' => [
                    'id_barang' => $result['barang']->id_barang,
                    'harga_beli' => (float) $result['barang']->harga_beli,
                    'harga_jual' => (float) $result['barang']->harga_jual,
                ],
                'logs' => [
                    'harga_beli_id' => $result['logs']['harga_beli']?->id_riwayat_harga,
                    'harga_jual_id' => $result['logs']['harga_jual']?->id_riwayat_harga,
                ],
            ]);
        }

        $flashType = $result['changed'] ? 'success' : 'warn';

        return back()->with($flashType, $message);
    }
}
