<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        User::create([
            'nama'      => 'Admin Kos',
            'email'     => 'admin@koskos.com',
            'password'  => Hash::make('admin'),
            'role'      => 'admin',
            'is_active' => true,
        ]);
    }
}