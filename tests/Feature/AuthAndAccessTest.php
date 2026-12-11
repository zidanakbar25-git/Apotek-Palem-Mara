<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class AuthAndAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        RateLimiter::clear('owner|127.0.0.1');
        RateLimiter::clear('apoteker|127.0.0.1');
        RateLimiter::clear('staff|127.0.0.1');
        RateLimiter::clear('kasir|127.0.0.1');
    }

    public function test_halaman_login_dapat_dibuka(): void
    {
        $homeResponse = $this->get('/');
        $homeResponse->assertOk();
        $homeResponse->assertSee('Masuk ke Akun Anda');

        $response = $this->get('/login');

        $response->assertOk();
        $response->assertSee('Masuk ke Akun Anda');
        $response->assertSee('Username');
        $response->assertSee('Kata Sandi');
    }

    public function test_keempat_role_dapat_login_dan_mendapat_penanda_berhasil_login(): void
    {
        $accounts = [
            ['username' => 'owner', 'role' => Role::OWNER->value, 'nama' => 'H. Hendra Wijaya', 'route' => '/dashboard'],
            ['username' => 'apoteker', 'role' => Role::APOTEKER->value, 'nama' => 'Apt. Rina Sari, S.Farm', 'route' => '/dashboard'],
            ['username' => 'staff', 'role' => Role::STAFF->value, 'nama' => 'Siti Rahmawati', 'route' => '/data-obat'],
            ['username' => 'kasir', 'role' => Role::KASIR->value, 'nama' => 'Budi Santoso', 'route' => '/kasir'],
        ];

        foreach ($accounts as $account) {
            User::create([
                'nama_lengkap' => $account['nama'],
                'username' => $account['username'],
                'email' => $account['username'].'@apotekpalemmara.id',
                'password' => Hash::make('password123'),
                'role' => $account['role'],
                'status' => 'Aktif',
            ]);

            $loginResponse = $this->post('/login', [
                'username' => $account['username'],
                'password' => 'password123',
            ]);

            $loginResponse->assertRedirect();
            $location = (string) $loginResponse->headers->get('Location');
            $this->assertMatchesRegularExpression('#/s/[a-z0-9]+'.preg_quote($account['route'], '#').'$#', $location);

            $cookie = $this->extractSlotCookie($loginResponse);
            $this->assertNotNull($cookie);

            $pageResponse = $this->withUnencryptedCookie($cookie['name'], $cookie['value'])->get($location);
            $pageResponse->assertOk();
            $pageResponse->assertSee('Berhasil login sebagai');
            $pageResponse->assertSee($account['role']);
            $pageResponse->assertSee($account['nama']);
        }
    }

    public function test_akun_nonaktif_dan_password_salah_ditolak_dengan_pesan_umum(): void
    {
        User::create([
            'nama_lengkap' => 'Dewi Lestari',
            'username' => 'staf.lama',
            'email' => 'staf.lama@apotekpalemmara.id',
            'password' => Hash::make('password123'),
            'role' => Role::KASIR->value,
            'status' => 'Nonaktif',
        ]);

        $inactiveResponse = $this->from('/login')->post('/login', [
            'username' => 'staf.lama',
            'password' => 'password123',
        ]);

        $inactiveResponse->assertRedirect('/login');
        $inactiveResponse->assertSessionHasErrors([
            'username' => 'Username atau kata sandi tidak sesuai, atau akun sedang nonaktif.',
        ]);

        User::create([
            'nama_lengkap' => 'Budi Santoso',
            'username' => 'kasir',
            'email' => 'kasir@apotekpalemmara.id',
            'password' => Hash::make('password123'),
            'role' => Role::KASIR->value,
            'status' => 'Aktif',
        ]);

        $wrongPassResponse = $this->from('/login')->post('/login', [
            'username' => 'kasir',
            'password' => 'salah',
        ]);

        $wrongPassResponse->assertRedirect('/login');
        $wrongPassResponse->assertSessionHasErrors([
            'username' => 'Username atau kata sandi tidak sesuai, atau akun sedang nonaktif.',
        ]);
    }

    public function test_kunci_sementara_setelah_lima_kali_gagal_login(): void
    {
        User::create([
            'nama_lengkap' => 'Budi Santoso',
            'username' => 'kasir',
            'email' => 'kasir@apotekpalemmara.id',
            'password' => Hash::make('password123'),
            'role' => Role::KASIR->value,
            'status' => 'Aktif',
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'username' => 'kasir',
                'password' => 'salah',
            ])->assertRedirect();
        }

        $lockedResponse = $this->from('/login')->post('/login', [
            'username' => 'kasir',
            'password' => 'password123',
        ]);

        $lockedResponse->assertRedirect('/login');
        $lockedResponse->assertSessionHasErrors('username');
    }

    public function test_multi_session_berbeda_per_akun_dapat_login_bersamaan(): void
    {
        User::create([
            'nama_lengkap' => 'H. Hendra Wijaya',
            'username' => 'owner',
            'email' => 'owner@apotekpalemmara.id',
            'password' => Hash::make('password123'),
            'role' => Role::OWNER->value,
            'status' => 'Aktif',
        ]);

        User::create([
            'nama_lengkap' => 'Apt. Rina Sari',
            'username' => 'apoteker1',
            'email' => 'apoteker1@apotekpalemmara.id',
            'password' => Hash::make('password123'),
            'role' => Role::APOTEKER->value,
            'status' => 'Aktif',
        ]);

        User::create([
            'nama_lengkap' => 'Apt. Andi Pratama',
            'username' => 'apoteker2',
            'email' => 'apoteker2@apotekpalemmara.id',
            'password' => Hash::make('password123'),
            'role' => Role::APOTEKER->value,
            'status' => 'Aktif',
        ]);

        $ownerLogin = $this->post('/login', ['username' => 'owner', 'password' => 'password123']);
        $apt1Login = $this->post('/login', ['username' => 'apoteker1', 'password' => 'password123']);
        $apt2Login = $this->post('/login', ['username' => 'apoteker2', 'password' => 'password123']);

        $ownerUrl = (string) $ownerLogin->headers->get('Location');
        $apt1Url = (string) $apt1Login->headers->get('Location');
        $apt2Url = (string) $apt2Login->headers->get('Location');

        $ownerCookie = $this->extractSlotCookie($ownerLogin);
        $apt1Cookie = $this->extractSlotCookie($apt1Login);
        $apt2Cookie = $this->extractSlotCookie($apt2Login);

        $this->assertNotEquals($ownerCookie['name'], $apt1Cookie['name']);
        $this->assertNotEquals($apt1Cookie['name'], $apt2Cookie['name']);

        // Ketiga sesi aktif bersamaan dan menampilkan identitas akun masing-masing
        $this->withUnencryptedCookie($ownerCookie['name'], $ownerCookie['value'])
            ->get($ownerUrl)
            ->assertOk()
            ->assertSee('H. Hendra Wijaya');

        $this->withUnencryptedCookie($apt1Cookie['name'], $apt1Cookie['value'])
            ->get($apt1Url)
            ->assertOk()
            ->assertSee('Apt. Rina Sari');

        $this->withUnencryptedCookie($apt2Cookie['name'], $apt2Cookie['value'])
            ->get($apt2Url)
            ->assertOk()
            ->assertSee('Apt. Andi Pratama');

        // Logout pada Apoteker 1 tidak mengganggu sesi Owner maupun Apoteker 2
        preg_match('#/s/([a-z0-9]+)/#', $apt1Url, $m);
        $apt1Slot = $m[1];

        $this->withUnencryptedCookie($apt1Cookie['name'], $apt1Cookie['value'])
            ->post("/s/{$apt1Slot}/logout")
            ->assertRedirect('/login');

        $this->withUnencryptedCookie($ownerCookie['name'], $ownerCookie['value'])
            ->get($ownerUrl)
            ->assertOk()
            ->assertSee('H. Hendra Wijaya');

        $this->withUnencryptedCookie($apt2Cookie['name'], $apt2Cookie['value'])
            ->get($apt2Url)
            ->assertOk()
            ->assertSee('Apt. Andi Pratama');
    }

    public function test_proteksi_hak_akses_role_mengembalikan_403(): void
    {
        User::create([
            'nama_lengkap' => 'Budi Santoso',
            'username' => 'kasir',
            'email' => 'kasir@apotekpalemmara.id',
            'password' => Hash::make('password123'),
            'role' => Role::KASIR->value,
            'status' => 'Aktif',
        ]);

        User::create([
            'nama_lengkap' => 'H. Hendra Wijaya',
            'username' => 'owner',
            'email' => 'owner@apotekpalemmara.id',
            'password' => Hash::make('password123'),
            'role' => Role::OWNER->value,
            'status' => 'Aktif',
        ]);

        $kasirLogin = $this->post('/login', ['username' => 'kasir', 'password' => 'password123']);
        $kasirCookie = $this->extractSlotCookie($kasirLogin);
        preg_match('#/s/([a-z0-9]+)/#', (string) $kasirLogin->headers->get('Location'), $km);
        $kasirSlot = $km[1];

        $this->withUnencryptedCookie($kasirCookie['name'], $kasirCookie['value'])
            ->get("/s/{$kasirSlot}/kelola-akun")
            ->assertForbidden();

        $this->withUnencryptedCookie($kasirCookie['name'], $kasirCookie['value'])
            ->get("/s/{$kasirSlot}/dashboard")
            ->assertForbidden();

        $ownerLogin = $this->post('/login', ['username' => 'owner', 'password' => 'password123']);
        $ownerCookie = $this->extractSlotCookie($ownerLogin);
        preg_match('#/s/([a-z0-9]+)/#', (string) $ownerLogin->headers->get('Location'), $om);
        $ownerSlot = $om[1];

        $this->withUnencryptedCookie($ownerCookie['name'], $ownerCookie['value'])
            ->get("/s/{$ownerSlot}/kasir")
            ->assertForbidden();

        $this->withUnencryptedCookie($ownerCookie['name'], $ownerCookie['value'])
            ->get("/s/{$ownerSlot}/kelola-akun")
            ->assertForbidden();
    }

    public function test_sesi_berakhir_otomatis_setelah_30_menit_idle(): void
    {
        User::create([
            'nama_lengkap' => 'Apt. Rina Sari',
            'username' => 'apoteker',
            'email' => 'apoteker@apotekpalemmara.id',
            'password' => Hash::make('password123'),
            'role' => Role::APOTEKER->value,
            'status' => 'Aktif',
        ]);

        $login = $this->post('/login', ['username' => 'apoteker', 'password' => 'password123']);
        $url = (string) $login->headers->get('Location');
        $cookie = $this->extractSlotCookie($login);

        // Masih aktif sebelum 30 menit
        $this->travel(20)->minutes();
        $this->withUnencryptedCookie($cookie['name'], $cookie['value'])
            ->get($url)
            ->assertOk();

        // Idle >= 30 menit setelah aktivitas terakhir -> logout otomatis
        $this->travel(31)->minutes();
        $expiredResponse = $this->withUnencryptedCookie($cookie['name'], $cookie['value'])
            ->get($url);

        $expiredResponse->assertRedirect('/login');
        $expiredResponse->assertSessionHas('warn');
    }

    public function test_multi_session_bekerja_dengan_database_session_driver(): void
    {
        config(['session.driver' => 'database']);
        app('session')->forgetDrivers();

        User::create([
            'nama_lengkap' => 'H. Hendra Wijaya',
            'username' => 'owner',
            'email' => 'owner@apotekpalemmara.id',
            'password' => Hash::make('password123'),
            'role' => Role::OWNER->value,
            'status' => 'Aktif',
        ]);

        // Simulasikan GET /login dulu agar guest session sudah ada di tabel sessions (exists = true)
        $this->get('/login')->assertOk();

        $loginResponse = $this->post('/login', [
            'username' => 'owner',
            'password' => 'password123',
        ]);

        $loginResponse->assertRedirect();
        $location = (string) $loginResponse->headers->get('Location');
        $cookie = $this->extractSlotCookie($loginResponse);
        $this->assertNotNull($cookie);

        $pageResponse = $this->withUnencryptedCookie($cookie['name'], $cookie['value'])->get($location);
        $pageResponse->assertOk();
        $pageResponse->assertSee('Berhasil login sebagai');
        $pageResponse->assertSee('Owner');
    }

    /**
     * @return array{name: string, value: string}|null
     */
    private function extractSlotCookie($response): ?array
    {
        foreach ($response->headers->getCookies() as $cookie) {
            if (str_starts_with($cookie->getName(), 'apm_s_')) {
                return [
                    'name' => $cookie->getName(),
                    'value' => (string) $cookie->getValue(),
                ];
            }
        }

        return null;
    }
}
