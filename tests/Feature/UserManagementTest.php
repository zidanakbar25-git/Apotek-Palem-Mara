<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        RateLimiter::clear('apoteker|127.0.0.1');
        RateLimiter::clear('kasir|127.0.0.1');
        RateLimiter::clear('kasir2|127.0.0.1');
    }

    public function test_halaman_daftar_akun_dapat_dibuka_dan_difilter_oleh_apoteker(): void
    {
        $apoteker = $this->createUser('apoteker', Role::APOTEKER, 'Apt. Rina Sari');
        $kasir = $this->createUser('kasir', Role::KASIR, 'Budi Santoso');
        $nonaktif = $this->createUser('staf.lama', Role::STAFF, 'Dewi Lestari', 'Nonaktif');

        [$slot, $cookie] = $this->loginAs($apoteker);

        $response = $this->withUnencryptedCookie($cookie['name'], $cookie['value'])
            ->get("/s/{$slot}/kelola-akun");

        $response->assertOk();
        $response->assertSee('Daftar Akun Petugas');
        $response->assertSee($apoteker->nama_lengkap);
        $response->assertSee($kasir->nama_lengkap);
        $response->assertSee($nonaktif->nama_lengkap);

        $filtered = $this->withUnencryptedCookie($cookie['name'], $cookie['value'])
            ->get("/s/{$slot}/kelola-akun?role=Kasir&status=Aktif");

        $filtered->assertOk();
        $filtered->assertSee($kasir->nama_lengkap);
        $filtered->assertDontSee($nonaktif->nama_lengkap);
    }

    public function test_peran_selain_apoteker_ditolak_403_untuk_semua_aksi_kelola_akun(): void
    {
        $target = $this->createUser('target.kasir', Role::KASIR, 'Target Kasir');
        $nonApotekerRoles = [
            ['username' => 'owner', 'role' => Role::OWNER],
            ['username' => 'staff', 'role' => Role::STAFF],
            ['username' => 'kasir', 'role' => Role::KASIR],
        ];

        foreach ($nonApotekerRoles as $item) {
            $user = $this->createUser($item['username'], $item['role'], 'Petugas '.$item['username']);
            [$slot, $cookie] = $this->loginAs($user);

            $this->withUnencryptedCookie($cookie['name'], $cookie['value'])
                ->get("/s/{$slot}/kelola-akun")
                ->assertForbidden();

            $this->withUnencryptedCookie($cookie['name'], $cookie['value'])
                ->post("/s/{$slot}/kelola-akun", [
                    'nama_lengkap' => 'Baru',
                    'username' => 'baru_user',
                    'role' => Role::KASIR->value,
                    'password' => 'password123',
                    'password_confirmation' => 'password123',
                ])
                ->assertForbidden();

            $this->withUnencryptedCookie($cookie['name'], $cookie['value'])
                ->patch("/s/{$slot}/kelola-akun/{$target->id_user}/toggle-status")
                ->assertForbidden();
        }
    }

    public function test_apoteker_dapat_menambah_akun_dan_username_duplikat_ditolak(): void
    {
        $apoteker = $this->createUser('apoteker', Role::APOTEKER, 'Apt. Rina Sari');
        [$slot, $cookie] = $this->loginAs($apoteker);

        $createResponse = $this->withUnencryptedCookie($cookie['name'], $cookie['value'])
            ->post("/s/{$slot}/kelola-akun", [
                'nama_lengkap' => 'Rudi Hartono',
                'username' => 'kasir2',
                'email' => 'kasir2@apotekpalemmara.id',
                'role' => Role::KASIR->value,
                'password' => 'rahasia123',
                'password_confirmation' => 'rahasia123',
            ]);

        $createResponse->assertRedirect("/s/{$slot}/kelola-akun");
        $createResponse->assertSessionHas('success');

        $created = User::query()->where('username', 'kasir2')->first();
        $this->assertNotNull($created);
        $this->assertSame('Aktif', $created->status);
        $this->assertSame(Role::KASIR->value, $created->role);
        $this->assertTrue(Hash::check('rahasia123', $created->password));

        $duplicateResponse = $this->withUnencryptedCookie($cookie['name'], $cookie['value'])
            ->from("/s/{$slot}/kelola-akun")
            ->post("/s/{$slot}/kelola-akun", [
                'nama_lengkap' => 'Duplikat',
                'username' => 'kasir2',
                'role' => Role::STAFF->value,
                'password' => 'rahasia123',
                'password_confirmation' => 'rahasia123',
            ]);

        $duplicateResponse->assertRedirect("/s/{$slot}/kelola-akun");
        $duplicateResponse->assertSessionHasErrors('username');
    }

    public function test_apoteker_dapat_mengedit_nama_dan_peran_akun(): void
    {
        $apoteker = $this->createUser('apoteker', Role::APOTEKER, 'Apt. Rina Sari');
        $staff = $this->createUser('staff1', Role::STAFF, 'Siti Lama');
        [$slot, $cookie] = $this->loginAs($apoteker);

        $updateResponse = $this->withUnencryptedCookie($cookie['name'], $cookie['value'])
            ->put("/s/{$slot}/kelola-akun/{$staff->id_user}", [
                'nama_lengkap' => 'Siti Baru',
                'username' => 'staff1',
                'email' => 'siti.baru@apotekpalemmara.id',
                'role' => Role::KASIR->value,
            ]);

        $updateResponse->assertRedirect("/s/{$slot}/kelola-akun");
        $updateResponse->assertSessionHas('success');

        $staff->refresh();
        $this->assertSame('Siti Baru', $staff->nama_lengkap);
        $this->assertSame(Role::KASIR->value, $staff->role);
    }

    public function test_apoteker_dapat_toggle_nonaktif_dan_aktif_akun_serta_tidak_bisa_nonaktifkan_diri_sendiri(): void
    {
        $apoteker = $this->createUser('apoteker', Role::APOTEKER, 'Apt. Rina Sari');
        $kasir = $this->createUser('kasir', Role::KASIR, 'Budi Santoso');
        [$slot, $cookie] = $this->loginAs($apoteker);

        // Nonaktifkan akun kasir
        $this->withUnencryptedCookie($cookie['name'], $cookie['value'])
            ->patch("/s/{$slot}/kelola-akun/{$kasir->id_user}/toggle-status")
            ->assertRedirect("/s/{$slot}/kelola-akun");

        $kasir->refresh();
        $this->assertSame('Nonaktif', $kasir->status);

        // Akun yang dinonaktifkan tidak bisa login
        $this->from('/login')->post('/login', [
            'username' => 'kasir',
            'password' => 'password123',
        ])->assertSessionHasErrors('username');

        // Aktifkan kembali akun kasir
        $this->withUnencryptedCookie($cookie['name'], $cookie['value'])
            ->patch("/s/{$slot}/kelola-akun/{$kasir->id_user}/toggle-status")
            ->assertRedirect("/s/{$slot}/kelola-akun");

        $kasir->refresh();
        $this->assertSame('Aktif', $kasir->status);

        // Tidak boleh menonaktifkan akun sendiri
        $selfToggle = $this->withUnencryptedCookie($cookie['name'], $cookie['value'])
            ->patch("/s/{$slot}/kelola-akun/{$apoteker->id_user}/toggle-status");

        $selfToggle->assertRedirect("/s/{$slot}/kelola-akun");
        $selfToggle->assertSessionHas('error');
        $apoteker->refresh();
        $this->assertSame('Aktif', $apoteker->status);
    }

    public function test_apoteker_dapat_mereset_kata_sandi_akun(): void
    {
        $apoteker = $this->createUser('apoteker', Role::APOTEKER, 'Apt. Rina Sari');
        $kasir = $this->createUser('kasir', Role::KASIR, 'Budi Santoso');
        [$slot, $cookie] = $this->loginAs($apoteker);

        $resetResponse = $this->withUnencryptedCookie($cookie['name'], $cookie['value'])
            ->put("/s/{$slot}/kelola-akun/{$kasir->id_user}/reset-password", [
                'password' => 'baru999',
                'password_confirmation' => 'baru999',
            ]);

        $resetResponse->assertRedirect("/s/{$slot}/kelola-akun");
        $resetResponse->assertSessionHas('success');

        $kasir->refresh();
        $this->assertTrue(Hash::check('baru999', $kasir->password));

        // Akun bisa login dengan password baru
        $loginNewPass = $this->post('/login', [
            'username' => 'kasir',
            'password' => 'baru999',
        ]);
        $loginNewPass->assertRedirect();
    }

    private function createUser(string $username, Role $role, string $nama, string $status = 'Aktif'): User
    {
        return User::create([
            'nama_lengkap' => $nama,
            'username' => $username,
            'email' => $username.'@apotekpalemmara.id',
            'password' => Hash::make('password123'),
            'role' => $role->value,
            'status' => $status,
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
