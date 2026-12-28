<?php

namespace App\Http\Requests\Stok;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class QuarantineBatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('stok:quarantine_ed') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'tindakan' => ['required', Rule::in(['Dimusnahkan', 'Diretur ke Supplier'])],
            'catatan' => ['nullable', 'string', 'max:255'],
            'redirect_to' => ['nullable', 'string', Rule::in(['belanja', 'stok', 'expired'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tindakan.required' => 'Alasan pengeluaran batch kedaluwarsa wajib dipilih.',
            'tindakan.in' => 'Alasan pengeluaran batch tidak valid.',
            'catatan.max' => 'Catatan tambahan maksimal 255 karakter.',
        ];
    }
}
