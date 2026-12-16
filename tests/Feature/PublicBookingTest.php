<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Client;
use App\Models\Package;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicBookingTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Halaman muka menampilkan paket aktif saja.
     */
    public function test_home_displays_active_packages_only(): void
    {
        $active = Package::factory()->create(['name' => 'Paket Prewedding']);
        $inactive = Package::factory()->inactive()->create(['name' => 'Paket Lama']);

        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertViewIs('welcome');
        $response->assertSee('Paket Prewedding');
        $response->assertDontSee('Paket Lama');
    }

    /**
     * Formulir pemesanan menampilkan paket aktif saja.
     */
    public function test_booking_form_lists_active_packages_only(): void
    {
        $active = Package::factory()->create(['name' => 'Paket Wisuda']);
        $inactive = Package::factory()->inactive()->create(['name' => 'Paket Lama']);

        $response = $this->get(route('booking.create'));

        $response->assertOk();
        $response->assertViewIs('booking.create');
        $response->assertSee('Paket Wisuda');
        $response->assertDontSee('Paket Lama');
    }

    /**
     * Halaman syarat dan ketentuan dapat diakses publik.
     */
    public function test_terms_page_can_be_viewed(): void
    {
        $response = $this->get(route('terms'));

        $response->assertOk();
        $response->assertViewIs('terms');
        $response->assertSee('Term of Condition');
        $response->assertSee('Syarat &amp; Ketentuan', false);
    }

    /**
     * Formulir booking menautkan syarat dan meminta persetujuan.
     */
    public function test_booking_form_links_to_terms_and_has_agreement_input(): void
    {
        $response = $this->get(route('booking.create'));

        $response->assertOk();
        $response->assertSee(route('terms'), false);
        $response->assertSee('name="terms_agreed"', false);
        $response->assertSee('Syarat &amp; Ketentuan (Term of Condition)', false);
    }

    /**
     * Pelanggan tanpa akun dapat mengirim permintaan sesi.
     */
    public function test_guest_can_submit_booking_request(): void
    {
        $package = Package::factory()->create(['price' => 750000]);

        $response = $this->post(route('booking.store'), [
            'name' => 'Rina Kartika',
            'phone' => '081234567890',
            'email' => 'rina@email.com',
            'package_id' => $package->id,
            'session_date' => now()->addDays(5)->toDateString(),
            'session_time' => '10:00',
            'notes' => 'Sesi outdoor di taman.',
            'terms_agreed' => '1',
        ]);

        $response->assertRedirect(route('booking.success'));

        $client = Client::query()->withPhone('081234567890')->first();

        $this->assertNotNull($client);
        $this->assertSame('Rina Kartika', $client->name);

        $booking = Booking::query()->where('client_id', $client->id)->first();

        $this->assertNotNull($booking);
        $this->assertSame($package->id, $booking->package_id);
        $this->assertSame(750000, $booking->price);
        $this->assertSame(BookingStatus::Pending, $booking->status);
    }

    /**
     * Nomor telepon yang sama memakai ulang profil klien lama.
     */
    public function test_existing_phone_reuses_client_profile(): void
    {
        $package = Package::factory()->create();
        $client = Client::factory()->create([
            'name' => 'Rina Kartika',
            'phone' => '081234567890',
        ]);

        $this->post(route('booking.store'), [
            'name' => 'Rina Kartika',
            'phone' => '081234567890',
            'email' => null,
            'package_id' => $package->id,
            'session_date' => now()->addDays(5)->toDateString(),
            'session_time' => '10:00',
            'notes' => null,
            'terms_agreed' => '1',
        ]);

        $this->assertSame(1, Client::query()->count());
        $this->assertSame(1, $client->bookings()->count());
    }

    /**
     * Pemesanan ditolak bila syarat dan ketentuan tidak disetujui.
     */
    public function test_booking_requires_terms_agreement(): void
    {
        $package = Package::factory()->create();

        $response = $this->post(route('booking.store'), [
            'name' => 'Rina Kartika',
            'phone' => '081234567890',
            'email' => null,
            'package_id' => $package->id,
            'session_date' => now()->addDays(5)->toDateString(),
            'session_time' => '10:00',
            'notes' => null,
        ]);

        $response->assertSessionHasErrors('terms_agreed', 'Anda harus menyetujui Syarat & Ketentuan sebelum memesan.');
        $this->assertDatabaseCount('clients', 0);
        $this->assertDatabaseCount('bookings', 0);
    }

    /**
     * Permintaan sesi di tanggal lampau ditolak validasinya.
     */
    public function test_booking_rejects_past_session_date(): void
    {
        $package = Package::factory()->create();

        $response = $this->post(route('booking.store'), [
            'name' => 'Rina Kartika',
            'phone' => '081234567890',
            'email' => null,
            'package_id' => $package->id,
            'session_date' => now()->subDay()->toDateString(),
            'session_time' => '10:00',
            'notes' => null,
            'terms_agreed' => '1',
        ]);

        $response->assertSessionHasErrors('session_date');
        $this->assertDatabaseCount('bookings', 0);
    }

    /**
     * Paket nonaktif tidak dapat dipesan dari formulir publik.
     */
    public function test_booking_rejects_inactive_package(): void
    {
        $package = Package::factory()->inactive()->create();

        $response = $this->post(route('booking.store'), [
            'name' => 'Rina Kartika',
            'phone' => '081234567890',
            'email' => null,
            'package_id' => $package->id,
            'session_date' => now()->addDays(5)->toDateString(),
            'session_time' => '10:00',
            'notes' => null,
            'terms_agreed' => '1',
        ]);

        $response->assertSessionHasErrors('package_id');
        $this->assertDatabaseCount('bookings', 0);
    }

    /**
     * Halaman sukses menampilkan ringkasan permintaan sesi.
     */
    public function test_success_page_shows_booking_summary(): void
    {
        $package = Package::factory()->create(['name' => 'Paket Wisuda']);

        $response = $this->post(route('booking.store'), [
            'name' => 'Rina Kartika',
            'phone' => '081234567890',
            'email' => null,
            'package_id' => $package->id,
            'session_date' => now()->addDays(5)->toDateString(),
            'session_time' => '10:00',
            'notes' => null,
            'terms_agreed' => '1',
        ]);

        $response = $this->get(route('booking.success'));

        $response->assertOk();
        $response->assertViewIs('booking.success');
        $response->assertSee(route('booking.success.terms'), false);
        $response->assertDontSee('Rina Kartika');

        $response = $this->post(route('booking.success.terms'), [
            'terms_agreed' => '1',
        ]);

        $response->assertRedirect(route('booking.success'));

        $response = $this->get(route('booking.success'));

        $response->assertOk();
        $response->assertViewIs('booking.success');
        $response->assertSee('Rina Kartika');
        $response->assertSee('Paket Wisuda');
    }

    public function test_success_page_rejects_terms_confirmation_without_agreement(): void
    {
        $package = Package::factory()->create(['name' => 'Paket Wisuda']);

        $this->post(route('booking.store'), [
            'name' => 'Rina Kartika',
            'phone' => '081234567890',
            'email' => null,
            'package_id' => $package->id,
            'session_date' => now()->addDays(5)->toDateString(),
            'session_time' => '10:00',
            'notes' => null,
            'terms_agreed' => '1',
        ]);

        $response = $this->post(route('booking.success.terms'), []);

        $response->assertSessionHasErrors('terms_agreed', 'Anda harus menyetujui Syarat & Ketentuan sebelum melihat instruksi pembayaran.');

        $response = $this->get(route('booking.success'));

        $response->assertOk();
        $response->assertDontSee('Rina Kartika');
    }

    public function test_success_page_without_submission_redirects_to_form(): void
    {
        $this->get(route('booking.success'))->assertRedirect(route('booking.create'));
    }

    public function test_success_terms_confirmation_without_booking_redirects_to_form(): void
    {
        $this->post(route('booking.success.terms'), [
            'terms_agreed' => '1',
        ])->assertRedirect(route('booking.create'));
    }
}
