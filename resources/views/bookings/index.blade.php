@use(App\Enums\BookingStatus)

<x-layouts.app title="Booking">
    <x-page-header title="Booking" subtitle="Jadwal sesi yang masih menempati agenda studio.">
        <x-button :href="route('bookings.create')">
            <x-icon name="plus" class="h-4 w-4"/>
            Tambah Booking
        </x-button>
    </x-page-header>

    {{-- Filter status dan pencarian klien --}}
    <div class="mt-6 flex flex-wrap items-center justify-between gap-4">
        <div class="flex flex-wrap items-center gap-2">
            @foreach ([null => 'Semua Aktif', BookingStatus::Pending->value => 'Menunggu', BookingStatus::Confirmed->value => 'Terkonfirmasi'] as $value => $label)
                <a
                    href="{{ route('bookings.index', array_filter(['status' => $value, 'search' => $search])) }}"
                    class="rounded-full px-3.5 py-1.5 text-xs font-medium transition {{ ($status?->value ?? null) === $value ? 'bg-amber-400/10 text-amber-300 ring-1 ring-inset ring-amber-400/30' : 'text-neutral-400 ring-1 ring-inset ring-neutral-800/70 transition hover:text-neutral-100 hover:ring-neutral-700' }}"
                >
                    {{ $label }}
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('bookings.index') }}" class="relative w-full sm:w-72">
            @if ($status)
                <input type="hidden" name="status" value="{{ $status->value }}">
            @endif
            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-neutral-500">
                <x-icon name="search" class="h-4 w-4"/>
            </span>
            <input type="search" name="search" value="{{ $search }}" placeholder="Cari nama klien…" class="form-input pl-10">
        </form>
    </div>

    <x-panel class="mt-4">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b border-neutral-800/70 text-xs font-medium uppercase tracking-wider text-neutral-500">
                        <th scope="col" class="px-6 py-3.5 font-medium">Klien</th>
                        <th scope="col" class="px-3 py-3.5 font-medium">Paket</th>
                        <th scope="col" class="px-3 py-3.5 font-medium">Sesi</th>
                        <th scope="col" class="px-3 py-3.5 text-right font-medium">Harga</th>
                        <th scope="col" class="px-3 py-3.5 font-medium">Status</th>
                        <th scope="col" class="px-6 py-3.5 text-right font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-800/60">
                    @forelse ($bookings as $booking)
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
                            <td class="px-3 py-4">
                                <x-status-badge :status="$booking->status"/>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex items-center justify-end gap-2">
                                    @if ($booking->status === BookingStatus::Pending)
                                        <form method="POST" action="{{ route('bookings.status', $booking) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="{{ BookingStatus::Confirmed->value }}">
                                            <x-icon-button variant="success" title="Konfirmasi booking">
                                                <x-icon name="check" class="h-4 w-4"/>
                                            </x-icon-button>
                                        </form>
                                    @elseif ($booking->status === BookingStatus::Confirmed)
                                        <form method="POST" action="{{ route('bookings.status', $booking) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="{{ BookingStatus::Completed->value }}">
                                            <x-icon-button variant="success" title="Tandai selesai">
                                                <x-icon name="check" class="h-4 w-4"/>
                                            </x-icon-button>
                                        </form>
                                    @endif

                                    @if (in_array($booking->status, BookingStatus::active(), true))
                                        <form method="POST" action="{{ route('bookings.status', $booking) }}" data-confirm="Batalkan booking {{ $booking->client->name }}?">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="{{ BookingStatus::Cancelled->value }}">
                                            <x-icon-button variant="danger" title="Batalkan booking">
                                                <x-icon name="x" class="h-4 w-4"/>
                                            </x-icon-button>
                                        </form>
                                    @endif

                                    <x-icon-button :href="route('bookings.edit', $booking)" title="Ubah booking">
                                        <x-icon name="pencil" class="h-4 w-4"/>
                                    </x-icon-button>

                                    <form method="POST" action="{{ route('bookings.destroy', $booking) }}" data-confirm="Hapus booking {{ $booking->client->name }}? Riwayat pembayarannya juga ikut terhapus.">
                                        @csrf
                                        @method('DELETE')
                                        <x-icon-button variant="danger" title="Hapus booking">
                                            <x-icon name="trash" class="h-4 w-4"/>
                                        </x-icon-button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <x-empty icon="calendar-days" title="Tidak ada booking aktif" description="Booking baru yang dibuat akan tampil di sini."/>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-pagination :paginator="$bookings"/>
    </x-panel>
</x-layouts.app>
