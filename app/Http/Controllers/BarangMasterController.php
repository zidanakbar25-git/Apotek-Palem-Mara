<?php

namespace App\Http\Controllers;

use App\Http\Requests\Barang\FilterBarangCatalogRequest;
use App\Models\Kategori;
use App\Models\Satuan;
use App\Models\Supplier;
use App\Services\Barang\BarangCatalogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class BarangMasterController extends Controller
{
    public function __construct(
        public BarangCatalogService $catalogService,
    ) {}

    /**
     * Tampilkan halaman Data Obat & Master beserta 4 sub-tab (Katalog Obat, Supplier, Satuan Baku, Kategori & Margin).
     */
    public function index(FilterBarangCatalogRequest $request): View
    {
        $validated = $request->validated();

        $requestedTab = (string) ($validated['tab'] ?? $request->query('tab', 'katalog'));
        if ($requestedTab === 'daftar') {
            $requestedTab = 'katalog';
        }

        $allowedTabs = ['katalog', 'supplier', 'satuan', 'kategori'];
        $activeTab = in_array($requestedTab, $allowedTabs, true) ? $requestedTab : 'katalog';
        $viewMode = ($validated['view'] ?? $request->query('view')) === 'table' ? 'table' : 'card';
        $perPage = (int) ($validated['per_page'] ?? 12);

        $catalogFilters = $this->catalogService->normalizeFilters($validated);
        $hasActiveFilter = $this->catalogService->hasActiveFilters($catalogFilters);

        $suppliers = collect();
        $kategoris = collect();
        $satuans = collect();
        $barangs = collect();
        $catalogSummary = [
            'total' => 0,
            'aktif' => 0,
            'menipis' => 0,
            'habis' => 0,
            'ed_atau_near_ed' => 0,
        ];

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
                $barangs = $this->catalogService->paginateCatalog($catalogFilters, $perPage);
                $catalogSummary = $this->catalogService->summarizeCatalog();
            }
        } catch (Throwable) {
            // Biarkan koleksi kosong jika koneksi database belum tersedia
        }

        return view('barang.index', [
            'pageTitle' => 'Data Obat & Master',
            'pageSubtitle' => 'Katalog obat, harga jual, supplier, satuan, dan kategori margin.',
            'activeTab' => $activeTab,
            'viewMode' => $viewMode,
            'kondisiStok' => $catalogFilters['kondisi_stok'],
            'catalogFilters' => $catalogFilters,
            'hasActiveFilter' => $hasActiveFilter,
            'catalogSummary' => $catalogSummary,
            'catalogService' => $this->catalogService,
            'suppliers' => $suppliers,
            'kategoris' => $kategoris,
            'satuans' => $satuans,
            'barangs' => $barangs,
            'jenisBarang' => BarangCatalogService::JENIS_OPTIONS,
            'golonganObat' => BarangCatalogService::GOLONGAN_OPTIONS,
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
