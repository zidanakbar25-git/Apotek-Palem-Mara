<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\Kategori;
use App\Models\Satuan;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class BarangMasterController extends Controller
{
    /** @var list<string> */
    private const JENIS = [
        'Obat Biasa',
        'Konsinyasi',
        'Prekursor',
        'Alat Kesehatan',
    ];

    /** @var list<string> */
    private const GOLONGAN = [
        'Bebas',
        'Bebas Terbatas',
        'Keras',
    ];

    /**
     * Tampilkan halaman Data Obat & Master beserta 4 sub-tab (Katalog Obat, Supplier, Satuan Baku, Kategori & Margin).
     */
    public function index(Request $request): View
    {
        $requestedTab = (string) $request->query('tab', 'katalog');
        if ($requestedTab === 'daftar') {
            $requestedTab = 'katalog';
        }

        $allowedTabs = ['katalog', 'supplier', 'satuan', 'kategori'];
        $activeTab = in_array($requestedTab, $allowedTabs, true) ? $requestedTab : 'katalog';
        $viewMode = $request->query('view') === 'table' ? 'table' : 'card';
        $kondisiStok = (string) $request->query('kondisi_stok', '');

        $suppliers = collect();
        $kategoris = collect();
        $satuans = collect();
        $barangs = collect();

        try {
            if (Schema::hasTable('supplier')) {
                $suppliers = Supplier::query()->orderBy('id_supplier')->get();
            }

            if (Schema::hasTable('kategori')) {
                $kategoris = Kategori::query()->orderBy('id_kategori')->get();
            }

            if (Schema::hasTable('satuan')) {
                $satuans = Satuan::query()->orderBy('id_satuan')->get();
            }

            if ($activeTab === 'katalog' && Schema::hasTable('barang')) {
                $startOfCurrentMonth = Carbon::now('Asia/Jakarta')->startOfMonth()->toDateString();
                $nearEdLimit = Carbon::now('Asia/Jakarta')->addDays(90)->endOfDay()->toDateString();
                $validStockSql = 'COALESCE((SELECT SUM(stok) FROM batch_barang WHERE batch_barang.id_barang = barang.id_barang AND stok > 0 AND status_karantina = 0 AND tanggal_kadaluarsa >= ?), 0)';

                $barangs = Barang::query()
                    ->with(['kategori', 'supplier', 'satuanJual', 'satuanBeli', 'batchBarang'])
                    ->when($request->filled('search'), function ($query) use ($request): void {
                        $search = trim((string) $request->query('search'));

                        $query->where(function ($q) use ($search): void {
                            $q->where('kode_barang', 'like', "%{$search}%")
                                ->orWhere('nama_barang', 'like', "%{$search}%")
                                ->orWhere('kandungan', 'like', "%{$search}%");
                        });
                    })
                    ->when($request->filled('jenis_barang'), fn ($q) => $q->where('jenis_barang', (string) $request->query('jenis_barang')))
                    ->when($request->filled('golongan_obat'), fn ($q) => $q->where('golongan_obat', (string) $request->query('golongan_obat')))
                    ->when($request->filled('id_kategori'), fn ($q) => $q->where('id_kategori', $request->query('id_kategori')))
                    ->when($request->filled('id_supplier'), fn ($q) => $q->where('id_supplier', $request->query('id_supplier')))
                    ->when($kondisiStok === 'habis', fn ($q) => $q->whereRaw("{$validStockSql} <= 0", [$startOfCurrentMonth]))
                    ->when($kondisiStok === 'menipis', fn ($q) => $q->whereRaw("{$validStockSql} > 0 AND {$validStockSql} <= barang.stok_minimum", [$startOfCurrentMonth, $startOfCurrentMonth]))
                    ->when($kondisiStok === 'ed', function ($q) use ($startOfCurrentMonth, $nearEdLimit): void {
                        $q->whereHas('batchBarang', function ($bq) use ($startOfCurrentMonth, $nearEdLimit): void {
                            $bq->where('stok', '>', 0)
                                ->where(function ($sub) use ($startOfCurrentMonth, $nearEdLimit): void {
                                    $sub->where('status_karantina', true)
                                        ->orWhereDate('tanggal_kadaluarsa', '<', $startOfCurrentMonth)
                                        ->orWhereDate('tanggal_kadaluarsa', '<=', $nearEdLimit);
                                });
                        });
                    })
                    ->orderBy('kode_barang')
                    ->paginate(12)
                    ->withQueryString();
            }
        } catch (Throwable) {
            // Biarkan koleksi kosong jika koneksi database belum tersedia
        }

        return view('barang.index', [
            'pageTitle' => 'Data Obat & Master',
            'pageSubtitle' => 'Katalog obat, harga jual, supplier, satuan, dan kategori margin.',
            'activeTab' => $activeTab,
            'viewMode' => $viewMode,
            'kondisiStok' => $kondisiStok,
            'suppliers' => $suppliers,
            'kategoris' => $kategoris,
            'satuans' => $satuans,
            'barangs' => $barangs,
            'jenisBarang' => self::JENIS,
            'golonganObat' => self::GOLONGAN,
            'canCrudBarang' => $request->user()?->hasPermission('barang:crud') ?? false,
            'canEditPrice' => $request->user()?->hasPermission('barang:price') ?? false,
            'canEditCategory' => $request->user()?->hasPermission('barang:category_edit') ?? false,
        ]);
    }

    /**
     * Simpan satuan baku baru (FR-020).
     */
    public function storeSatuan(Request $request): RedirectResponse
    {
        $validated = $request->validate(
            [
                'nama_satuan' => [
                    'required',
                    'string',
                    'max:50',
                    Rule::unique('satuan', 'nama_satuan'),
                ],
            ],
            [
                'nama_satuan.required' => 'Nama satuan wajib diisi.',
                'nama_satuan.max' => 'Nama satuan maksimal 50 karakter.',
                'nama_satuan.unique' => 'Satuan sudah terdaftar.',
            ]
        );

        $namaSatuan = trim($validated['nama_satuan']);
        Satuan::query()->create([
            'nama_satuan' => $namaSatuan,
        ]);

        return redirect()
            ->route('barang.index', ['tab' => 'satuan'])
            ->with('success', "Satuan \"{$namaSatuan}\" berhasil ditambahkan.");
    }
}
