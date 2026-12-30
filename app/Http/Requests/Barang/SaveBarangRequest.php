<?php

namespace App\Http\Requests\Barang;

use App\Models\Barang;
use App\Services\Barang\BarangCatalogService;
use App\Services\Barang\BarangPhotoService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveBarangRequest extends FormRequest
{
    /**
     * Hanya petugas dengan izin barang:crud yang dapat menambah atau mengubah data obat.
     */
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('barang:crud') ?? false;
    }

    /**
     * Periksa apakah permintaan berasal dari form edit inline di halaman Detail Obat.
     */
    public function isInlineDetailEdit(): bool
    {
        return $this->route('barang') instanceof Barang && $this->input('_redirect') === 'show';
    }

    /**
     * Aturan validasi tambah & ubah data barang (FR-009, FR-010, FR-012, FR-013).
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Barang|null $barang */
        $barang = $this->route('barang');
        $inlineEdit = $this->isInlineDetailEdit();

        $rules = [
            'kode_barang' => [
                $inlineEdit ? 'sometimes' : 'required',
                'string',
                'max:30',
                Rule::unique('barang', 'kode_barang')
                    ->ignore($barang?->id_barang, 'id_barang'),
            ],
            'nama_barang' => ['required', 'string', 'max:150'],
            'kandungan' => ['required', 'string', 'max:200'],
            'bentuk_sediaan' => ['required', 'string', 'max:60'],
            'jenis_barang' => ['required', Rule::in(BarangCatalogService::JENIS_OPTIONS)],
            'golongan_obat' => ['required', Rule::in(BarangCatalogService::GOLONGAN_OPTIONS)],
            'id_kategori' => ['required', 'exists:kategori,id_kategori'],
            'id_supplier' => ['required', 'exists:supplier,id_supplier'],
            'id_satuan_beli' => ['required', 'exists:satuan,id_satuan'],
            'id_satuan_jual' => ['required', 'exists:satuan,id_satuan'],
            'isi_per_kemasan' => ['required', 'integer', 'min:1'],
            'stok_minimum' => ['required', 'integer', 'min:0'],
            'foto' => [
                'nullable',
                'file',
                'image',
                'mimes:'.implode(',', BarangPhotoService::ALLOWED_MIMES),
                'max:'.BarangPhotoService::MAX_SIZE_KB,
            ],
            'foto_url' => ['nullable', 'string'],
        ];

        if ($inlineEdit) {
            $rules['harga_beli'] = ['sometimes', 'numeric', 'min:0'];
            $rules['harga_jual'] = ['sometimes', 'numeric', 'min:0'];
            $rules['status'] = ['sometimes', Rule::in(BarangCatalogService::STATUS_OPTIONS)];
        } else {
            $rules['harga_beli'] = ['required', 'numeric', 'min:0'];
            $rules['harga_jual'] = ['required', 'numeric', 'min:0'];
            $rules['status'] = ['required', Rule::in(BarangCatalogService::STATUS_OPTIONS)];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kode_barang.required' => 'Kode barang wajib diisi.',
            'kode_barang.unique' => 'Kode barang sudah digunakan oleh obat lain.',
            'nama_barang.required' => 'Nama obat / barang wajib diisi.',
            'kandungan.required' => 'Kandungan bahan aktif dan kekuatan wajib diisi.',
            'bentuk_sediaan.required' => 'Bentuk sediaan wajib diisi.',
            'jenis_barang.in' => 'Jenis barang tidak valid.',
            'golongan_obat.in' => 'Golongan obat tidak valid.',
            'id_kategori.required' => 'Kategori margin wajib dipilih.',
            'id_kategori.exists' => 'Kategori margin yang dipilih tidak ditemukan.',
            'id_supplier.required' => 'Supplier utama wajib dipilih.',
            'id_supplier.exists' => 'Supplier yang dipilih tidak ditemukan.',
            'id_satuan_beli.required' => 'Satuan beli wajib dipilih.',
            'id_satuan_jual.required' => 'Satuan jual wajib dipilih.',
            'isi_per_kemasan.min' => 'Isi per kemasan harus lebih besar dari 0.',
            'stok_minimum.min' => 'Stok minimum tidak boleh negatif.',
            'foto.image' => 'Berkas foto harus berupa gambar (JPG, PNG, atau WebP).',
            'foto.mimes' => 'Format foto harus JPG, PNG, atau WebP.',
            'foto.max' => 'Ukuran foto maksimal 2 MB.',
        ];
    }
}
