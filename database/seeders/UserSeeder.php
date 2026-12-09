<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            [
                'nama_lengkap' => 'H. Hendra Wijaya',
                'username' => 'owner',
                'email' => 'owner@apotekpalemmara.id',
                'password' => Hash::make('owner123'),
                'role' => 'Owner',
                'status' => 'Aktif',
            ],
            [
                'nama_lengkap' => 'Apt. Rina Sari, S.Farm',
                'username' => 'apoteker',
                'email' => 'apoteker@apotekpalemmara.id',
                'password' => Hash::make('apt123'),
                'role' => 'Apoteker',
                'status' => 'Aktif',
            ],
            [
                'nama_lengkap' => 'Siti Rahmawati',
                'username' => 'staff',
                'email' => 'staff@apotekpalemmara.id',
                'password' => Hash::make('staff123'),
                'role' => 'Staff',
                'status' => 'Aktif',
            ],
            [
                'nama_lengkap' => 'Budi Santoso',
                'username' => 'kasir',
                'email' => 'kasir@apotekpalemmara.id',
                'password' => Hash::make('kasir123'),
                'role' => 'Kasir',
                'status' => 'Aktif',
            ],
            [
                'nama_lengkap' => 'Dewi Lestari',
                'username' => 'staf.lama',
                'email' => 'staf.lama@apotekpalemmara.id',
                'password' => Hash::make('staf123'),
                'role' => 'Kasir',
                'status' => 'Nonaktif',
            ],
        ];

        foreach ($users as $user) {
            User::create($user);
        }
    }
}
