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
                'name' => 'H. Hendra Wijaya',
                'username' => 'owner',
                'email' => 'owner@apotekpalemmara.id',
                'password' => Hash::make('owner123'),
                'role' => 'Owner',
                'is_active' => true,
            ],
            [
                'name' => 'Apt. Rina Sari, S.Farm',
                'username' => 'apoteker',
                'email' => 'apoteker@apotekpalemmara.id',
                'password' => Hash::make('apt123'),
                'role' => 'Apoteker',
                'is_active' => true,
            ],
            [
                'name' => 'Siti Rahmawati',
                'username' => 'staff',
                'email' => 'staff@apotekpalemmara.id',
                'password' => Hash::make('staff123'),
                'role' => 'Staff',
                'is_active' => true,
            ],
            [
                'name' => 'Budi Santoso',
                'username' => 'kasir',
                'email' => 'kasir@apotekpalemmara.id',
                'password' => Hash::make('kasir123'),
                'role' => 'Kasir',
                'is_active' => true,
            ],
            [
                'name' => 'Dewi Lestari',
                'username' => 'staf.lama',
                'email' => 'staf.lama@apotekpalemmara.id',
                'password' => Hash::make('staf123'),
                'role' => 'Kasir',
                'is_active' => false,
            ],
        ];

        foreach ($users as $user) {
            User::create($user);
        }
    }
}
