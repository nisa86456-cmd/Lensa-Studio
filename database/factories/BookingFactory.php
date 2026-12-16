<?php

namespace Database\Factories;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Client;
use App\Models\Package;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Booking>
 */
class BookingFactory extends Factory
{
    /**
     * Jam operasional sesi studio.
     *
     * @var list<string>
     */
    private const SESSION_TIMES = ['09:00', '10:00', '11:00', '13:00', '14:00', '15:00', '16:00'];

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'client_id' => Client::factory(),
            'package_id' => Package::factory(),
            'session_date' => fake()->dateTimeBetween('-2 months', '+2 months'),
            'session_time' => fake()->randomElement(self::SESSION_TIMES),
            'price' => fake()->randomElement([150000, 250000, 500000, 750000, 1250000, 2500000]),
            'status' => fake()->randomElement(BookingStatus::cases()),
            'notes' => fake()->optional()->sentence(),
        ];
    }

    /**
     * Jadwalkan sesi pada hari ini.
     */
    public function today(): static
    {
        return $this->state(fn (array $attributes) => [
            'session_date' => now()->toDateString(),
        ]);
    }

    /**
     * Jadwalkan sesi pada rentang tanggal bulan berjalan.
     */
    public function thisMonth(): static
    {
        return $this->state(fn (array $attributes) => [
            'session_date' => fake()->dateTimeBetween(now()->startOfMonth(), now()),
        ]);
    }

    /**
     * Jadwalkan sesi mendatang dalam dua minggu ke depan.
     */
    public function upcoming(): static
    {
        return $this->state(fn (array $attributes) => [
            'session_date' => fake()->dateTimeBetween('tomorrow', '+14 days'),
            'status' => fake()->randomElement(BookingStatus::active()),
        ]);
    }

    /**
     * Tandai sesi sebagai selesai pada dua bulan terakhir.
     */
    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'session_date' => fake()->dateTimeBetween('-2 months', 'yesterday'),
            'status' => BookingStatus::Completed,
        ]);
    }
}
