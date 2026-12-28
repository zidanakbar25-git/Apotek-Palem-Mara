<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\Kategori;
use App\Models\Satuan;
use App\Models\Supplier;
use App\Models\User;
use App\Services\Harga\PriceChangeLoggerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BarangController extends Controller
{
    /** @var list<string> */
    private const JENIS = [
        'Obat Biasa',
        'Konsinyasi',
        'Prekursor',
        'Alat Kesehatan',
    ];

    /** @var list<string> */
    private const GOLONGAN = [
        'Bebas',
        'Bebas Terbatas',
        'Keras',
    ];

    public function __construct(
        private readonly PriceChangeLoggerService $priceLogger,
    ) {}

    /**
     * Tampilkan halaman Detail Obat terintegrasi (Foto, Ringkasan & Batch, Update Harga & Kalkulator, Edit Data Obat).
     */
    public function show(Request $request, Barang $barang): View
    {
        $barang->load([
            'kategori',
            'supplier',
            'satuanBeli',
            'satuanJual',
            'batchBarang' => fn ($query) => $query->orderBy('tanggal_kadaluarsa')->orderBy('id_batch_barang'),
            'riwayatHarga' => fn ($query) => $query->with('user')->latest('tanggal_perubahan')->latest('id_riwayat_harga'),
        ]);

        $requestedTab = (string) $request->query('tab', 'ringkasan');
        $allowedTabs = ['ringkasan', 'harga', 'edit'];
        $activeDetailTab = in_array($requestedTab, $allowedTabs, true) ? $requestedTab : 'ringkasan';

        if ($activeDetailTab === 'harga' && ! ($request->user()?->hasPermission('barang:price') ?? false)) {
            $activeDetailTab = 'ringkasan';
        }

        if ($activeDetailTab === 'edit' && ! ($request->user()?->hasPermission('barang:crud') ?? false)) {
            $activeDetailTab = 'ringkasan';
        }

        $prefill = array_filter([
            'harga_beli' => $request->query('harga_beli'),
            'harga_jual' => $request->query('harga_jual'),
            'unit_price' => $request->query('unit_price'),
            'qty' => $request->query('qty'),
            'pack_size' => $request->query('pack_size'),
            'disc1' => $request->query('disc1'),
            'disc2' => $request->query('disc2'),
            'ppn' => $request->query('ppn'),
            'custom_margin' => $request->query('custom_margin'),
            'referensi' => $request->query('referensi'),
        ], static fn (mixed $val): bool => $val !== null && $val !== '');

        return view('barang.show', array_merge($this->formOptions(), [
            'pageTitle' => 'Data Obat & Master',
            'pageSubtitle' => 'Katalog obat, harga jual, supplier, satuan, dan kategori margin.',
            'barang' => $barang,
            'activeDetailTab' => $activeDetailTab,
            'prefill' => $prefill,
            'nearEdThreshold' => Carbon::now('Asia/Jakarta')->addDays(90)->endOfDay(),
            'canCrudBarang' => $request->user()?->hasPermission('barang:crud') ?? false,
            'canEditPrice' => $request->user()?->hasPermission('barang:price') ?? false,
        ]));
    }

    public function create(): View
    {
        return view('barang.form', array_merge($this->formOptions(), [
            'suggestedKode' => $this->suggestNextKode(),
        ]));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate($this->rules(), $this->messages());
        $this->ensureNotDuplicate($data['nama_barang'], $data['kandungan']);

        unset($data['foto']);

        if ($request->hasFile('foto')) {
            $data['foto_url'] = $this->storePhotoFile($request->file('foto'));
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

    public function update(Request $request, Barang $barang): RedirectResponse
    {
        $isInlineDetailEdit = $request->input('_redirect') === 'show';
        $data = $request->validate($this->rules($barang, $isInlineDetailEdit), $this->messages());
        $this->ensureNotDuplicate($data['nama_barang'], $data['kandungan'], $barang->id_barang);

        unset($data['foto']);

        if ($request->hasFile('foto')) {
            $this->deleteStoredPhotoIfLocal($barang->foto_url);
            $data['foto_url'] = $this->storePhotoFile($request->file('foto'));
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

        if ($isInlineDetailEdit) {
            return redirect()
                ->route('barang.show', ['barang' => $barang, 'tab' => 'ringkasan'])
                ->with('success', "Data obat \"{$barang->nama_barang}\" berhasil diperbarui.");
        }

        return redirect()
            ->route('barang.show', ['barang' => $barang, 'tab' => 'ringkasan'])
            ->with('success', "Data barang \"{$barang->nama_barang}\" berhasil diperbarui.");
    }

    /**
     * Aktifkan atau nonaktifkan obat tanpa menghapus riwayat transaksi.
     */
    public function toggleStatus(Barang $barang): RedirectResponse
    {
        $nextStatus = $barang->status === 'Aktif' ? 'Nonaktif' : 'Aktif';
        $barang->update(['status' => $nextStatus]);

        return back()->with('success', "{$barang->nama_barang} kini berstatus {$nextStatus}.");
    }

    public function destroy(Barang $barang): RedirectResponse
    {
        // Nonaktifkan barang, bukan menghapus riwayatnya.
        $barang->update(['status' => 'Nonaktif']);

        return redirect()
            ->route('barang.index')
            ->with('success', 'Barang berhasil dinonaktifkan.');
    }

    /**
     * Unggah atau ganti foto obat (JPG/PNG/WebP maks 2 MB) ke storage/app/public/obat.
     */
    public function uploadFoto(Request $request, Barang $barang): RedirectResponse
    {
        $request->validate(
            [
                'foto' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            ],
            [
                'foto.required' => 'Pilih berkas foto obat terlebih dahulu.',
                'foto.image' => 'Berkas harus berupa gambar (JPG, PNG, atau WebP).',
                'foto.mimes' => 'Format foto harus JPG, PNG, atau WebP.',
                'foto.max' => 'Ukuran foto maksimal 2 MB.',
            ]
        );

        $this->deleteStoredPhotoIfLocal($barang->foto_url);
        $storedPath = $this->storePhotoFile($request->file('foto'));

        $barang->update(['foto_url' => $storedPath]);

        return back()->with('success', "Foto obat {$barang->nama_barang} berhasil disimpan.");
    }

    /**
     * Hapus foto obat dan kembalikan ke ilustrasi placeholder sediaan.
     */
    public function deleteFoto(Barang $barang): RedirectResponse
    {
        $this->deleteStoredPhotoIfLocal($barang->foto_url);
        $barang->update(['foto_url' => null]);

        return back()->with('success', "Foto obat {$barang->nama_barang} berhasil dihapus.");
    }

    /**
     * Sajikan berkas foto obat dari disk public secara aman (tetap tampil walau storage:link belum dijalankan).
     */
    public function serveFoto(string $filename): BinaryFileResponse
    {
        $safeName = basename($filename);
        $relativePath = 'obat/'.$safeName;

        if (! Storage::disk('public')->exists($relativePath)) {
            abort(404);
        }

        return response()->file(Storage::disk('public')->path($relativePath), [
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

    /**
     * Cegah pendaftaran barang ganda dengan nama dan kandungan yang sama (FR-009 / v3).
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

    private function storePhotoFile(UploadedFile $file): string
    {
        $path = Storage::disk('public')->putFile('obat', $file);

        return is_string($path) ? $path : '';
    }

    private function deleteStoredPhotoIfLocal(?string $fotoUrl): void
    {
        $raw = trim((string) ($fotoUrl ?? ''));
        if ($raw === '' || str_starts_with($raw, 'http://') || str_starts_with($raw, 'https://') || str_starts_with($raw, 'data:')) {
            return;
        }

        $relativePath = str_starts_with($raw, 'obat/') ? $raw : 'obat/'.basename($raw);
        if (Storage::disk('public')->exists($relativePath)) {
            Storage::disk('public')->delete($relativePath);
        }
    }

    private function suggestNextKode(): string
    {
        $nextNumber = ((int) Barang::withTrashed()->max('id_barang')) + 1;

        return 'OBT-'.str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT);
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return [
            'kategoris' => Kategori::orderBy('id_kategori')->get(),
            'suppliers' => Supplier::orderBy('nama_supplier')->get(),
            'satuans' => Satuan::orderBy('nama_satuan')->get(),
            'jenisBarang' => self::JENIS,
            'golonganObat' => self::GOLONGAN,
        ];
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function rules(?Barang $barang = null, bool $inlineDetailEdit = false): array
    {
        $rules = [
            'kode_barang' => [
                $inlineDetailEdit ? 'sometimes' : 'required',
                'string',
                'max:30',
                Rule::unique('barang', 'kode_barang')
                    ->ignore($barang?->id_barang, 'id_barang'),
            ],
            'nama_barang' => ['required', 'string', 'max:150'],
            'kandungan' => ['required', 'string', 'max:200'],
            'bentuk_sediaan' => ['required', 'string', 'max:60'],
            'jenis_barang' => ['required', Rule::in(self::JENIS)],
            'golongan_obat' => ['required', Rule::in(self::GOLONGAN)],
            'id_kategori' => ['required', 'exists:kategori,id_kategori'],
            'id_supplier' => ['required', 'exists:supplier,id_supplier'],
            'id_satuan_beli' => ['required', 'exists:satuan,id_satuan'],
            'id_satuan_jual' => ['required', 'exists:satuan,id_satuan'],
            'isi_per_kemasan' => ['required', 'integer', 'min:1'],
            'stok_minimum' => ['required', 'integer', 'min:0'],
            'foto' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'foto_url' => ['nullable', 'string'],
        ];

        if (! $inlineDetailEdit) {
            $rules['harga_beli'] = ['required', 'numeric', 'min:0'];
            $rules['harga_jual'] = ['required', 'numeric', 'min:0'];
            $rules['status'] = ['required', Rule::in(['Aktif', 'Nonaktif'])];
        } else {
            $rules['harga_beli'] = ['sometimes', 'numeric', 'min:0'];
            $rules['harga_jual'] = ['sometimes', 'numeric', 'min:0'];
            $rules['status'] = ['sometimes', Rule::in(['Aktif', 'Nonaktif'])];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    private function messages(): array
    {
        return [
            'kode_barang.unique' => 'Kode barang sudah digunakan oleh obat lain.',
            'isi_per_kemasan.min' => 'Isi per kemasan harus lebih besar dari 0.',
            'foto.image' => 'Berkas foto harus berupa gambar (JPG, PNG, atau WebP).',
            'foto.mimes' => 'Format foto harus JPG, PNG, atau WebP.',
            'foto.max' => 'Ukuran foto maksimal 2 MB.',
        ];
    }
}
