<?php

namespace Database\Factories;

use App\Models\Kamar;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Kamar>
 */
class KamarFactory extends Factory
{
    protected $model = Kamar::class;

    public function definition(): array
    {
        return [
            'nomor_kamar'     => 'K-' . fake()->unique()->numerify('###'),
            'tipe_kamar'      => fake()->randomElement(['Standar', 'VIP (AC)', 'Deluxe']),
            'fasilitas'       => 'Kasur, lemari pakaian, meja belajar, WiFi',
            'harga_per_bulan' => fake()->randomElement([800000, 1000000, 1500000]),
            'status_kamar'    => 'tersedia',
        ];
    }

    public function terisi(): static
    {
        return $this->state(fn (array $attributes) => [
            'status_kamar' => 'terisi',
        ]);
    }

    public function maintenance(): static
    {
        return $this->state(fn (array $attributes) => [
            'status_kamar' => 'maintenance',
        ]);
    }
}
