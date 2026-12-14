<?php

namespace App\Http\Requests\StockOpname;

use Illuminate\Foundation\Http\FormRequest;

class SaveStockOpnameDraftRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('opname:draft') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1'],
            'items.*.stok_fisik' => ['required', 'integer', 'min:0'],
            'items.*.alasan' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'items.required' => 'Daftar item opname tidak boleh kosong.',
            'items.array' => 'Format daftar item opname tidak valid.',
            'items.*.stok_fisik.required' => 'Stok fisik wajib diisi pada setiap baris.',
            'items.*.stok_fisik.integer' => 'Stok fisik harus berupa angka bulat.',
            'items.*.stok_fisik.min' => 'Stok fisik tidak boleh bernilai negatif.',
            'items.*.alasan.max' => 'Alasan selisih maksimal 500 karakter.',
        ];
    }
}
