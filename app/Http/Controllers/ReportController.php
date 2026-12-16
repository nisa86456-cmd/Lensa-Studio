<?php

namespace App\Http\Controllers;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Setting;
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class ReportController extends Controller
{
    /**
     * Laporan operasional bulanan studio.
     */
    public function __invoke(Request $request): View
    {
        $monthInput = (string) $request->query('month', '');

        $month = $this->parseMonth($monthInput);
        [$monthStart, $monthEnd] = [$month->copy()->startOfMonth()->toDateTimeString(), $month->copy()->endOfMonth()->toDateTimeString()];

        $bookings = Booking::query()
            ->whereBetween('session_date', [$monthStart, $monthEnd])
            ->get();

        $revenue = (int) Payment::query()
            ->where('status', PaymentStatus::Confirmed->value)
            ->whereBetween('paid_at', [$monthStart, $monthEnd])
            ->sum('amount');

        $statusSummary = collect(BookingStatus::cases())
            ->mapWithKeys(fn (BookingStatus $status) => [
                $status->value => [
                    'count' => $bookings->where('status', $status)->count(),
                    'value' => (int) $bookings->where('status', $status)->sum('price'),
                ],
            ]);

        $packageSummary = $bookings
            ->groupBy(fn (Booking $booking) => $booking->package->name)
            ->map(fn (Collection $group) => [
                'count' => $group->count(),
                'value' => (int) $group->sum('price'),
            ])
            ->sortByDesc('count');

        $yearlyRevenue = Payment::query()
            ->where('status', PaymentStatus::Confirmed->value)
            ->whereBetween('paid_at', [$month->copy()->startOfYear()->toDateTimeString(), $month->copy()->endOfYear()->toDateTimeString()])
            ->get(['paid_at', 'amount'])
            ->groupBy(fn (Payment $payment) => (int) $payment->paid_at->format('n'))
            ->mapWithKeys(fn (Collection $group, int $monthNumber) => [$monthNumber => (int) $group->sum('amount')]);

        return view('reports.index', [
            'month' => $month,
            'bookingsCount' => $bookings->count(),
            'revenue' => $revenue,
            'statusSummary' => $statusSummary,
            'packageSummary' => $packageSummary,
            'yearlyRevenue' => $yearlyRevenue,
            'studioName' => Setting::get('studio_name', config('app.name')),
            'studioPhone' => Setting::get('studio_phone'),
            'studioEmail' => Setting::get('studio_email'),
            'studioAddress' => Setting::get('studio_address'),
        ]);
    }

    /**
     * Ubah parameter bulan (format Y-m) menjadi awal bulan, atau bulan berjalan.
     */
    private function parseMonth(string $monthInput): Carbon
    {
        if (preg_match('/^\d{4}-\d{2}$/', $monthInput) === 1) {
            try {
                return Carbon::createFromFormat('Y-m', $monthInput)->startOfMonth();
            } catch (InvalidFormatException) {
                // jatuh ke bulan berjalan di bawah.
            }
        }

        return now()->startOfMonth();
    }
}
