<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class LayoutAndNavigationTest extends TestCase
{
    /**
     * Buat instance pengguna dalam memori untuk pengujian layout & hak akses.
     */
    protected function makeUser(string $role, string $name, string $username, bool $isActive = true): User
    {
        $user = new User([
            'nama_lengkap' => $name,
            'username' => $username,
            'email' => "{$username}@apotekpalemmara.id",
            'role' => $role,
            'status' => $isActive ? 'Aktif' : 'Nonaktif',
        ]);
        $user->id_user = 1;

        return $user;
    }

    public function test_login_page_renders_brand_layout(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk()
            ->assertSee('Apotek Palem Mara')
            ->assertSee('Sistem Informasi Inventaris &amp; Penjualan', false)
            ->assertSee('Masuk ke Akun Anda')
            ->assertSee('id="loginUsername"', false)
            ->assertSee('id="loginPassword"', false)
            ->assertSee('id="toggleLoginPass"', false);
    }

    public function test_user_initials_and_default_routes_match_design_spec(): void
    {
        $owner = $this->makeUser('Owner', 'H. Hendra Wijaya', 'owner');
        $apoteker = $this->makeUser('Apoteker', 'Apt. Rina Sari, S.Farm', 'apoteker');
        $staff = $this->makeUser('Staff', 'Siti Rahmawati', 'staff');
        $kasir = $this->makeUser('Kasir', 'Budi Santoso', 'kasir');

        $this->assertSame('HW', $owner->initials());
        $this->assertSame('RS', $apoteker->initials());
        $this->assertSame('SR', $staff->initials());
        $this->assertSame('BS', $kasir->initials());

        $this->assertSame('dashboard', $owner->defaultRouteName());
        $this->assertSame('dashboard', $apoteker->defaultRouteName());
        $this->assertSame('barang.index', $staff->defaultRouteName());
        $this->assertSame('kasir.index', $kasir->defaultRouteName());
    }

    public function test_apoteker_sees_full_app_shell_and_all_sidebar_sections(): void
    {
        $apoteker = $this->makeUser('Apoteker', 'Apt. Rina Sari, S.Farm', 'apoteker');

        $response = $this->actingAs($apoteker)->get(route('dashboard'));

        $response->assertOk()
            ->assertSee('id="appShell"', false)
            ->assertSee('id="appSidebar"', false)
            ->assertSee('id="topbarClock"', false)
            ->assertSee('id="sessionTimerBadge"', false)
            ->assertSee('id="changePasswordModal"', false)
            ->assertSee('Operasional &amp; Penjualan', false)
            ->assertSee('Inventaris &amp; Barang Masuk', false)
            ->assertSee('Laporan &amp; Keuangan', false)
            ->assertSee('Administrasi &amp; Pengawasan', false)
            ->assertSee('Kelola Akun &amp; Peran', false)
            ->assertSee('Apt. Rina Sari, S.Farm')
            ->assertSee('RS');
    }

    public function test_owner_sees_only_monitoring_menus_and_cannot_access_kasir(): void
    {
        $owner = $this->makeUser('Owner', 'H. Hendra Wijaya', 'owner');

        $this->actingAs($owner)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Dashboard')
            ->assertSee('Semua Laporan')
            ->assertSee('Riwayat Perubahan')
            ->assertDontSee(route('kasir.index'))
            ->assertDontSee('Kelola Akun &amp; Peran', false);

        $this->actingAs($owner)
            ->get(route('kasir.index'))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('error');
    }

    public function test_staff_sees_inventory_menus_and_cannot_access_dashboard(): void
    {
        $staff = $this->makeUser('Staff', 'Siti Rahmawati', 'staff');

        $this->actingAs($staff)
            ->get(route('barang.index'))
            ->assertOk()
            ->assertSee('Data Obat &amp; Master', false)
            ->assertSee('Barang Masuk &amp; Faktur', false)
            ->assertSee('Stock Opname (3 Bln)')
            ->assertDontSee('Kasir (POS)')
            ->assertDontSee('Pengeluaran &amp; Kas', false);

        $this->actingAs($staff)
            ->get(route('dashboard'))
            ->assertRedirect(route('barang.index'))
            ->assertSessionHas('error');
    }

    public function test_kasir_sees_pos_menus_and_cannot_access_akun(): void
    {
        $kasir = $this->makeUser('Kasir', 'Budi Santoso', 'kasir');

        $this->actingAs($kasir)
            ->get(route('kasir.index'))
            ->assertOk()
            ->assertSee('Kasir (POS)')
            ->assertSee('Riwayat Transaksi')
            ->assertSee('Cek Ketersediaan')
            ->assertDontSee('Inventaris &amp; Barang Masuk', false)
            ->assertDontSee('Kelola Akun &amp; Peran', false);

        $this->actingAs($kasir)
            ->get(route('akun.index'))
            ->assertRedirect(route('kasir.index'))
            ->assertSessionHas('error');
    }

    public function test_inactive_user_is_redirected_to_login(): void
    {
        $inactive = $this->makeUser('Kasir', 'Dewi Lestari', 'staf.lama', false);

        $this->actingAs($inactive)
            ->get(route('kasir.index'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');
    }
}
