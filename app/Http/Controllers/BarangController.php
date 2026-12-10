<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\Kategori;
use App\Models\Supplier;
use App\Models\Satuan;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BarangController extends Controller
{
    private const JENIS = [
        'Obat Biasa',
        'Konsinyasi',
        'Prekursor',
        'Alat Kesehatan',
    ];

    private const GOLONGAN = [
        'Bebas',
        'Bebas Terbatas',
        'Keras',
    ];

    public function index(Request $request)
    {
        $barangs = Barang::with(['kategori', 'supplier', 'satuanBeli', 'satuanJual'])
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->search;

                $query->where(function ($q) use ($search) {
                    $q->where('kode_barang', 'like', "%{$search}%")
                        ->orWhere('nama_barang', 'like', "%{$search}%")
                        ->orWhere('kandungan', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('jenis_barang'), fn ($q) =>
                $q->where('jenis_barang', $request->jenis_barang))
            ->when($request->filled('golongan_obat'), fn ($q) =>
                $q->where('golongan_obat', $request->golongan_obat))
            ->when($request->filled('id_kategori'), fn ($q) =>
                $q->where('id_kategori', $request->id_kategori))
            ->when($request->filled('id_supplier'), fn ($q) =>
                $q->where('id_supplier', $request->id_supplier))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('barang.index', [
            'barangs' => $barangs,
            'kategoris' => Kategori::orderBy('nama_kategori')->get(),
            'suppliers' => Supplier::orderBy('nama_supplier')->get(),
            'jenisBarang' => self::JENIS,
            'golonganObat' => self::GOLONGAN,
        ]);
    }

    public function create()
    {
        return view('barang.form', $this->formOptions());
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules());

        Barang::create($data);

        return redirect()
            ->route('barang.index')
            ->with('success', 'Data barang berhasil ditambahkan.');
    }

    public function edit(Barang $data_obat)
    {
        return view('barang.form', array_merge(
            $this->formOptions(),
            ['barang' => $data_obat]
        ));
    }

    public function update(Request $request, Barang $data_obat)
    {
        $data = $request->validate($this->rules($data_obat));

        $data_obat->update($data);

        return redirect()
            ->route('barang.index')
            ->with('success', 'Data barang berhasil diperbarui.');
    }

    public function destroy(Barang $data_obat)
    {
        // Nonaktifkan barang, bukan menghapus riwayatnya.
        $data_obat->update(['status' => 'Nonaktif']);

        return redirect()
            ->route('barang.index')
            ->with('success', 'Barang berhasil dinonaktifkan.');
    }

    private function formOptions(): array
    {
        return [
            'kategoris' => Kategori::orderBy('nama_kategori')->get(),
            'suppliers' => Supplier::orderBy('nama_supplier')->get(),
            'satuans' => Satuan::orderBy('nama_satuan')->get(),
            'jenisBarang' => self::JENIS,
            'golonganObat' => self::GOLONGAN,
        ];
    }

    private function rules(?Barang $barang = null): array
    {
        return [
            'kode_barang' => [
                'required', 'string', 'max:30',
                Rule::unique('barang', 'kode_barang')
                    ->ignore($barang?->id_barang, 'id_barang'),
            ],
            'nama_barang' => ['required', 'string', 'max:150'],
            'kandungan' => ['required', 'string', 'max:200'],
            'bentuk_sediaan' => ['required', 'string', 'max:60'],
            'jenis_barang' => ['required', Rule::in(self::JENIS)],
            'golongan_obat' => ['required', Rule::in(self::GOLONGAN)],
            'id_kategori' => ['required', 'exists:kategori,id_kategori'],
            'id_supplier' => ['required', 'exists:supplier,id_supplier'],
            'id_satuan_beli' => ['required', 'exists:satuan,id_satuan'],
            'id_satuan_jual' => ['required', 'exists:satuan,id_satuan'],
            'isi_per_kemasan' => ['required', 'integer', 'min:1'],
            'harga_beli' => ['required', 'numeric', 'min:0'],
            'harga_jual' => ['required', 'numeric', 'min:0'],
            'stok_minimum' => ['required', 'integer', 'min:0'],
            'foto_url' => ['nullable', 'string'],
            'status' => ['required', Rule::in(['Aktif', 'Nonaktif'])],
        ];
    }
}
