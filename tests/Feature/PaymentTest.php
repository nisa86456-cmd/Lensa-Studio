<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\Client;
use App\Models\Package;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Tamu diarahkan ke halaman login dari halaman pembayaran.
     */
    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('payments.index'))->assertRedirect('/login');
    }

    /**
     * Halaman pembayaran menampilkan tab menunggu secara default.
     */
    public function test_index_defaults_to_pending_payments(): void
    {
        $user = User::factory()->create();
        $package = Package::factory()->create();

        $pending = Payment::factory()->for(Booking::factory()->for(Client::factory()->state(['name' => 'Bayu Menunggu']))->for($package))->create();
        Payment::factory()->confirmed()->for(Booking::factory()->for(Client::factory()->state(['name' => 'Citra Lunas']))->for($package))->create();
        Payment::factory()->rejected()->for(Booking::factory()->for(Client::factory()->state(['name' => 'Dodi Ditolak']))->for($package))->create();

        $response = $this->actingAs($user)->get(route('payments.index'));

        $response->assertOk();
        $response->assertViewIs('payments.index');
        $response->assertSee('Bayu Menunggu');
        $response->assertSee(route('terms'), false);
        $response->assertSee('name="terms_agreed"', false);

        $this->assertSame([$pending->id], $response->viewData('payments')->pluck('id')->all());
    }

    /**
     * Tab semua menampilkan seluruh pembayaran tanpa filter status.
     */
    public function test_all_tab_lists_every_payment(): void
    {
        $user = User::factory()->create();
        $package = Package::factory()->create();

        Payment::factory()->for(Booking::factory()->for(Client::factory()->state(['name' => 'Bayu Menunggu']))->for($package))->create();
        Payment::factory()->confirmed()->for(Booking::factory()->for(Client::factory()->state(['name' => 'Citra Lunas']))->for($package))->create();
        Payment::factory()->rejected()->for(Booking::factory()->for(Client::factory()->state(['name' => 'Dodi Ditolak']))->for($package))->create();

        $response = $this->actingAs($user)->get(route('payments.index', ['status' => 'all']));

        $response->assertSee('Bayu Menunggu');
        $response->assertSee('Citra Lunas');
        $response->assertSee('Dodi Ditolak');
    }

    /**
     * Pembayaran baru tercatat sebagai menunggu konfirmasi.
     */
    public function test_store_records_pending_payment(): void
    {
        $user = User::factory()->create();
        $booking = Booking::factory()->create();

        $response = $this->actingAs($user)->post(route('payments.store'), [
            'booking_id' => $booking->id,
            'amount' => 250000,
            'method' => 'transfer',
            'notes' => 'DP 50 persen.',
            'terms_agreed' => '1',
        ]);

        $response->assertRedirect(route('payments.index'));
        $response->assertSessionHas('status');
        $this->assertDatabaseHas('payments', [
            'booking_id' => $booking->id,
            'amount' => 250000,
            'method' => 'transfer',
            'status' => PaymentStatus::Pending->value,
        ]);
    }

    /**
     * Catatan pembayaran disimpan terenkripsi di database.
     */
    public function test_payment_notes_are_encrypted_at_rest(): void
    {
        $payment = Payment::factory()->create(['notes' => 'DP 50 persen via transfer.']);

        $row = DB::table('payments')->find($payment->id);

        $this->assertNotSame('DP 50 persen via transfer.', $row->notes);
        $this->assertSame('DP 50 persen via transfer.', $payment->fresh()->notes);
    }

    public function test_store_requires_terms_agreement(): void
    {
        $user = User::factory()->create();
        $booking = Booking::factory()->create();

        $response = $this->actingAs($user)->post(route('payments.store'), [
            'booking_id' => $booking->id,
            'amount' => 250000,
            'method' => 'transfer',
            'notes' => null,
        ]);

        $response->assertSessionHasErrors('terms_agreed', 'Anda harus menyetujui Syarat & Ketentuan sebelum mencatat pembayaran.');
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_store_rejects_amount_below_minimum(): void
    {
        $user = User::factory()->create();
        $booking = Booking::factory()->create();

        $response = $this->actingAs($user)->post(route('payments.store'), [
            'booking_id' => $booking->id,
            'amount' => 500,
            'method' => 'transfer',
            'notes' => null,
            'terms_agreed' => '1',
        ]);

        $response->assertSessionHasErrors('amount');
        $this->assertDatabaseCount('payments', 0);
    }

    /**
     * Konfirmasi pembayaran menandai lunas dan menaikkan status booking.
     */
    public function test_confirm_marks_payment_paid_and_upgrades_pending_booking(): void
    {
        $user = User::factory()->create();
        $booking = Booking::factory()->create(['status' => BookingStatus::Pending]);
        $payment = Payment::factory()->for($booking)->create();

        $response = $this->actingAs($user)->patch(route('payments.confirm', $payment));

        $response->assertRedirect(route('payments.index'));
        $response->assertSessionHas('status');

        $payment->refresh();
        $booking->refresh();

        $this->assertSame(PaymentStatus::Confirmed, $payment->status);
        $this->assertNotNull($payment->paid_at);
        $this->assertSame(BookingStatus::Confirmed, $booking->status);
    }

    /**
     * Konfirmasi pembayaran tidak menurunkan status booking yang sudah selesai.
     */
    public function test_confirm_keeps_completed_booking_untouched(): void
    {
        $user = User::factory()->create();
        $booking = Booking::factory()->create(['status' => BookingStatus::Completed]);
        $payment = Payment::factory()->for($booking)->create();

        $response = $this->actingAs($user)->patch(route('payments.confirm', $payment));

        $response->assertRedirect(route('payments.index'));

        $payment->refresh();
        $booking->refresh();

        $this->assertSame(PaymentStatus::Confirmed, $payment->status);
        $this->assertSame(BookingStatus::Completed, $booking->status);
    }

    /**
     * Penolakan pembayaran tidak mengubah status booking.
     */
    public function test_reject_marks_payment_rejected_without_touching_booking(): void
    {
        $user = User::factory()->create();
        $booking = Booking::factory()->create(['status' => BookingStatus::Pending]);
        $payment = Payment::factory()->for($booking)->create();

        $response = $this->actingAs($user)->patch(route('payments.reject', $payment));

        $response->assertRedirect(route('payments.index'));
        $response->assertSessionHas('error');

        $payment->refresh();
        $booking->refresh();

        $this->assertSame(PaymentStatus::Rejected, $payment->status);
        $this->assertNull($payment->paid_at);
        $this->assertSame(BookingStatus::Pending, $booking->status);
    }
}
