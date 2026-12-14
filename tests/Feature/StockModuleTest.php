<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Exceptions\InsufficientStockException;
use App\Models\Barang;
use App\Models\BatchBarang;
use App\Models\DaftarBelanja;
use App\Models\KartuStok;
use App\Models\Kategori;
use App\Models\Satuan;
use App\Models\Supplier;
use App\Models\User;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class StockModuleTest extends TestCase
{
    use RefreshDatabase;

    private StockService $stockService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->stockService = app(StockService::class);

        foreach (['apoteker', 'staff', 'owner', 'kasir'] as $username) {
            RateLimiter::clear($username.'|127.0.0.1');
        }
    }

    public function test_decrease_menggunakan_fefo_dan_mencatat_kartu_stok_per_batch(): void
    {
        $apoteker = $this->createUser('apoteker', Role::APOTEKER, 'Apt. Rina Sari');
        $barang = $this->createBarang('OBT-001', 'Paracetamol 500mg', 10);

        $batchA = BatchBarang::create([
            'id_barang' => $barang->id_barang,
            'nomor_batch' => 'BATCH-A',
            'tanggal_kadaluarsa' => Carbon::now('Asia/Jakarta')->addMonths(2)->endOfMonth()->toDateString(),
            'stok' => 10,
            'status_karantina' => false,
        ]);

        $batchB = BatchBarang::create([
            'id_barang' => $barang->id_barang,
            'nomor_batch' => 'BATCH-B',
            'tanggal_kadaluarsa' => Carbon::now('Asia/Jakarta')->addMonths(6)->endOfMonth()->toDateString(),
            'stok' => 10,
            'status_karantina' => false,
        ]);

        $allocations = $this->stockService->decrease(
            barang: $barang,
            qty: 15,
            jenisMutasi: 'Penjualan',
            noReferensi: 'TRX-TEST-001',
            userId: $apoteker->id_user,
        );

        $batchA->refresh();
        $batchB->refresh();

        $this->assertSame(0, $batchA->stok);
        $this->assertSame(5, $batchB->stok);
        $this->assertCount(2, $allocations);

        $kartuRows = KartuStok::query()
            ->where('no_referensi', 'TRX-TEST-001')
            ->orderBy('id_kartu_stok')
            ->get();

        $this->assertCount(2, $kartuRows);
        $this->assertSame($batchA->id_batch_barang, $kartuRows[0]->id_batch_barang);
        $this->assertSame(10, $kartuRows[0]->qty_keluar);
        $this->assertSame(10, $kartuRows[0]->stok_sebelum);
        $this->assertSame(0, $kartuRows[0]->stok_sesudah);

        $this->assertSame($batchB->id_batch_barang, $kartuRows[1]->id_batch_barang);
        $this->assertSame(5, $kartuRows[1]->qty_keluar);
        $this->assertSame(10, $kartuRows[1]->stok_sebelum);
        $this->assertSame(5, $kartuRows[1]->stok_sesudah);
    }

    public function test_batch_kedaluwarsa_dikecualikan_dan_stok_negatif_ditolak(): void
    {
        $apoteker = $this->createUser('apoteker', Role::APOTEKER, 'Apt. Rina Sari');
        $barang = $this->createBarang('OBT-002', 'Amoxicillin 500mg', 5);

        $expiredBatch = BatchBarang::create([
            'id_barang' => $barang->id_barang,
            'nomor_batch' => 'ED-LAMA',
            'tanggal_kadaluarsa' => Carbon::now('Asia/Jakarta')->subMonth()->endOfMonth()->toDateString(),
            'stok' => 20,
            'status_karantina' => false,
        ]);

        $activeBatch = BatchBarang::create([
            'id_barang' => $barang->id_barang,
            'nomor_batch' => 'AKTIF-1',
            'tanggal_kadaluarsa' => Carbon::now('Asia/Jakarta')->endOfMonth()->toDateString(),
            'stok' => 4,
            'status_karantina' => false,
        ]);

        $this->assertSame(4, $barang->activeStock());

        $this->expectException(InsufficientStockException::class);

        try {
            $this->stockService->decrease(
                barang: $barang,
                qty: 5,
                jenisMutasi: 'Penjualan',
                noReferensi: 'TRX-TEST-002',
                userId: $apoteker->id_user,
            );
        } finally {
            $expiredBatch->refresh();
            $activeBatch->refresh();
            $this->assertSame(20, $expiredBatch->stok);
            $this->assertSame(4, $activeBatch->stok);
        }
    }

    public function test_apoteker_dapat_mengeluarkan_batch_kedaluwarsa_dan_mencatat_kartu_stok(): void
    {
        $apoteker = $this->createUser('apoteker', Role::APOTEKER, 'Apt. Rina Sari');
        $barang = $this->createBarang('OBT-003', 'Sirup Batuk', 5);

        $expiredBatch = BatchBarang::create([
            'id_barang' => $barang->id_barang,
            'nomor_batch' => 'ED-01',
            'tanggal_kadaluarsa' => Carbon::now('Asia/Jakarta')->subMonths(2)->endOfMonth()->toDateString(),
            'stok' => 7,
            'status_karantina' => false,
        ]);

        DaftarBelanja::create([
            'id_barang' => $barang->id_barang,
            'id_supplier' => $barang->id_supplier,
            'id_user' => $apoteker->id_user,
            'pemicu' => 'Kedaluwarsa',
            'rencana_qty' => 5,
            'status' => 'Perlu Dipesan',
            'tanggal_dibuat' => Carbon::now('Asia/Jakarta')->toDateString(),
        ]);

        [$slot, $cookie] = $this->loginAs($apoteker);

        $response = $this->withUnencryptedCookie($cookie['name'], $cookie['value'])
            ->post("/s/{$slot}/batch/{$expiredBatch->id_batch_barang}/keluarkan", [
                'tindakan' => 'Dimusnahkan',
                'catatan' => 'Segel rusak dan ED',
            ]);

        $response->assertRedirect("/s/{$slot}/stok/batch-kedaluwarsa");
        $response->assertSessionHas('success');

        $expiredBatch->refresh();
        $this->assertSame(0, $expiredBatch->stok);
        $this->assertTrue($expiredBatch->status_karantina);

        $kartu = KartuStok::query()->where('id_batch_barang', $expiredBatch->id_batch_barang)->first();
        $this->assertNotNull($kartu);
        $this->assertSame('Karantina ED', $kartu->jenis_mutasi);
        $this->assertSame(7, $kartu->qty_keluar);
        $this->assertSame(0, $kartu->stok_sesudah);

        $this->assertDatabaseMissing('daftar_belanja', [
            'id_barang' => $barang->id_barang,
            'pemicu' => 'Kedaluwarsa',
        ]);
    }

    public function test_hak_akses_modul_stok_sesuai_peran(): void
    {
        $apoteker = $this->createUser('apoteker', Role::APOTEKER, 'Apt. Rina Sari');
        $staff = $this->createUser('staff', Role::STAFF, 'Siti Rahmawati');
        $owner = $this->createUser('owner', Role::OWNER, 'H. Hendra Wijaya');
        $kasir = $this->createUser('kasir', Role::KASIR, 'Budi Santoso');

        $barang = $this->createBarang('OBT-004', 'Vitamin C', 5);
        $expiredBatch = BatchBarang::create([
            'id_barang' => $barang->id_barang,
            'nomor_batch' => 'ED-VTC',
            'tanggal_kadaluarsa' => Carbon::now('Asia/Jakarta')->subMonth()->endOfMonth()->toDateString(),
            'stok' => 3,
            'status_karantina' => false,
        ]);

        // Apoteker & Staff dapat melihat stok batch, kartu stok, dan batch kedaluwarsa
        foreach ([$apoteker, $staff] as $allowedUser) {
            [$slot, $cookie] = $this->loginAs($allowedUser);

            $this->withUnencryptedCookie($cookie['name'], $cookie['value'])
                ->get("/s/{$slot}/stok-batch")
                ->assertOk()
                ->assertSee('Stok per Batch')
                ->assertSee('Vitamin C')
                ->assertSee('ED-VTC');

            $this->withUnencryptedCookie($cookie['name'], $cookie['value'])
                ->get("/s/{$slot}/stok-batch?tab=kartu&barang={$barang->id_barang}")
                ->assertOk()
                ->assertSee('Kartu Stok: Vitamin C');

            $this->withUnencryptedCookie($cookie['name'], $cookie['value'])
                ->get("/s/{$slot}/obat/{$barang->id_barang}/kartu-stok")
                ->assertOk()
                ->assertSee('Vitamin C');

            $this->withUnencryptedCookie($cookie['name'], $cookie['value'])
                ->get("/s/{$slot}/stok/batch-kedaluwarsa")
                ->assertOk()
                ->assertSee('ED-VTC');
        }

        // Staff tidak boleh mengeluarkan batch ED (khusus Apoteker)
        [$staffSlot, $staffCookie] = $this->loginAs($staff);
        $this->withUnencryptedCookie($staffCookie['name'], $staffCookie['value'])
            ->post("/s/{$staffSlot}/batch/{$expiredBatch->id_batch_barang}/keluarkan", [
                'tindakan' => 'Dimusnahkan',
            ])
            ->assertForbidden();

        // Owner & Kasir ditolak (403) pada semua rute modul stok
        foreach ([$owner, $kasir] as $deniedUser) {
            [$slot, $cookie] = $this->loginAs($deniedUser);

            $this->withUnencryptedCookie($cookie['name'], $cookie['value'])
                ->get("/s/{$slot}/stok-batch")
                ->assertForbidden();

            $this->withUnencryptedCookie($cookie['name'], $cookie['value'])
                ->get("/s/{$slot}/obat/{$barang->id_barang}/kartu-stok")
                ->assertForbidden();

            $this->withUnencryptedCookie($cookie['name'], $cookie['value'])
                ->get("/s/{$slot}/stok/batch-kedaluwarsa")
                ->assertForbidden();
        }
    }

    private function createUser(string $username, Role $role, string $nama): User
    {
        return User::create([
            'nama_lengkap' => $nama,
            'username' => $username,
            'email' => $username.'@apotekpalemmara.id',
            'password' => Hash::make('password123'),
            'role' => $role->value,
            'status' => 'Aktif',
        ]);
    }

    private function createBarang(string $kode, string $nama, int $stokMin): Barang
    {
        $kategori = Kategori::firstOrCreate(
            ['nama_kategori' => 'Fast Moving'],
            ['margin_min' => 15, 'margin_maks' => 30]
        );

        $supplier = Supplier::firstOrCreate(
            ['nama_supplier' => 'PT Kimia Farma Trading'],
            ['kontak' => '022-123456', 'jenis_pembayaran' => 'Kredit', 'tenor_hari' => 30]
        );

        $satuan = Satuan::firstOrCreate(['nama_satuan' => 'Strip']);

        return Barang::create([
            'kode_barang' => $kode,
            'nama_barang' => $nama,
            'kandungan' => 'Kandungan uji',
            'bentuk_sediaan' => 'Tablet',
            'jenis_barang' => 'Obat Biasa',
            'golongan_obat' => 'Bebas',
            'id_kategori' => $kategori->id_kategori,
            'id_supplier' => $supplier->id_supplier,
            'id_satuan_beli' => $satuan->id_satuan,
            'id_satuan_jual' => $satuan->id_satuan,
            'isi_per_kemasan' => 1,
            'harga_beli' => 10000,
            'harga_jual' => 12500,
            'stok_minimum' => $stokMin,
            'status' => 'Aktif',
        ]);
    }

    /**
     * @return array{0: string, 1: array{name: string, value: string}}
     */
    private function loginAs(User $user): array
    {
        $loginResponse = $this->post('/login', [
            'username' => $user->username,
            'password' => 'password123',
        ]);

        $location = (string) $loginResponse->headers->get('Location');
        preg_match('#/s/([a-z0-9]+)/#', $location, $matches);
        $slot = $matches[1];

        foreach ($loginResponse->headers->getCookies() as $cookie) {
            if ($cookie->getName() === 'apm_s_'.$slot) {
                return [$slot, ['name' => $cookie->getName(), 'value' => (string) $cookie->getValue()]];
            }
        }

        $this->fail('Cookie slot tidak ditemukan setelah login.');
    }
}
