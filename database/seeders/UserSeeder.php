<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'mahasiswa@example.test'],
            [
                'name' => 'Mahasiswa Praktikum',
                'password' => Hash::make('LatihanWeb123!'),
                'role' => 'admin',
            ]
        );

        User::updateOrCreate(
            ['email' => 'pembaca@example.test'],
            [
                'name' => 'Pembaca Uji',
                'password' => Hash::make('BacaWeb123!'),
                'role' => 'pembaca',
            ]
        );
    }
}

