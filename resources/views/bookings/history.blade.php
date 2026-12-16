<x-layouts.app title="Riwayat Booking">
    <x-page-header
        title="Riwayat Booking"
        subtitle="Arsip sesi yang telah selesai maupun dibatalkan."
    >
        <x-button :href="route('bookings.create')">
            <x-icon name="plus" class="h-4 w-4"/>
            Tambah Booking
        </x-button>
    </x-page-header>

    <form method="GET" action="{{ route('bookings.history') }}" class="relative mt-6 w-full sm:ml-auto sm:w-72">
        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-neutral-500">
            <x-icon name="search" class="h-4 w-4"/>
        </span>
        <input type="search" name="search" value="{{ $search }}" placeholder="Cari nama klien…" class="form-input pl-10">
    </form>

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
                                @if ($booking->notes)
                                    <p class="mt-0.5 max-w-64 truncate text-xs text-neutral-500">{{ $booking->notes }}</p>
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
                                <x-empty icon="clock" title="Belum ada riwayat" description="Booking yang selesai atau dibatalkan akan terarsip di sini."/>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-pagination :paginator="$bookings"/>
    </x-panel>
</x-layouts.app>
