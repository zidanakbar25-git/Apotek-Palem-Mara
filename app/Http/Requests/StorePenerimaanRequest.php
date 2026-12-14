<?php

namespace App\Http\Requests;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class StorePenerimaanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null
            && $this->user()->hasPermission('route:penerimaan')
            && $this->user()->hasPermission('penerimaan:input');
    }

    public function rules(): array
    {
        return [
            'no_penerimaan' => [
                'required',
                'string',
                'max:30',
                'unique:penerimaan,no_penerimaan',
            ],

            'no_faktur' => [
                'required',
                'string',
                'max:50',
                'unique:penerimaan,no_faktur',
            ],

            'id_supplier' => [
                'required',
                'integer',
                'exists:supplier,id_supplier',
            ],

            'jenis_sumber' => [
                'required',
                Rule::in([
                    'Faktur Kredit',
                    'COD',
                    'Konsinyasi',
                ]),
            ],

            'tanggal' => [
                'required',
                'date',
            ],

            'tenor' => [
                'nullable',
                'integer',
                'min:0',
                'required_if:jenis_sumber,Faktur Kredit',
            ],

            'detail' => [
                'required',
                'array',
                'min:1',
            ],

            'detail.*.id_barang' => [
                'required',
                'integer',
                'exists:barang,id_barang',
            ],

            'detail.*.nomor_batch' => [
                'required',
                'string',
                'max:50',
            ],

            'detail.*.tanggal_kadaluarsa' => [
                'required',
                'date',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! is_string($value) && ! is_numeric($value)) {
                        return;
                    }

                    try {
                        $edEndOfMonth = Carbon::parse((string) $value, 'Asia/Jakarta')->endOfMonth();
                    } catch (\Throwable) {
                        return;
                    }

                    if ($edEndOfMonth->lt(Carbon::now('Asia/Jakarta')->startOfDay())) {
                        $fail('Tanggal kedaluwarsa tidak boleh berasal dari bulan yang sudah lewat.');
                    }
                },
            ],

            'detail.*.jumlah_kemasan' => [
                'required',
                'integer',
                'min:1',
            ],

            'detail.*.harga_kemasan' => [
                'required',
                'numeric',
                'min:0',
            ],

            'detail.*.diskon_1' => [
                'nullable',
                'numeric',
                'between:0,100',
            ],

            'detail.*.diskon_2' => [
                'nullable',
                'numeric',
                'between:0,100',
            ],

            'detail.*.ppn' => [
                'nullable',
                'numeric',
                'between:0,100',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'no_penerimaan.unique' => 'Nomor penerimaan sudah digunakan.',

            'no_faktur.unique' => 'Nomor faktur sudah digunakan.',

            'id_supplier.exists' => 'Supplier tidak ditemukan.',

            'detail.required' => 'Minimal harus ada satu barang penerimaan.',

            'detail.*.nomor_batch.required' => 'Nomor batch wajib diisi.',

            'detail.*.jumlah_kemasan.min' => 'Jumlah kemasan minimal satu.',

            'detail.*.harga_kemasan.min' => 'Harga kemasan tidak boleh negatif.',
        ];
    }
}
