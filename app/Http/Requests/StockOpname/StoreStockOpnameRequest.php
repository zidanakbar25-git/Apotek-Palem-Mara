<?php

namespace App\Http\Requests\StockOpname;

use App\Services\StockOpname\CreateStockOpnameService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStockOpnameRequest extends FormRequest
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
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'cakupan' => ['required', 'string', Rule::in(CreateStockOpnameService::CAKUPAN_OPTIONS)],
            'label' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tanggal_mulai.required' => 'Tanggal mulai periode opname wajib diisi.',
            'tanggal_mulai.date' => 'Format tanggal mulai tidak valid.',
            'tanggal_selesai.required' => 'Tanggal selesai periode opname wajib diisi.',
            'tanggal_selesai.date' => 'Format tanggal selesai tidak valid.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai harus sama dengan atau setelah tanggal mulai.',
            'cakupan.required' => 'Cakupan barang wajib dipilih.',
            'cakupan.in' => 'Cakupan barang tidak valid.',
            'label.max' => 'Label periode maksimal 100 karakter.',
        ];
    }
}
