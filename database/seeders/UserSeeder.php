<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $password = Hash::make('password123');

        $users = [
            [
                'nama_lengkap' => 'H. Hendra Wijaya',
                'username' => 'owner',
                'email' => 'owner@apotekpalemmara.id',
                'password' => $password,
                'role' => Role::OWNER->value,
                'status' => 'Aktif',
            ],
            [
                'nama_lengkap' => 'Apt. Rina Sari, S.Farm',
                'username' => 'apoteker',
                'email' => 'apoteker@apotekpalemmara.id',
                'password' => $password,
                'role' => Role::APOTEKER->value,
                'status' => 'Aktif',
            ],
            [
                'nama_lengkap' => 'Siti Rahmawati',
                'username' => 'staff',
                'email' => 'staff@apotekpalemmara.id',
                'password' => $password,
                'role' => Role::STAFF->value,
                'status' => 'Aktif',
            ],
            [
                'nama_lengkap' => 'Budi Santoso',
                'username' => 'kasir',
                'email' => 'kasir@apotekpalemmara.id',
                'password' => $password,
                'role' => Role::KASIR->value,
                'status' => 'Aktif',
            ],
            [
                'nama_lengkap' => 'Dewi Lestari',
                'username' => 'staf.lama',
                'email' => 'staf.lama@apotekpalemmara.id',
                'password' => $password,
                'role' => Role::KASIR->value,
                'status' => 'Nonaktif',
            ],
        ];

        foreach ($users as $user) {
            User::updateOrCreate(
                ['username' => $user['username']],
                $user
            );
        }
    }
}
