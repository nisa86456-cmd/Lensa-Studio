<x-layouts.app title="Klien">
    <x-page-header
        title="Klien"
        subtitle="Basis data klien beserta riwayat bookingnya."
    >
        <x-button :href="route('clients.create')">
            <x-icon name="plus" class="h-4 w-4"/>
            Tambah Klien
        </x-button>
    </x-page-header>

    <form method="GET" action="{{ route('clients.index') }}" class="relative mt-6 w-full sm:ml-auto sm:w-72">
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
                        <th scope="col" class="px-6 py-3.5 font-medium">Nama</th>
                        <th scope="col" class="px-3 py-3.5 font-medium">Telepon</th>
                        <th scope="col" class="px-3 py-3.5 font-medium">Email</th>
                        <th scope="col" class="px-3 py-3.5 font-medium">Alamat</th>
                        <th scope="col" class="px-3 py-3.5 text-center font-medium">Booking</th>
                        <th scope="col" class="px-6 py-3.5 text-right font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-800/60">
                    @forelse ($clients as $client)
                        <tr class="transition hover:bg-neutral-800/30">
                            <td class="px-6 py-4">
                                <p class="font-medium text-neutral-100">{{ $client->name }}</p>
                                @if ($client->notes)
                                    <p class="mt-0.5 max-w-64 truncate text-xs text-neutral-500">{{ $client->notes }}</p>
                                @endif
                            </td>
                            <td class="px-3 py-4 text-neutral-300">{{ $client->phone }}</td>
                            <td class="px-3 py-4 text-neutral-400">{{ $client->email ?? '—' }}</td>
                            <td class="px-3 py-4 max-w-56 truncate text-neutral-400" title="{{ $client->address }}">{{ $client->address ?? '—' }}</td>
                            <td class="px-3 py-4 text-center text-neutral-300">{{ $client->bookings_count }}</td>
                            <td class="px-6 py-4">
                                <div class="flex items-center justify-end gap-2">
                                    <x-icon-button :href="route('clients.edit', $client)" title="Ubah klien">
                                        <x-icon name="pencil" class="h-4 w-4"/>
                                    </x-icon-button>

                                    <form method="POST" action="{{ route('clients.destroy', $client) }}" data-confirm="Hapus klien {{ $client->name }}?">
                                        @csrf
                                        @method('DELETE')
                                        <x-icon-button variant="danger" title="Hapus klien">
                                            <x-icon name="trash" class="h-4 w-4"/>
                                        </x-icon-button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <x-empty
                                    icon="users"
                                    title="Tidak ada klien ditemukan"
                                    description="Klien yang terdaftar akan tampil di sini."
                                />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-pagination :paginator="$clients"/>
    </x-panel>
</x-layouts.app>
