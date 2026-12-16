<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Client;
use App\Models\Package;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Tamu diarahkan ke halaman login dari halaman booking.
     */
    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('bookings.index'))->assertRedirect('/login');
        $this->get(route('bookings.create'))->assertRedirect('/login');
    }

    /**
     * Daftar booking hanya menampilkan sesi yang masih aktif.
     */
    public function test_index_displays_active_bookings_only(): void
    {
        $user = User::factory()->create();
        $package = Package::factory()->create();

        $pending = Client::factory()->create(['name' => 'Klien Pending']);
        $confirmed = Client::factory()->create(['name' => 'Klien Terkonfirmasi']);
        $completed = Client::factory()->create(['name' => 'Klien Selesai']);
        $cancelled = Client::factory()->create(['name' => 'Klien Batal']);

        Booking::factory()->for($pending)->for($package)->create(['status' => BookingStatus::Pending]);
        Booking::factory()->for($confirmed)->for($package)->create(['status' => BookingStatus::Confirmed]);
        Booking::factory()->for($completed)->for($package)->create(['status' => BookingStatus::Completed]);
        Booking::factory()->for($cancelled)->for($package)->create(['status' => BookingStatus::Cancelled]);

        $response = $this->actingAs($user)->get(route('bookings.index'));

        $response->assertOk();
        $response->assertSee('Klien Pending');
        $response->assertSee('Klien Terkonfirmasi');
        $response->assertDontSee('Klien Selesai');
        $response->assertDontSee('Klien Batal');
    }

    /**
     * Daftar booking dapat difilter berdasarkan status.
     */
    public function test_index_filters_by_status(): void
    {
        $user = User::factory()->create();
        $package = Package::factory()->create();

        $pending = Client::factory()->create(['name' => 'Klien Pending']);
        $confirmed = Client::factory()->create(['name' => 'Klien Terkonfirmasi']);

        Booking::factory()->for($pending)->for($package)->create(['status' => BookingStatus::Pending]);
        Booking::factory()->for($confirmed)->for($package)->create(['status' => BookingStatus::Confirmed]);

        $response = $this->actingAs($user)->get(route('bookings.index', ['status' => BookingStatus::Pending->value]));

        $response->assertSee('Klien Pending');
        $response->assertDontSee('Klien Terkonfirmasi');
    }

    /**
     * Daftar booking dapat dicari berdasarkan nama klien.
     */
    public function test_index_searches_by_client_name(): void
    {
        $user = User::factory()->create();
        $package = Package::factory()->create();

        $rina = Client::factory()->create(['name' => 'Rina Kartika']);
        $bagas = Client::factory()->create(['name' => 'Bagas Pratama']);

        Booking::factory()->for($rina)->for($package)->create(['status' => BookingStatus::Pending]);
        Booking::factory()->for($bagas)->for($package)->create(['status' => BookingStatus::Pending]);

        $response = $this->actingAs($user)->get(route('bookings.index', ['search' => 'Rina']));

        $response->assertSee('Rina Kartika');
        $response->assertDontSee('Bagas Pratama');
    }

    /**
     * Riwayat booking hanya menampilkan sesi yang selesai atau dibatalkan.
     */
    public function test_history_displays_completed_and_cancelled_bookings(): void
    {
        $user = User::factory()->create();
        $package = Package::factory()->create();

        $completed = Client::factory()->create(['name' => 'Klien Selesai']);
        $cancelled = Client::factory()->create(['name' => 'Klien Batal']);
        $pending = Client::factory()->create(['name' => 'Klien Pending']);

        Booking::factory()->for($completed)->for($package)->create(['status' => BookingStatus::Completed]);
        Booking::factory()->for($cancelled)->for($package)->create(['status' => BookingStatus::Cancelled]);
        Booking::factory()->for($pending)->for($package)->create(['status' => BookingStatus::Pending]);

        $response = $this->actingAs($user)->get(route('bookings.history'));

        $response->assertOk();
        $response->assertSee('Klien Selesai');
        $response->assertSee('Klien Batal');
        $response->assertDontSee('Klien Pending');
    }

    /**
     * Formulir booking baru hanya menawarkan klien terdaftar dan paket aktif.
     */
    public function test_create_form_lists_active_clients_and_packages(): void
    {
        $user = User::factory()->create();

        $client = Client::factory()->create(['name' => 'Klien Terdaftar']);
        $activePackage = Package::factory()->create(['name' => 'Paket Aktif']);
        $inactivePackage = Package::factory()->inactive()->create(['name' => 'Paket Nonaktif']);

        $response = $this->actingAs($user)->get(route('bookings.create'));

        $response->assertOk();
        $response->assertViewIs('bookings.create');
        $response->assertSee('Klien Terdaftar');
        $response->assertSee('Paket Aktif');
        $response->assertDontSee('Paket Nonaktif');
    }

    /**
     * Booking baru dapat disimpan dengan data yang valid.
     */
    public function test_store_creates_booking_with_valid_data(): void
    {
        $user = User::factory()->create();
        $client = Client::factory()->create();
        $package = Package::factory()->create(['price' => 500000]);

        $response = $this->actingAs($user)->post(route('bookings.store'), [
            'client_id' => $client->id,
            'package_id' => $package->id,
            'session_date' => now()->addDays(3)->toDateString(),
            'session_time' => '10:00',
            'price' => 500000,
            'status' => BookingStatus::Pending->value,
            'notes' => 'Sesi outdoor pagi.',
        ]);

        $response->assertRedirect(route('bookings.index'));
        $response->assertSessionHas('status');
        $this->assertDatabaseHas('bookings', [
            'client_id' => $client->id,
            'package_id' => $package->id,
            'price' => 500000,
            'status' => BookingStatus::Pending->value,
        ]);
    }

    /**
     * Booking tidak tersimpan bila klien tidak valid.
     */
    public function test_store_fails_with_invalid_client(): void
    {
        $user = User::factory()->create();
        $package = Package::factory()->create();

        $response = $this->actingAs($user)->post(route('bookings.store'), [
            'client_id' => 999999,
            'package_id' => $package->id,
            'session_date' => now()->addDays(3)->toDateString(),
            'session_time' => '10:00',
            'price' => 500000,
            'status' => BookingStatus::Pending->value,
            'notes' => null,
        ]);

        $response->assertSessionHasErrors('client_id');
        $this->assertDatabaseCount('bookings', 0);
    }

    /**
     * Booking dapat diperbarui dengan data yang valid.
     */
    public function test_update_modifies_booking(): void
    {
        $user = User::factory()->create();
        $booking = Booking::factory()->create(['price' => 500000]);
        $newClient = Client::factory()->create();

        $response = $this->actingAs($user)->put(route('bookings.update', $booking), [
            'client_id' => $newClient->id,
            'package_id' => $booking->package_id,
            'session_date' => now()->addWeek()->toDateString(),
            'session_time' => '14:00',
            'price' => 300000,
            'status' => BookingStatus::Confirmed->value,
            'notes' => null,
        ]);

        $response->assertRedirect(route('bookings.index'));
        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'client_id' => $newClient->id,
            'price' => 300000,
        ]);
    }

    /**
     * Status booking dapat diubah melalui aksi cepat.
     */
    public function test_update_status_confirms_pending_booking(): void
    {
        $user = User::factory()->create();
        $booking = Booking::factory()->create(['status' => BookingStatus::Pending]);

        $response = $this->actingAs($user)->patch(route('bookings.status', $booking), [
            'status' => BookingStatus::Confirmed->value,
        ]);

        $response->assertRedirect(route('bookings.index'));
        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'status' => BookingStatus::Confirmed->value,
        ]);
    }

    /**
     * Menghapus booking sekaligus menghapus riwayat pembayarannya.
     */
    public function test_delete_removes_booking_and_its_payments(): void
    {
        $user = User::factory()->create();
        $booking = Booking::factory()->create();
        $payment = Payment::factory()->for($booking)->create();

        $response = $this->actingAs($user)->delete(route('bookings.destroy', $booking));

        $response->assertRedirect(route('bookings.index'));
        $this->assertDatabaseMissing('bookings', ['id' => $booking->id]);
        $this->assertDatabaseMissing('payments', ['id' => $payment->id]);
    }
}
