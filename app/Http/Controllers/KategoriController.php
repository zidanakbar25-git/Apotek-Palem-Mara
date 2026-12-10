<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveKategoriRequest;
use App\Models\ActivityLog;
use App\Models\Kategori;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class KategoriController extends Controller
{
    /**
     * Simpan kategori barang beserta rentang margin baru (FR-014).
     */
    public function store(SaveKategoriRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        /** @var User $user */
        $user = $request->user();

        DB::transaction(function () use ($validated, $user): void {
            $kategori = Kategori::query()->create([
                'nama_kategori' => trim($validated['nama_kategori']),
                'margin_min' => (float) $validated['margin_min'],
                'margin_max' => (float) $validated['margin_max'],
            ]);

            ActivityLog::query()->create([
                'id_user' => $user->id_user,
                'tanggal' => now(),
                'role_snapshot' => $user->role,
                'aktivitas' => 'Lainnya',
                'referensi' => $kategori->kodeKategori(),
                'keterangan' => "Tambah kategori margin {$kategori->kodeKategori()} ({$kategori->nama_kategori}): {$kategori->formattedMarginMin()} - {$kategori->formattedMarginMax()}",
            ]);
        });

        return redirect()
            ->route('barang.index', ['tab' => 'kategori'])
            ->with('success', 'Kategori margin disimpan.');
    }

    /**
     * Perbarui nama atau rentang margin kategori barang (FR-015).
     */
    public function update(SaveKategoriRequest $request, Kategori $kategori): RedirectResponse
    {
        $validated = $request->validated();

        /** @var User $user */
        $user = $request->user();

        DB::transaction(function () use ($kategori, $validated, $user): void {
            $oldSummary = "{$kategori->nama_kategori} ({$kategori->formattedMarginMin()}-{$kategori->formattedMarginMax()})";

            $kategori->update([
                'nama_kategori' => trim($validated['nama_kategori']),
                'margin_min' => (float) $validated['margin_min'],
                'margin_max' => (float) $validated['margin_max'],
            ]);

            $newSummary = "{$kategori->nama_kategori} ({$kategori->formattedMarginMin()}-{$kategori->formattedMarginMax()})";

            ActivityLog::query()->create([
                'id_user' => $user->id_user,
                'tanggal' => now(),
                'role_snapshot' => $user->role,
                'aktivitas' => 'Lainnya',
                'referensi' => $kategori->kodeKategori(),
                'keterangan' => "Ubah kategori margin {$kategori->kodeKategori()}: {$oldSummary} -> {$newSummary}",
            ]);
        });

        return redirect()
            ->route('barang.index', ['tab' => 'kategori'])
            ->with('success', 'Kategori margin disimpan.');
    }
}
