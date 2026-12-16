<?php

namespace App\Http\Controllers;

use App\Enums\BookingStatus;
use App\Http\Requests\BookingRequest;
use App\Models\Booking;
use App\Models\Client;
use App\Models\Package;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BookingController extends Controller
{
    /**
     * Daftar booking aktif yang masih menempati jadwal studio.
     */
    public function index(Request $request): View
    {
        $status = BookingStatus::tryFrom((string) $request->query('status', ''));
        $search = trim((string) $request->query('search', ''));

        $bookings = Booking::query()
            ->when(
                $status,
                fn ($query) => $query->where('status', $status->value),
                fn ($query) => $query->whereIn('status', array_column(BookingStatus::active(), 'value')),
            )
            ->when($search !== '', fn ($query) => $query->whereIn('client_id', Client::sortedByName($search)->modelKeys()))
            ->orderBy('session_date')
            ->orderBy('session_time')
            ->paginate(10)
            ->withQueryString();

        return view('bookings.index', [
            'bookings' => $bookings,
            'status' => $status,
            'search' => $search,
        ]);
    }

    /**
     * Riwayat booking yang telah selesai atau dibatalkan.
     */
    public function history(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $bookings = Booking::query()
            ->history()
            ->when($search !== '', fn ($query) => $query->whereIn('client_id', Client::sortedByName($search)->modelKeys()))
            ->orderByDesc('session_date')
            ->orderByDesc('session_time')
            ->paginate(10)
            ->withQueryString();

        return view('bookings.history', [
            'bookings' => $bookings,
            'search' => $search,
        ]);
    }

    /**
     * Formulir booking baru.
     */
    public function create(): View
    {
        return view('bookings.create', [
            'booking' => new Booking,
            'clients' => Client::sortedByName(),
            'packages' => Package::query()->active()->orderBy('name')->get(),
        ]);
    }

    /**
     * Simpan booking baru.
     */
    public function store(BookingRequest $request): RedirectResponse
    {
        $booking = Booking::create($request->validated());

        return redirect()
            ->route('bookings.index')
            ->with('status', 'Booking untuk '.$booking->client->name.' berhasil dibuat.');
    }

    /**
     * Formulir ubah booking.
     */
    public function edit(Booking $booking): View
    {
        return view('bookings.edit', [
            'booking' => $booking,
            'clients' => Client::sortedByName(),
            'packages' => Package::query()->active()->orderBy('name')->get(),
        ]);
    }

    /**
     * Perbarui booking.
     */
    public function update(BookingRequest $request, Booking $booking): RedirectResponse
    {
        $booking->update($request->validated());

        return redirect()
            ->route('bookings.index')
            ->with('status', 'Booking untuk '.$booking->client->name.' berhasil diperbarui.');
    }

    /**
     * Ubah status booking lewat aksi cepat pada daftar.
     */
    public function updateStatus(Request $request, Booking $booking): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::enum(BookingStatus::class)],
        ], ['status' => 'Status booking tidak valid.']);

        $status = BookingStatus::from($validated['status']);
        $booking->update(['status' => $status]);

        return redirect()
            ->route('bookings.index')
            ->with('status', 'Booking '.$booking->client->name.' kini berstatus '.$status->label().'.');
    }

    /**
     * Hapus booking beserta riwayat pembayarannya.
     */
    public function destroy(Booking $booking): RedirectResponse
    {
        $booking->delete();

        return redirect()
            ->route('bookings.index')
            ->with('status', 'Booking untuk '.$booking->client->name.' berhasil dihapus.');
    }
}
