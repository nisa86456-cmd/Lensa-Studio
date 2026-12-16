<?php

namespace App\Http\Controllers;

use App\Enums\BookingStatus;
use App\Models\Booking;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Tampilkan ringkasan operasional studio.
     */
    public function index(): View
    {
        $today = now()->toDateString();
        [$monthStart, $monthEnd] = [now()->startOfMonth()->toDateTimeString(), now()->endOfMonth()->toDateTimeString()];

        $todaySessionsCount = Booking::query()
            ->whereDate('session_date', $today)
            ->whereNot('status', BookingStatus::Cancelled->value)
            ->count();

        $monthSessionsCount = Booking::query()
            ->whereBetween('session_date', [$monthStart, $monthEnd])
            ->whereNot('status', BookingStatus::Cancelled->value)
            ->count();

        $monthRevenue = (int) Booking::query()
            ->whereBetween('session_date', [$monthStart, $monthEnd])
            ->whereIn('status', [BookingStatus::Confirmed->value, BookingStatus::Completed->value])
            ->sum('price');

        $pendingBookingsCount = Booking::query()
            ->where('status', BookingStatus::Pending->value)
            ->count();

        $latestBookings = Booking::query()
            ->latest()
            ->take(8)
            ->get();

        $upcomingSessions = Booking::upcoming()
            ->take(5)
            ->get();

        return view('dashboard', [
            'todaySessionsCount' => $todaySessionsCount,
            'monthSessionsCount' => $monthSessionsCount,
            'monthRevenue' => $monthRevenue,
            'pendingBookingsCount' => $pendingBookingsCount,
            'latestBookings' => $latestBookings,
            'upcomingSessions' => $upcomingSessions,
        ]);
    }
}
