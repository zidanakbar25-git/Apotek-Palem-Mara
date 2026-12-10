<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveSupplierRequest;
use App\Models\ActivityLog;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class SupplierController extends Controller
{
    /**
     * Simpan data supplier baru (FR-016).
     */
    public function store(SaveSupplierRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $jenis = $validated['jenis_supplier'];
        $tenor = $jenis === 'Kredit' ? (int) ($validated['tenor_kredit'] ?? 30) : 0;

        /** @var User $user */
        $user = $request->user();

        DB::transaction(function () use ($validated, $jenis, $tenor, $user): void {
            $supplier = Supplier::query()->create([
                'nama_supplier' => trim($validated['nama_supplier']),
                'kontak' => trim($validated['kontak']),
                'jenis_supplier' => $jenis,
                'tenor_kredit' => $tenor,
            ]);

            ActivityLog::query()->create([
                'id_user' => $user->id_user,
                'tanggal' => now(),
                'role_snapshot' => $user->role,
                'aktivitas' => 'Lainnya',
                'referensi' => $supplier->kodeSupplier(),
                'keterangan' => "Tambah supplier baru: {$supplier->nama_supplier} ({$supplier->jenis_supplier}, kontak {$supplier->kontak})",
            ]);
        });

        return redirect()
            ->route('barang.index', ['tab' => 'supplier'])
            ->with('success', 'Data supplier disimpan.');
    }

    /**
     * Perbarui data supplier yang sudah ada (FR-017).
     */
    public function update(SaveSupplierRequest $request, Supplier $supplier): RedirectResponse
    {
        $validated = $request->validated();
        $jenis = $validated['jenis_supplier'];
        $tenor = $jenis === 'Kredit'
            ? (int) ($validated['tenor_kredit'] ?? ($supplier->tenor_kredit > 0 ? $supplier->tenor_kredit : 30))
            : 0;

        /** @var User $user */
        $user = $request->user();

        DB::transaction(function () use ($supplier, $validated, $jenis, $tenor, $user): void {
            $oldSummary = "{$supplier->nama_supplier} ({$supplier->jenis_supplier}, {$supplier->kontak})";

            $supplier->update([
                'nama_supplier' => trim($validated['nama_supplier']),
                'kontak' => trim($validated['kontak']),
                'jenis_supplier' => $jenis,
                'tenor_kredit' => $tenor,
            ]);

            $newSummary = "{$supplier->nama_supplier} ({$supplier->jenis_supplier}, {$supplier->kontak})";

            ActivityLog::query()->create([
                'id_user' => $user->id_user,
                'tanggal' => now(),
                'role_snapshot' => $user->role,
                'aktivitas' => 'Lainnya',
                'referensi' => $supplier->kodeSupplier(),
                'keterangan' => "Ubah data supplier {$supplier->kodeSupplier()}: {$oldSummary} -> {$newSummary}",
            ]);
        });

        return redirect()
            ->route('barang.index', ['tab' => 'supplier'])
            ->with('success', 'Data supplier disimpan.');
    }
}
