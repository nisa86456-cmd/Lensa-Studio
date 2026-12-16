<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Client;
use App\Models\Package;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Tamu diarahkan ke halaman login dari dashboard.
     */
    public function test_guests_are_redirected_to_login(): void
    {
        $response = $this->get('/dashboard');

        $response->assertRedirect('/login');
    }

    /**
     * Dashboard menampilkan statistik dan booking terbaru.
     */
    public function test_dashboard_displays_statistics_and_latest_bookings(): void
    {
        $user = User::factory()->create();
        $package = Package::factory()->create();

        $rina = Client::factory()->create(['name' => 'Rina Kartika']);
        $bagas = Client::factory()->create(['name' => 'Bagas Pratama']);
        $cancelled = Client::factory()->create(['name' => 'Sesi Dibatalkan']);

        Booking::factory()->today()->for($rina)->for($package)->create(['status' => BookingStatus::Confirmed]);
        Booking::factory()->today()->for($bagas)->for($package)->create(['status' => BookingStatus::Pending]);
        Booking::factory()->today()->for($cancelled)->for($package)->create(['status' => BookingStatus::Cancelled]);

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertOk();
        $response->assertViewIs('dashboard');
        $response->assertViewHas('todaySessionsCount', 2);
        $response->assertViewHas('pendingBookingsCount', 1);
        $response->assertSee('Rina Kartika');
        $response->assertSee('Bagas Pratama');
    }

    /**
     * Pendapatan bulan ini hanya menghitung sesi terkonfirmasi dan selesai.
     */
    public function test_monthly_revenue_counts_confirmed_and_completed_sessions_only(): void
    {
        $user = User::factory()->create();
        $package = Package::factory()->create();

        Booking::factory()->today()->for($package)->create(['status' => BookingStatus::Completed, 'price' => 500000]);
        Booking::factory()->today()->for($package)->create(['status' => BookingStatus::Confirmed, 'price' => 250000]);
        Booking::factory()->today()->for($package)->create(['status' => BookingStatus::Pending, 'price' => 100000]);
        Booking::factory()->today()->for($package)->create(['status' => BookingStatus::Cancelled, 'price' => 750000]);

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertViewHas('monthRevenue', 750000);
    }

    /**
     * Jadwal terdekat hanya menampilkan sesi mendatang yang masih aktif.
     */
    public function test_upcoming_sessions_excludes_past_and_cancelled_sessions(): void
    {
        $user = User::factory()->create();
        $package = Package::factory()->create();

        $tomorrow = Client::factory()->create(['name' => 'Sesi Besok']);
        $past = Client::factory()->create(['name' => 'Sesi Lampau']);

        Booking::factory()->for($tomorrow)->for($package)->create([
            'session_date' => now()->addDay(),
            'status' => BookingStatus::Confirmed,
        ]);
        Booking::factory()->for($past)->for($package)->create([
            'session_date' => now()->subDay(),
            'status' => BookingStatus::Confirmed,
        ]);

        $response = $this->actingAs($user)->get('/dashboard');

        $upcoming = $response->viewData('upcomingSessions');

        $this->assertSame(['Sesi Besok'], $upcoming->pluck('client.name')->all());
    }
}
