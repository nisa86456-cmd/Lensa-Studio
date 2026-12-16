<x-layouts.app title="Dashboard">
    @php
        $greeting = match (true) {
            now()->hour < 11 => 'Selamat pagi',
            now()->hour < 15 => 'Selamat siang',
            now()->hour < 19 => 'Selamat sore',
            default => 'Selamat malam',
        };

        $monthRevenueValue = 'Rp '.number_format($monthRevenue, 0, ',', '.');
    @endphp

    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold tracking-tight text-neutral-50">{{ $greeting }}, {{ auth()->user()->name }}</h2>
            <p class="mt-1 text-sm text-neutral-400">Berikut ringkasan operasional {{ config('app.name') }} hari ini.</p>
        </div>
    </div>

    {{-- Kartu statistik --}}
    <div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card
            label="Sesi Hari Ini"
            :value="$todaySessionsCount"
            icon="calendar-days"
            :hint="now()->translatedFormat('l, d F Y')"
        />
        <x-stat-card
            label="Booking Bulan Ini"
            :value="$monthSessionsCount"
            icon="camera"
            :hint="now()->translatedFormat('F Y')"
        />
        <x-stat-card
            label="Pendapatan Bulan Ini"
            :value="$monthRevenueValue"
            icon="banknotes"
            hint="Sesi terkonfirmasi &amp; selesai"
        />
        <x-stat-card
            label="Menunggu Konfirmasi"
            :value="$pendingBookingsCount"
            icon="clock"
            hint="Booking yang perlu ditindaklanjuti"
        />
    </div>

    {{-- Konten utama --}}
    <div class="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-3">
        {{-- Booking terbaru --}}
        <section class="overflow-hidden rounded-2xl border border-neutral-800/70 bg-neutral-900/40 xl:col-span-2">
            <header class="flex items-center justify-between border-b border-neutral-800/70 px-6 py-4">
                <h3 class="text-sm font-semibold text-neutral-100">Booking Terbaru</h3>
                <span class="text-xs font-medium text-neutral-500">{{ $latestBookings->count() }} terakhir</span>
            </header>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-neutral-800/70 text-xs font-medium uppercase tracking-wider text-neutral-500">
                            <th scope="col" class="px-6 py-3.5 font-medium">Klien</th>
                            <th scope="col" class="px-3 py-3.5 font-medium">Paket</th>
                            <th scope="col" class="px-3 py-3.5 font-medium">Sesi</th>
                            <th scope="col" class="px-3 py-3.5 text-right font-medium">Harga</th>
                            <th scope="col" class="px-6 py-3.5 text-right font-medium">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-800/60">
                        @forelse ($latestBookings as $booking)
                            <tr class="transition hover:bg-neutral-800/30">
                                <td class="px-6 py-4">
                                    <p class="font-medium text-neutral-100">{{ $booking->client->name }}</p>
                                    @if ($booking->client->phone)
                                        <p class="mt-0.5 text-xs text-neutral-500">{{ $booking->client->phone }}</p>
                                    @endif
                                </td>
                                <td class="px-3 py-4 text-neutral-300">{{ $booking->package->name }}</td>
                                <td class="px-3 py-4">
                                    <p class="text-neutral-300">{{ $booking->session_date->translatedFormat('d M Y') }}</p>
                                    <p class="mt-0.5 text-xs text-neutral-500">{{ $booking->session_time->format('H.i') }} WIB</p>
                                </td>
                                <td class="px-3 py-4 text-right font-medium text-neutral-200">@money($booking->price)</td>
                                <td class="px-6 py-4 text-right">
                                    <x-status-badge :status="$booking->status" />
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-16 text-center">
                                    <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-neutral-800/60 text-neutral-500">
                                        <x-icon name="camera" class="h-6 w-6"/>
                                    </span>
                                    <p class="mt-3 text-sm font-medium text-neutral-400">Belum ada booking</p>
                                    <p class="mt-1 text-xs text-neutral-600">Booking baru akan tampil di sini.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Jadwal terdekat --}}
        <section class="flex flex-col overflow-hidden rounded-2xl border border-neutral-800/70 bg-neutral-900/40">
            <header class="flex items-center justify-between border-b border-neutral-800/70 px-6 py-4">
                <h3 class="text-sm font-semibold text-neutral-100">Jadwal Terdekat</h3>
                <x-icon name="calendar-days" class="h-4 w-4 text-neutral-500"/>
            </header>
            <div class="flex-1 divide-y divide-neutral-800/60">
                @forelse ($upcomingSessions as $session)
                    <div class="flex items-center gap-4 px-6 py-4">
                        <div class="flex h-12 w-12 shrink-0 flex-col items-center justify-center rounded-xl border border-neutral-800 bg-neutral-950/60 leading-none">
                            <span class="text-sm font-semibold text-neutral-100">{{ $session->session_date->translatedFormat('d') }}</span>
                            <span class="mt-0.5 text-[10px] font-medium uppercase text-neutral-500">{{ $session->session_date->translatedFormat('M') }}</span>
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-medium text-neutral-100">{{ $session->client->name }}</p>
                            <p class="truncate text-xs text-neutral-500">{{ $session->package->name }} &middot; {{ $session->session_time->format('H.i') }}</p>
                        </div>
                        <x-status-badge :status="$session->status" />
                    </div>
                @empty
                    <div class="flex flex-1 flex-col items-center justify-center px-6 py-16 text-center">
                        <span class="flex h-12 w-12 items-center justify-center rounded-xl bg-neutral-800/60 text-neutral-500">
                            <x-icon name="calendar-days" class="h-6 w-6"/>
                        </span>
                        <p class="mt-3 text-sm font-medium text-neutral-400">Tidak ada jadwal mendatang</p>
                        <p class="mt-1 text-xs text-neutral-600">Sesi yang dikonfirmasi akan tampil di sini.</p>
                    </div>
                @endforelse
            </div>
        </section>
    </div>
</x-layouts.app>
