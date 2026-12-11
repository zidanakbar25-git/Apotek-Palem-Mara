<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\Kategori;
use App\Models\Satuan;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class BarangMasterController extends Controller
{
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
                $barangs = Barang::query()
                    ->with(['kategori', 'supplier', 'satuanJual', 'satuanBeli', 'batchBarang'])
                    ->orderBy('kode_barang')
                    ->get();
            }
        } catch (Throwable) {
            // Biarkan koleksi kosong jika koneksi database belum tersedia
        }

        return view('barang.index', [
            'pageTitle' => 'Data Obat & Master',
            'pageSubtitle' => 'Katalog obat, harga jual, supplier, satuan, dan kategori margin.',
            'activeTab' => $activeTab,
            'suppliers' => $suppliers,
            'kategoris' => $kategoris,
            'satuans' => $satuans,
            'barangs' => $barangs,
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
