<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Baris User::factory() bawaan Laravel dihapus karena
        // kolomnya 'name', sedangkan tabel users versi kita pakai 'nama'.

        $this->call([
            AdminSeeder::class,
            PemilikSeeder::class,
        ]);
    }
}