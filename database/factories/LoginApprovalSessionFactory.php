<?php

namespace Database\Factories;

use App\Enums\LoginApprovalStatus;
use App\Models\LoginApprovalSession;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<LoginApprovalSession>
 */
class LoginApprovalSessionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'token_hash' => hash('sha256', Str::random(64)),
            'status' => LoginApprovalStatus::Pending,
            'ip_address' => fake()->ipv4(),
            'user_agent' => fake()->userAgent(),
            'remember' => false,
            'expires_at' => now()->addMinutes(10),
            'approved_at' => null,
        ];
    }

    /**
     * Sesi persetujuan yang sudah disetujui pengguna.
     */
    public function approved(): static
    {
        return $this->state(fn (): array => [
            'status' => LoginApprovalStatus::Approved,
            'approved_at' => now(),
        ]);
    }

    /**
     * Sesi persetujuan yang sudah kedaluwarsa.
     */
    public function expired(): static
    {
        return $this->state(fn (): array => [
            'status' => LoginApprovalStatus::Expired,
            'expires_at' => now()->subMinute(),
        ]);
    }
}
