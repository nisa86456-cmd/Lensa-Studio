<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'booking_id' => Booking::factory(),
            'amount' => fake()->randomElement([150000, 250000, 500000, 750000]),
            'method' => fake()->randomElement(PaymentMethod::cases()),
            'status' => PaymentStatus::Pending,
            'paid_at' => null,
            'notes' => fake()->optional()->sentence(),
        ];
    }

    /**
     * Tandai pembayaran sudah dikonfirmasi pada waktu tertentu.
     */
    public function confirmed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => PaymentStatus::Confirmed,
            'paid_at' => now(),
        ]);
    }

    /**
     * Tolak pembayaran.
     */
    public function rejected(): static
    {
        return $this->state(fn (array $attributes) => ['status' => PaymentStatus::Rejected]);
    }
}
