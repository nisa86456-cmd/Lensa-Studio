@use(App\Enums\BookingStatus)

<x-layouts.app title="Laporan">
    <x-page-header
        title="Laporan"
        subtitle="Rekap operasional bulanan {{ $studioName }}."
    />

    {{-- Pemilih bulan --}}
    <form method="GET" action="{{ route('reports.index') }}" class="mt-6 flex flex-wrap items-end gap-3">
        <x-field label="Bulan Laporan" name="month">
            <input type="month" id="month" name="month" value="{{ $month->format('Y-m') }}" class="form-input">
        </x-field>

        <x-button variant="secondary">
            <x-icon name="search" class="h-4 w-4"/>
            Tampilkan
        </x-button>

        @if ($month->format('Y-m') !== now()->format('Y-m'))
            <a href="{{ route('reports.index') }}" class="text-xs font-medium text-neutral-400 underline-offset-4 transition hover:text-neutral-100 hover:underline">
                Kembali ke bulan ini
            </a>
        @endif
    </form>

    {{-- Kartu statistik --}}
    @php
        $completedValue = 'Rp '.number_format($statusSummary['completed']['value'], 0, ',', '.');
        $cancelledValue = 'Rp '.number_format($statusSummary['cancelled']['value'], 0, ',', '.');
        $revenueValue = 'Rp '.number_format($revenue, 0, ',', '.');
    @endphp

    <div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card
            label="Total Booking"
            :value="$bookingsCount"
            icon="calendar-days"
            :hint="'Bulan '.$month->translatedFormat('F Y')"
        />
        <x-stat-card
            label="Pendapatan"
            :value="$revenueValue"
            icon="banknotes"
            hint="Kas pembayaran terkonfirmasi"
        />
        <x-stat-card
            label="Sesi Selesai"
            :value="$statusSummary['completed']['count']"
            icon="check"
            :hint="'Nilai '.$completedValue"
        />
        <x-stat-card
            label="Sesi Dibatalkan"
            :value="$statusSummary['cancelled']['count']"
            icon="x"
            :hint="'Nilai '.$cancelledValue"
        />
    </div>

    <div class="mt-6 grid grid-cols-1 gap-4 lg:grid-cols-5">
        {{-- Grafik pendapatan tahunan --}}
        <x-panel class="p-6 lg:col-span-3">
            <div class="flex flex-wrap items-baseline justify-between gap-2">
                <h3 class="text-sm font-semibold text-neutral-100">Pendapatan Tahun {{ $month->format('Y') }}</h3>
                <p class="text-xs text-neutral-500">Total: @money($yearlyRevenue->sum())</p>
            </div>

            @php
                $maxRevenue = max(1, $yearlyRevenue->max() ?? 0);
                $currentMonth = (int) $month->format('n');
            @endphp

            <div class="mt-6 flex gap-1.5 sm:gap-2">
                @for ($monthNumber = 1; $monthNumber <= 12; $monthNumber++)
                    @php
                        $value = $yearlyRevenue[$monthNumber] ?? 0;
                        $heightPercent = max(2, (int) round($value / $maxRevenue * 100));
                    @endphp
                    <div class="flex flex-1 flex-col items-center gap-2">
                        <div class="flex h-44 w-full items-end">
                            <div
                                class="w-full rounded-t-md transition {{ $monthNumber === $currentMonth ? 'bg-amber-400/80' : 'bg-neutral-700/50 hover:bg-neutral-600/60' }}"
                                style="--bar-height: {{ $heightPercent }}%"
                                title="{{ now()->startOfYear()->addMonths($monthNumber - 1)->translatedFormat('F') }}: Rp {{ number_format($value, 0, ',', '.') }}"
                            ></div>
                        </div>
                        <span class="text-[10px] font-medium {{ $monthNumber === $currentMonth ? 'text-amber-300' : 'text-neutral-500' }}">
                            {{ now()->startOfYear()->addMonths($monthNumber - 1)->translatedFormat('M') }}
                        </span>
                    </div>
                @endfor
            </div>

            <p class="mt-4 text-xs text-neutral-500">Grafik menampilkan total kas pembayaran terkonfirmasi setiap bulan pada tahun berjalan.</p>
        </x-panel>

        {{-- Ringkasan per status --}}
        <x-panel class="lg:col-span-2">
            <div class="border-b border-neutral-800/70 px-6 py-4">
                <h3 class="text-sm font-semibold text-neutral-100">Ringkasan Status</h3>
                <p class="mt-0.5 text-xs text-neutral-500">Sebaran sesi bulan {{ $month->translatedFormat('F Y') }}.</p>
            </div>

            <table class="w-full text-left text-sm">
                <tbody class="divide-y divide-neutral-800/60">
                    @foreach ($statusSummary as $statusValue => $summary)
                        <tr>
                            <td class="px-6 py-3.5">
                                <x-status-badge :status="BookingStatus::from($statusValue)"/>
                            </td>
                            <td class="px-3 py-3.5 text-neutral-300">{{ $summary['count'] }} sesi</td>
                            <td class="px-6 py-3.5 text-right font-medium text-neutral-200">@money($summary['value'])</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </x-panel>
    </div>

    {{-- Performa paket --}}
    <x-panel class="mt-6">
        <div class="border-b border-neutral-800/70 px-6 py-4">
            <h3 class="text-sm font-semibold text-neutral-100">Performa Paket</h3>
            <p class="mt-0.5 text-xs text-neutral-500">Paket favorit berdasarkan jumlah sesi pada bulan {{ $month->translatedFormat('F Y') }}.</p>
        </div>

        @if ($packageSummary->isEmpty())
            <x-empty icon="image" title="Belum ada sesi" description="Belum ada booking pada bulan yang dipilih."/>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-neutral-800/70 text-xs font-medium uppercase tracking-wider text-neutral-500">
                            <th scope="col" class="px-6 py-3.5 font-medium">Paket</th>
                            <th scope="col" class="px-3 py-3.5 text-center font-medium">Jumlah Sesi</th>
                            <th scope="col" class="px-6 py-3.5 text-right font-medium">Nilai Booking</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-800/60">
                        @foreach ($packageSummary as $packageName => $summary)
                            <tr class="transition hover:bg-neutral-800/30">
                                <td class="px-6 py-4 font-medium text-neutral-100">{{ $packageName }}</td>
                                <td class="px-3 py-4 text-center text-neutral-300">{{ $summary['count'] }}</td>
                                <td class="px-6 py-4 text-right font-medium text-neutral-200">@money($summary['value'])</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-panel>

    {{-- Identitas studio --}}
    <div class="mt-6 flex flex-col gap-3 rounded-2xl border border-neutral-800/70 bg-neutral-900/40 px-6 py-5">
        <div class="flex items-center gap-3">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber-400/10 text-amber-300 ring-1 ring-inset ring-amber-400/20">
                <x-icon name="aperture" class="h-5 w-5"/>
            </span>
            <p class="font-semibold tracking-tight text-neutral-100">{{ $studioName }}</p>
        </div>

        <div class="flex flex-wrap gap-x-6 gap-y-1.5 text-xs text-neutral-400">
            @if ($studioPhone)
                <span>{{ $studioPhone }}</span>
            @endif
            @if ($studioEmail)
                <span>{{ $studioEmail }}</span>
            @endif
            @if ($studioAddress)
                <span>{{ $studioAddress }}</span>
            @endif
        </div>

        <p class="text-xs text-neutral-600">Laporan dihasilkan pada {{ now()->translatedFormat('d F Y, H.i') }} WIB. Ubah identitas ini di halaman Pengaturan.</p>
    </div>
</x-layouts.app>
