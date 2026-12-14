<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePenerimaanRequest;
use App\Models\Barang;
use App\Models\Penerimaan;
use App\Models\Supplier;
use App\Services\PenerimaanCalculationService;
use App\Services\PenerimaanService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class PenerimaanController extends Controller
{
    /**
     * Daftar dan pencarian penerimaan.
     */
    public function index(Request $request)
    {
        $query = Penerimaan::with(['supplier', 'user'])
            ->when($request->filled('search'), function ($q) use ($request) {
                $search = $request->search;

                $q->where(function ($sub) use ($search) {
                    $sub->where('no_penerimaan', 'like', "%{$search}%")
                        ->orWhere('no_faktur', 'like', "%{$search}%")
                        ->orWhereHas('supplier', function ($supplier) use ($search) {
                            $supplier->where(
                                'nama_supplier',
                                'like',
                                "%{$search}%"
                            );
                        });
                });
            })
            ->when($request->filled('id_supplier'), function ($q) use ($request) {
                $q->where('id_supplier', $request->id_supplier);
            })
            ->when($request->filled('tanggal_mulai'), function ($q) use ($request) {
                $q->whereDate('tanggal', '>=', $request->tanggal_mulai);
            })
            ->when($request->filled('tanggal_selesai'), function ($q) use ($request) {
                $q->whereDate('tanggal', '<=', $request->tanggal_selesai);
            })
            ->latest('tanggal')
            ->latest('id_penerimaan');

        $penerimaan = $query->paginate(15)->withQueryString();

        $supplier = Supplier::orderBy('nama_supplier')->get();

        return view('penerimaan.index', [
            'penerimaan' => $penerimaan,
            'supplier' => $supplier,
            'pageTitle' => 'Barang Masuk & Faktur',
            'pageSubtitle' => 'Pencatatan barang masuk, tagihan faktur, pelunasan, dan retur supplier.',
        ]);
    }

    /**
     * Form penerimaan barang.
     */
    public function create()
    {
        $supplier = Supplier::orderBy('nama_supplier')->get();

        $barang = Barang::with(['satuanBeli', 'satuanJual'])
            ->where('status', 'Aktif')
            ->orderBy('nama_barang')
            ->get();

        return view('penerimaan.create', [
            'supplier' => $supplier,
            'barang' => $barang,
            'pageTitle' => 'Penerimaan Barang Baru',
            'pageSubtitle' => 'Catat barang masuk dari supplier beserta nomor batch, kedaluwarsa, dan harga beli.',
        ]);
    }

    /**
     * Preview perhitungan sebelum transaksi disimpan.
     */
    public function preview(
        Request $request,
        PenerimaanCalculationService $calculator
    ) {
        $validated = $request->validate([
            'detail' => ['required', 'array', 'min:1'],

            'detail.*.id_barang' => [
                'required',
                'integer',
                'exists:barang,id_barang',
            ],

            'detail.*.jumlah_kemasan' => [
                'required',
                'integer',
                'min:1',
            ],

            'detail.*.harga_kemasan' => [
                'required',
                'numeric',
                'min:0',
            ],

            'detail.*.diskon_1' => [
                'nullable',
                'numeric',
                'between:0,100',
            ],

            'detail.*.diskon_2' => [
                'nullable',
                'numeric',
                'between:0,100',
            ],

            'detail.*.ppn' => [
                'nullable',
                'numeric',
                'between:0,100',
            ],
        ]);

        $hasil = [];
        $total = 0;

        foreach ($validated['detail'] as $index => $item) {
            $barang = Barang::findOrFail($item['id_barang']);

            $isiPerKemasan = (int) $barang->isi_per_kemasan;

            if ($isiPerKemasan < 1) {
                throw ValidationException::withMessages([
                    "detail.$index.id_barang" => 'Isi per kemasan barang tidak valid.',
                ]);
            }

            $rincian = $calculator->calculateItem(
                (float) $item['harga_kemasan'],
                (int) $item['jumlah_kemasan'],
                (float) ($item['diskon_1'] ?? 0),
                (float) ($item['diskon_2'] ?? 0),
                (float) ($item['ppn'] ?? 11),
                $isiPerKemasan
            );

            $hasil[] = [
                'id_barang' => $barang->id_barang,
                'nama_barang' => $barang->nama_barang,
                ...$rincian,
            ];

            $total += $rincian['subtotal'];
        }

        return response()->json([
            'success' => true,
            'data' => [
                'items' => $hasil,
                'total_penerimaan' => round($total, 2),
            ],
        ]);
    }

    /**
     * Menyimpan penerimaan melalui service.
     */
    public function store(
        StorePenerimaanRequest $request,
        PenerimaanService $service
    ) {
        $penerimaan = $service->store(
            $request->validated(),
            (int) Auth::id()
        );

        return redirect()
            ->route('penerimaan.show', $penerimaan->id_penerimaan)
            ->with('success', 'Penerimaan barang berhasil disimpan.');
    }

    /**
     * Detail penerimaan.
     */
    public function show($id)
    {
        $penerimaan = Penerimaan::with([
            'supplier',
            'user',
            'detailPenerimaan.barang.satuanBeli',
            'detailPenerimaan.barang.satuanJual',
            'detailPenerimaan.batchBarang',
        ])->findOrFail($id);

        return view('penerimaan.show', [
            'penerimaan' => $penerimaan,
            'pageTitle' => "Detail Penerimaan {$penerimaan->no_penerimaan}",
            'pageSubtitle' => "Faktur {$penerimaan->no_faktur} • {$penerimaan->supplier?->nama_supplier}",
        ]);
    }
}
