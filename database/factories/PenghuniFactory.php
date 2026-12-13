<?php

namespace Database\Factories;

use App\Models\Penghuni;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class PenghuniFactory extends Factory
{
    protected $model = Penghuni::class;

    public function definition(): array
    {
        return [
            'user_id'        => User::factory()->create(['role' => 'penghuni'])->id,
            'nama_lengkap'   => $this->faker->name(),
            'nik'            => $this->faker->unique()->numerify('################'),
            'no_hp'          => '08' . $this->faker->numerify('##########'),
            'alamat_asal'    => $this->faker->address(),
            'kontak_darurat' => $this->faker->phoneNumber(),
        ];
    }
}
