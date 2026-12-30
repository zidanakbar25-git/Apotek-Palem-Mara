<?php

namespace App\Http\Controllers;

use App\Http\Requests\Barang\SaveBarangRequest;
use App\Http\Requests\Barang\UploadFotoBarangRequest;
use App\Models\Barang;
use App\Models\Kategori;
use App\Models\Satuan;
use App\Models\Supplier;
use App\Models\User;
use App\Services\Barang\BarangCatalogService;
use App\Services\Barang\BarangDetailService;
use App\Services\Barang\BarangPhotoService;
use App\Services\Harga\PriceChangeLoggerService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BarangController extends Controller
{
    public function __construct(
        public BarangDetailService $detailService,
        public BarangPhotoService $photoService,
        public PriceChangeLoggerService $priceLogger,
    ) {}

    /**
     * Tampilkan halaman Detail Obat terintegrasi (Foto, Ringkasan & Batch, Update Harga & Kalkulator, Edit Data Obat).
     */
    public function show(Request $request, Barang $barang): View
    {
        /** @var User|null $viewer */
        $viewer = $request->user();

        $detailPayload = $this->detailService->buildDetailPayload(
            barang: $barang,
            viewer: $viewer,
            requestedTab: (string) $request->query('tab', 'ringkasan'),
            queryParams: $request->query(),
        );

        return view('barang.show', array_merge($this->formOptions(), $detailPayload, [
            'pageTitle' => 'Data Obat & Master',
            'pageSubtitle' => 'Katalog obat, harga jual, supplier, satuan, dan kategori margin.',
        ]));
    }

    public function create(): View
    {
        return view('barang.form', array_merge($this->formOptions(), [
            'suggestedKode' => $this->suggestNextKode(),
        ]));
    }

    public function store(SaveBarangRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $this->ensureNotDuplicate($data['nama_barang'], $data['kandungan']);

        unset($data['foto']);

        if ($request->hasFile('foto')) {
            $data['foto_url'] = $this->photoService->storeFile($request->file('foto'));
        }

        $barang = Barang::create($data);

        if ($request->input('_redirect') === 'show') {
            return redirect()
                ->route('barang.show', ['barang' => $barang, 'tab' => 'harga'])
                ->with('success', "Obat baru \"{$barang->nama_barang}\" berhasil ditambahkan.");
        }

        return redirect()
            ->route('barang.show', ['barang' => $barang, 'tab' => 'ringkasan'])
            ->with('success', "Data barang \"{$barang->nama_barang}\" berhasil ditambahkan.");
    }

    public function edit(Barang $barang): View
    {
        return view('barang.form', array_merge(
            $this->formOptions(),
            ['barang' => $barang]
        ));
    }

    public function update(SaveBarangRequest $request, Barang $barang): RedirectResponse
    {
        $isInlineDetailEdit = $request->isInlineDetailEdit();
        $data = $request->validated();
        $this->ensureNotDuplicate($data['nama_barang'], $data['kandungan'], $barang->id_barang);

        unset($data['foto']);

        if ($request->hasFile('foto')) {
            $data['foto_url'] = $this->photoService->storeFile($request->file('foto'), $barang->foto_url);
        }

        $oldBuyPrice = round((float) $barang->harga_beli, 2);
        $oldSellPrice = round((float) $barang->harga_jual, 2);

        /** @var User|null $actor */
        $actor = $request->user();

        DB::transaction(function () use ($barang, $data, $oldBuyPrice, $oldSellPrice, $actor): void {
            $barang->update($data);

            $newBuyPrice = round((float) $barang->harga_beli, 2);
            $newSellPrice = round((float) $barang->harga_jual, 2);

            if ($actor !== null && ($oldBuyPrice !== $newBuyPrice || $oldSellPrice !== $newSellPrice)) {
                $this->priceLogger->recordPriceChanges(
                    barang: $barang,
                    user: $actor,
                    oldBuyPrice: $oldBuyPrice,
                    newBuyPrice: $newBuyPrice,
                    oldSellPrice: $oldSellPrice,
                    newSellPrice: $newSellPrice,
                    referensi: 'EDIT-MASTER',
                    sumberKeterangan: 'Edit Data Obat',
                );
            }
        });

        $messageLabel = $isInlineDetailEdit ? 'Data obat' : 'Data barang';

        return redirect()
            ->route('barang.show', ['barang' => $barang, 'tab' => 'ringkasan'])
            ->with('success', "{$messageLabel} \"{$barang->nama_barang}\" berhasil diperbarui.");
    }

    /**
     * Aktifkan atau nonaktifkan obat tanpa menghapus riwayat transaksi (FR-011).
     */
    public function toggleStatus(Barang $barang): RedirectResponse
    {
        $nextStatus = $barang->status === 'Aktif' ? 'Nonaktif' : 'Aktif';
        $barang->update(['status' => $nextStatus]);

        return back()->with('success', "{$barang->nama_barang} kini berstatus {$nextStatus}.");
    }

    public function destroy(Barang $barang): RedirectResponse
    {
        $barang->update(['status' => 'Nonaktif']);

        return redirect()
            ->route('barang.index')
            ->with('success', 'Barang berhasil dinonaktifkan.');
    }

    /**
     * Unggah atau ganti foto obat (JPG/PNG/WebP maks 2 MB) ke storage/app/public/obat.
     */
    public function uploadFoto(UploadFotoBarangRequest $request, Barang $barang): RedirectResponse
    {
        $this->photoService->replaceForBarang($barang, $request->file('foto'));

        return back()->with('success', "Foto obat {$barang->nama_barang} berhasil disimpan.");
    }

    /**
     * Hapus foto obat dan kembalikan ke ilustrasi placeholder sediaan.
     */
    public function deleteFoto(Barang $barang): RedirectResponse
    {
        $this->photoService->deleteForBarang($barang);

        return back()->with('success', "Foto obat {$barang->nama_barang} berhasil dihapus.");
    }

    /**
     * Sajikan berkas foto obat dari disk public secara aman (tetap tampil walau storage:link belum dijalankan).
     */
    public function serveFoto(string $filename): BinaryFileResponse
    {
        $absolutePath = $this->photoService->resolveAbsolutePath($filename);
        if ($absolutePath === null) {
            abort(404);
        }

        return response()->file($absolutePath, [
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

    /**
     * Cegah pendaftaran barang ganda dengan nama dan kandungan yang sama (FR-009).
     *
     * @throws ValidationException
     */
    private function ensureNotDuplicate(string $namaBarang, string $kandungan, ?int $ignoreId = null): void
    {
        $normalizedName = mb_strtolower(trim($namaBarang));
        $normalizedIng = mb_strtolower(trim($kandungan));

        $exists = Barang::query()
            ->when($ignoreId !== null, fn ($q) => $q->where('id_barang', '!=', $ignoreId))
            ->whereRaw('LOWER(TRIM(nama_barang)) = ?', [$normalizedName])
            ->whereRaw('LOWER(TRIM(kandungan)) = ?', [$normalizedIng])
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'nama_barang' => 'Barang ganda terdeteksi: obat dengan nama dan kandungan yang sama sudah terdaftar.',
            ]);
        }
    }

    private function suggestNextKode(): string
    {
        $nextNumber = ((int) Barang::withTrashed()->max('id_barang')) + 1;

        return 'OBT-'.str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT);
    }

    /**
     * @return array{
     *     kategoris: Collection<int, Kategori>,
     *     suppliers: Collection<int, Supplier>,
     *     satuans: Collection<int, Satuan>,
     *     jenisBarang: list<string>,
     *     golonganObat: list<string>
     * }
     */
    private function formOptions(): array
    {
        return [
            'kategoris' => Kategori::orderBy('id_kategori')->get(),
            'suppliers' => Supplier::orderBy('nama_supplier')->get(),
            'satuans' => Satuan::orderBy('nama_satuan')->get(),
            'jenisBarang' => BarangCatalogService::JENIS_OPTIONS,
            'golonganObat' => BarangCatalogService::GOLONGAN_OPTIONS,
        ];
    }
}
