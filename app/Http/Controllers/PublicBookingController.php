<?php

namespace App\Http\Controllers;

use App\Enums\BookingStatus;
use App\Http\Requests\PublicBookingRequest;
use App\Models\Booking;
use App\Models\Client;
use App\Models\Package;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicBookingController extends Controller
{
    /**
     * Formulir permintaan sesi untuk pelanggan tanpa perlu akun.
     */
    public function create(Request $request): View
    {
        return view('booking.create', [
            'packages' => Package::query()->active()->orderBy('name')->get(),
            'selectedPackageId' => (int) $request->query('package', 0),
            'studio' => $this->studioProfile(),
        ]);
    }

    /**
     * Simpan permintaan sesi pelanggan sebagai booking menunggu konfirmasi.
     */
    public function store(PublicBookingRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $package = Package::query()->findOrFail($validated['package_id']);

        // Nomor telepon menjadi identitas klien: klien lama dipakai kembali
        // agar admin melihat seluruh riwayat sesinya dalam satu profil.
        $client = Client::query()->withPhone($validated['phone'])->first();

        if ($client === null) {
            $client = Client::create([
                'name' => $validated['name'],
                'phone' => $validated['phone'],
                'email' => $validated['email'] ?? null,
            ]);
        }

        $booking = Booking::query()->create([
            'client_id' => $client->id,
            'package_id' => $package->id,
            'session_date' => $validated['session_date'],
            'session_time' => $validated['session_time'],
            'price' => $package->price,
            'status' => BookingStatus::Pending,
            'notes' => $validated['notes'] ?? null,
        ]);

        $request->session()->put([
            'bookingSuccessId' => $booking->id,
            'bookingSuccessTermsConfirmedFor' => null,
        ]);

        return redirect()->route('booking.success');
    }

    /**
     * Halaman konfirmasi permintaan sesi berhasil terkirim.
     */
    public function success(Request $request): View|RedirectResponse
    {
        $booking = Booking::query()->find($request->session()->get('bookingSuccessId'));

        if ($booking === null) {
            return redirect()->route('booking.create');
        }

        return view('booking.success', [
            'booking' => $booking,
            'studio' => $this->studioProfile(),
            'termsConfirmed' => $request->session()->get('bookingSuccessTermsConfirmedFor') === $booking->id,
        ]);
    }

    public function confirmSuccessTerms(Request $request): RedirectResponse
    {
        $bookingId = $request->session()->get('bookingSuccessId');

        if (Booking::query()->find($bookingId) === null) {
            return redirect()->route('booking.create');
        }

        $request->validate([
            'terms_agreed' => ['accepted'],
        ], [
            'terms_agreed.accepted' => 'Anda harus menyetujui Syarat & Ketentuan sebelum melihat instruksi pembayaran.',
        ]);

        $request->session()->put('bookingSuccessTermsConfirmedFor', $bookingId);

        return redirect()->route('booking.success');
    }

    /**
     * Identitas studio untuk ditampilkan pada catatan kaki halaman publik.
     *
     * @return array{name: string, phone: ?string, email: ?string, address: ?string}
     */
    private function studioProfile(): array
    {
        return [
            'name' => Setting::get('studio_name', config('app.name')),
            'phone' => Setting::get('studio_phone'),
            'email' => Setting::get('studio_email'),
            'address' => Setting::get('studio_address'),
        ];
    }
}
