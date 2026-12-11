<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\Kategori;
use App\Models\Satuan;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BarangController extends Controller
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

    public function create(): View
    {
        return view('barang.form', $this->formOptions());
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate($this->rules());

        Barang::create($data);

        return redirect()
            ->route('barang.index')
            ->with('success', 'Data barang berhasil ditambahkan.');
    }

    public function edit(Barang $barang): View
    {
        return view('barang.form', array_merge(
            $this->formOptions(),
            ['barang' => $barang]
        ));
    }

    public function update(Request $request, Barang $barang): RedirectResponse
    {
        $data = $request->validate($this->rules($barang));

        $barang->update($data);

        return redirect()
            ->route('barang.index')
            ->with('success', 'Data barang berhasil diperbarui.');
    }

    public function destroy(Barang $barang): RedirectResponse
    {
        // Nonaktifkan barang, bukan menghapus riwayatnya.
        $barang->update(['status' => 'Nonaktif']);

        return redirect()
            ->route('barang.index')
            ->with('success', 'Barang berhasil dinonaktifkan.');
    }

    /**
     * @return array<string, mixed>
     */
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

    /**
     * @return array<string, array<int, mixed>>
     */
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
