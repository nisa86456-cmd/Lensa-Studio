<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Package;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Tamu diarahkan ke halaman login dari halaman laporan.
     */
    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('reports.index'))->assertRedirect('/login');
    }

    /**
     * Laporan menampilkan ringkasan bulan berjalan secara default.
     */
    public function test_report_shows_current_month_summary_by_default(): void
    {
        $user = User::factory()->create();
        $package = Package::factory()->create();

        Booking::factory()->for($package)->create([
            'status' => BookingStatus::Completed,
            'price' => 500000,
            'session_date' => now()->startOfMonth()->addDays(3)->toDateString(),
        ]);
        Booking::factory()->for($package)->create([
            'status' => BookingStatus::Completed,
            'session_date' => now()->subMonth()->startOfMonth()->addDays(3)->toDateString(),
        ]);

        $response = $this->actingAs($user)->get(route('reports.index'));

        $response->assertOk();
        $response->assertViewIs('reports.index');
        $response->assertViewHas('bookingsCount', 1);
        $response->assertViewHas('month', fn ($month) => $month->isCurrentMonth());
    }

    /**
     * Laporan dapat difilter ke bulan yang dipilih.
     */
    public function test_report_filters_by_selected_month(): void
    {
        $user = User::factory()->create();
        $package = Package::factory()->create();
        $lastMonth = now()->subMonth()->startOfMonth();

        Booking::factory()->for($package)->create([
            'status' => BookingStatus::Completed,
            'session_date' => $lastMonth->copy()->addDays(5)->toDateString(),
        ]);
        Booking::factory()->for($package)->create([
            'status' => BookingStatus::Completed,
            'session_date' => now()->startOfMonth()->addDays(5)->toDateString(),
        ]);

        $response = $this->actingAs($user)->get(route('reports.index', ['month' => $lastMonth->format('Y-m')]));

        $response->assertOk();
        $response->assertViewHas('bookingsCount', 1);
        $response->assertViewHas('month', fn ($month) => $month->isSameMonth($lastMonth));
    }

    /**
     * Parameter bulan yang tidak valid jatuh kembali ke bulan berjalan.
     */
    public function test_invalid_month_falls_back_to_current_month(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('reports.index', ['month' => 'bukan-bulan']));

        $response->assertOk();
        $response->assertViewHas('month', fn ($month) => $month->isCurrentMonth());
    }

    /**
     * Pendapatan laporan hanya menghitung pembayaran terkonfirmasi.
     */
    public function test_revenue_only_counts_confirmed_payments(): void
    {
        $user = User::factory()->create();
        $package = Package::factory()->create();

        $booking = Booking::factory()->for($package)->create([
            'status' => BookingStatus::Completed,
            'session_date' => now()->startOfMonth()->addDays(3)->toDateString(),
        ]);

        Payment::factory()->confirmed()->for($booking)->create(['amount' => 300000]);
        Payment::factory()->for($booking)->create(['amount' => 500000]);
        Payment::factory()->rejected()->for($booking)->create(['amount' => 700000]);

        $response = $this->actingAs($user)->get(route('reports.index'));

        $response->assertViewHas('revenue', 300000);
    }
}
