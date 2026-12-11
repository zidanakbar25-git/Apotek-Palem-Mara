<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveSupplierRequest extends FormRequest
{
    /**
     * Pastikan pengguna memiliki hak akses kelola data master barang/supplier.
     */
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('barang:crud') ?? false;
    }

    /**
     * Aturan validasi tambah/ubah data supplier (FR-016, FR-017).
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'nama_supplier' => ['required', 'string', 'max:150'],
            'kontak' => ['required', 'string', 'max:30'],
            'jenis_supplier' => ['required', 'string', Rule::in(['Kredit', 'COD', 'Konsinyasi'])],
            'tenor_kredit' => ['nullable', 'integer', 'min:0', 'max:365'],
        ];
    }

    /**
     * Pesan kesalahan validasi berbahasa Indonesia yang jelas (NFR-07).
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama_supplier.required' => 'Nama supplier wajib diisi.',
            'nama_supplier.max' => 'Nama supplier maksimal 150 karakter.',
            'kontak.required' => 'Kontak / telepon supplier wajib diisi.',
            'kontak.max' => 'Kontak supplier maksimal 30 karakter.',
            'jenis_supplier.required' => 'Jenis supplier wajib dipilih.',
            'jenis_supplier.in' => 'Jenis supplier harus berupa Kredit, COD, atau Konsinyasi.',
            'tenor_kredit.integer' => 'Tenor kredit harus berupa angka hari bulat.',
            'tenor_kredit.min' => 'Tenor kredit tidak boleh negatif.',
            'tenor_kredit.max' => 'Tenor kredit maksimal 365 hari.',
        ];
    }
}
