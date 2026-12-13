<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class PemilikSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('PEMILIK_EMAIL', 'pemilik@koskos.com');
        $nama = env('PEMILIK_NAMA', 'Pemilik Kos');
        $password = env('PEMILIK_PASSWORD', Str::random(12));

        $pemilik = User::updateOrCreate(
            ['email' => $email],
            [
                'nama'                  => $nama,
                'password'              => Hash::make($password),
                'role'                  => 'pemilik',
                'is_active'             => true,
                'force_change_password' => true,
            ]
        );

        if ($this->command) {
            $this->command->info("=== Akun Pemilik Kos Dibuat/Diperbarui ===");
            $this->command->info("Email: {$pemilik->email}");
            $this->command->info("Password Sementara: {$password}");
            $this->command->warn("Akun ini diwajibkan mengganti password saat pertama kali login (force_change_password = true).");
            $this->command->info("=========================================");
        }
    }
}
