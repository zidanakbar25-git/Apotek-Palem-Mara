<?php

namespace App\Http\Requests\Audit;

use App\Models\ActivityLog;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FilterAuditLogRequest extends FormRequest
{
    /**
     * Pastikan hanya peran dengan izin route:audit (Apoteker & Owner) yang dapat mengakses Riwayat Perubahan.
     */
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('route:audit') ?? false;
    }

    /**
     * Aturan validasi filter halaman Riwayat Perubahan (FR-117).
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
            'tanggal_dari' => ['nullable', 'date_format:Y-m-d'],
            'tanggal_sampai' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:tanggal_dari'],
            'jenis' => ['nullable', 'string', Rule::in(ActivityLog::ALLOWED_AKTIVITAS)],
            'pelaku' => ['nullable', 'string', 'max:150'],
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
            'tanggal.date_format' => 'Format tanggal filter tidak valid (gunakan YYYY-MM-DD).',
            'tanggal_dari.date_format' => 'Format tanggal awal tidak valid (gunakan YYYY-MM-DD).',
            'tanggal_sampai.date_format' => 'Format tanggal akhir tidak valid (gunakan YYYY-MM-DD).',
            'tanggal_sampai.after_or_equal' => 'Tanggal akhir tidak boleh lebih awal dari tanggal mulai.',
            'jenis.in' => 'Jenis perubahan yang dipilih tidak valid.',
            'pelaku.max' => 'Filter nama pelaku maksimal 150 karakter.',
        ];
    }
}
