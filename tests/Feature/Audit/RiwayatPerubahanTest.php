<?php

namespace Tests\Feature\Audit;

use App\Http\Requests\Audit\FilterAuditLogRequest;
use App\Models\ActivityLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class RiwayatPerubahanTest extends TestCase
{
    protected function makeUser(string $role, string $namaLengkap, string $username): User
    {
        $user = new User([
            'nama_lengkap' => $namaLengkap,
            'username' => $username,
            'email' => "{$username}@apotekpalemmara.id",
            'role' => $role,
            'status' => 'Aktif',
        ]);
        $user->id_user = match ($role) {
            'Owner' => 1,
            'Apoteker' => 2,
            'Staff' => 3,
            default => 4,
        };

        return $user;
    }

    public function test_owner_and_apoteker_can_access_riwayat_perubahan_while_staff_and_kasir_are_forbidden(): void
    {
        $owner = $this->makeUser('Owner', 'H. Hendra Wijaya', 'owner');
        $apoteker = $this->makeUser('Apoteker', 'Apt. Rina Sari, S.Farm', 'apoteker');
        $staff = $this->makeUser('Staff', 'Siti Rahmawati', 'staff');
        $kasir = $this->makeUser('Kasir', 'Budi Santoso', 'kasir');

        $this->actingAs($owner)
            ->get(route('audit.index'))
            ->assertOk()
            ->assertSee('Riwayat Perubahan / Audit Log')
            ->assertSee('Terkunci')
            ->assertSee('Semua Jenis Perubahan')
            ->assertSee('Filter nama pelaku...');

        $this->actingAs($apoteker)
            ->get(route('audit.index'))
            ->assertOk()
            ->assertSee('Riwayat Perubahan / Audit Log');

        $this->actingAs($staff)
            ->get(route('audit.index'))
            ->assertForbidden();

        $this->actingAs($kasir)
            ->get(route('audit.index'))
            ->assertForbidden();
    }

    public function test_riwayat_perubahan_route_is_strictly_read_only(): void
    {
        $apoteker = $this->makeUser('Apoteker', 'Apt. Rina Sari, S.Farm', 'apoteker');

        $this->actingAs($apoteker)
            ->post('/s/testslot/riwayat-perubahan', [])
            ->assertMethodNotAllowed();

        $this->actingAs($apoteker)
            ->delete('/s/testslot/riwayat-perubahan')
            ->assertMethodNotAllowed();
    }

    public function test_audit_view_renders_exact_ui_table_columns_badges_and_rows(): void
    {
        $owner = $this->makeUser('Owner', 'H. Hendra Wijaya', 'owner');
        $apoteker = $this->makeUser('Apoteker', 'Apt. Rina Sari, S.Farm', 'apoteker');
        $staff = $this->makeUser('Staff', 'Siti Rahmawati', 'staff');

        $logOpname = new ActivityLog([
            'id_user' => 2,
            'tanggal' => Carbon::create(2026, 9, 30, 18, 10, 0, 'Asia/Jakarta'),
            'role_snapshot' => 'Apoteker',
            'aktivitas' => ActivityLog::AKTIVITAS_PENYESUAIAN_STOK,
            'referensi' => 'OPN-2026-Q3',
            'keterangan' => 'Validasi Final Opname Q3: Paracetamol 500mg selisih -1 strip (1 strip rusak kemasan)',
        ]);
        $logOpname->setRelation('user', $apoteker);

        $logHargaBeli = new ActivityLog([
            'id_user' => 3,
            'tanggal' => Carbon::create(2026, 11, 28, 10, 20, 0, 'Asia/Jakarta'),
            'role_snapshot' => 'Staff',
            'aktivitas' => ActivityLog::AKTIVITAS_HARGA_BELI,
            'referensi' => 'OBT-003',
            'keterangan' => 'Actifed Plus Expectorant: Rp 12.200 -> Rp 12.654 (Barang Masuk FKT-KF-1188)',
        ]);
        $logHargaBeli->setRelation('user', $staff);

        $logHargaJual = new ActivityLog([
            'id_user' => 3,
            'tanggal' => Carbon::create(2026, 11, 28, 10, 25, 0, 'Asia/Jakarta'),
            'role_snapshot' => 'Staff',
            'aktivitas' => ActivityLog::AKTIVITAS_HARGA_JUAL,
            'referensi' => 'OBT-003',
            'keterangan' => 'Actifed Plus Expectorant: Rp 16.000 -> Rp 16.500 (via Kalkulator di Card Obat)',
        ]);
        $logHargaJual->setRelation('user', $staff);

        $paginator = new LengthAwarePaginator(
            items: collect([$logOpname, $logHargaBeli, $logHargaJual]),
            total: 3,
            perPage: 25,
            currentPage: 1,
        );

        $this->actingAs($owner);

        $html = view('audit.index', [
            'pageTitle' => 'Riwayat Perubahan',
            'pageSubtitle' => 'Catatan kronologis perubahan harga, penyesuaian stok, dan koreksi transaksi.',
            'logs' => $paginator,
            'jenisOptions' => ActivityLog::ALLOWED_AKTIVITAS,
            'filters' => [
                'tanggal' => '',
                'tanggal_dari' => '',
                'tanggal_sampai' => '',
                'jenis' => '',
                'pelaku' => '',
            ],
            'hasActiveFilter' => false,
        ])->render();

        $this->assertStringContainsString('Riwayat Perubahan / Audit Log', $html);
        $this->assertStringContainsString('Catatan kronologis aktivitas perubahan data sistem yang tersimpan permanen.', $html);
        $this->assertStringContainsString('Terkunci', $html);
        $this->assertStringContainsString('2026-09-30 18:10', $html);
        $this->assertStringContainsString('Apt. Rina Sari, S.Farm', $html);
        $this->assertStringContainsString('OPN-2026-Q3', $html);
        $this->assertStringContainsString('Penyesuaian Stok', $html);
        $this->assertStringContainsString('badge-warning', $html);
        $this->assertStringContainsString('Rp 12.200 → Rp 12.654', $html);
        $this->assertStringContainsString('Harga Beli', $html);
        $this->assertStringContainsString('Harga Jual', $html);
        $this->assertStringContainsString('badge-info', $html);
    }

    public function test_filter_audit_log_request_validates_date_range_and_jenis(): void
    {
        $request = new FilterAuditLogRequest;

        $valid = Validator::make(
            [
                'tanggal_dari' => '2026-11-01',
                'tanggal_sampai' => '2026-11-30',
                'jenis' => 'Penyesuaian Stok',
                'pelaku' => 'Rina',
            ],
            $request->rules(),
            $request->messages(),
        );
        $this->assertFalse($valid->fails());

        $invalidRange = Validator::make(
            [
                'tanggal_dari' => '2026-12-10',
                'tanggal_sampai' => '2026-12-01',
                'jenis' => 'JenisTidakValid',
            ],
            $request->rules(),
            $request->messages(),
        );

        $this->assertTrue($invalidRange->fails());
        $this->assertSame(
            'Tanggal akhir tidak boleh lebih awal dari tanggal mulai.',
            $invalidRange->errors()->first('tanggal_sampai')
        );
        $this->assertSame(
            'Jenis perubahan yang dipilih tidak valid.',
            $invalidRange->errors()->first('jenis')
        );
    }
}
