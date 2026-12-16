<?php

namespace App\Http\Controllers;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Http\Requests\PaymentRequest;
use App\Models\Booking;
use App\Models\Payment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PaymentController extends Controller
{
    /**
     * Daftar pembayaran dengan tab konfirmasi.
     */
    public function index(Request $request): View
    {
        $status = PaymentStatus::tryFrom((string) $request->query('status', PaymentStatus::Pending->value));

        $payments = Payment::query()
            ->when($status, fn ($query) => $query->where('status', $status->value))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $bookings = Booking::query()
            ->whereIn('status', array_column(BookingStatus::active(), 'value'))
            ->orderBy('session_date')
            ->orderBy('session_time')
            ->get();

        return view('payments.index', [
            'payments' => $payments,
            'status' => $status,
            'bookings' => $bookings,
        ]);
    }

    /**
     * Catat pembayaran baru yang menunggu konfirmasi.
     */
    public function store(PaymentRequest $request): RedirectResponse
    {
        Payment::create($request->safe()->except(['terms_agreed']));

        return redirect()
            ->route('payments.index')
            ->with('status', 'Pembayaran berhasil dicatat dan menunggu konfirmasi.');
    }

    /**
     * Konfirmasi pembayaran dan naikkan status booking bila masih menunggu.
     */
    public function confirm(Payment $payment): RedirectResponse
    {
        $payment->markConfirmed();

        return redirect()
            ->route('payments.index')
            ->with('status', 'Pembayaran '.$payment->booking->client->name.' sebesar Rp '.number_format($payment->amount, 0, ',', '.').' dikonfirmasi.');
    }

    /**
     * Tolak pembayaran.
     */
    public function reject(Payment $payment): RedirectResponse
    {
        $payment->markRejected();

        return redirect()
            ->route('payments.index')
            ->with('error', 'Pembayaran '.$payment->booking->client->name.' ditolak.');
    }
}
