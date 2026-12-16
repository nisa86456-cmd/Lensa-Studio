<?php

namespace Database\Factories;

use App\Models\Package;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Package>
 */
class PackageFactory extends Factory
{
    /**
     * Nama paket foto yang umum tersedia di studio.
     *
     * @var list<string>
     */
    private const PACKAGES = [
        'Paket Prewedding',
        'Paket Wisuda',
        'Paket Keluarga',
        'Foto Produk UMKM',
        'Pas Foto & Dokumen',
        'Paket Personal Branding',
    ];

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->randomElement(self::PACKAGES),
            'description' => fake()->sentence(8),
            'price' => fake()->randomElement([150000, 250000, 500000, 750000, 1250000, 2500000]),
            'duration_minutes' => fake()->randomElement([60, 90, 120, 180, 240]),
            'is_active' => true,
        ];
    }

    /**
     * Nonaktifkan paket sehingga tidak ditawarkan untuk booking baru.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => ['is_active' => false]);
    }
}
