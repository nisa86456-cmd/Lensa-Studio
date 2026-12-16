<x-layouts.app title="Paket Foto">
    <x-page-header
        title="Paket Foto"
        subtitle="Katalog layanan yang ditawarkan studio."
    >
        <x-button :href="route('packages.create')">
            <x-icon name="plus" class="h-4 w-4"/>
            Tambah Paket
        </x-button>
    </x-page-header>

    @if ($packages->isEmpty())
        <x-panel class="mt-6">
            <x-empty
                icon="image"
                title="Belum ada paket foto"
                description="Paket yang dibuat akan tampil di sini dan bisa dipilih saat booking."
            />
        </x-panel>
    @else
        <div class="mt-6 grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($packages as $package)
                <x-panel class="flex flex-col p-6 transition hover:border-neutral-700/70">
                    <div class="flex items-start justify-between gap-3">
                        <h3 class="text-base font-semibold tracking-tight text-neutral-100">{{ $package->name }}</h3>

                        @if ($package->is_active)
                            <span class="inline-flex shrink-0 items-center whitespace-nowrap rounded-full bg-emerald-400/10 px-2.5 py-1 text-xs font-medium text-emerald-300 ring-1 ring-inset ring-emerald-400/20">
                                <span class="mr-1.5 h-1.5 w-1.5 rounded-full bg-current"></span>
                                Aktif
                            </span>
                        @else
                            <span class="inline-flex shrink-0 items-center whitespace-nowrap rounded-full bg-neutral-700/30 px-2.5 py-1 text-xs font-medium text-neutral-400 ring-1 ring-inset ring-neutral-600/30">
                                <span class="mr-1.5 h-1.5 w-1.5 rounded-full bg-current"></span>
                                Nonaktif
                            </span>
                        @endif
                    </div>

                    <p class="mt-2 line-clamp-3 min-h-10 text-sm text-neutral-400">{{ $package->description }}</p>

                    <div class="mt-4 flex items-baseline gap-2">
                        <span class="text-xl font-bold tracking-tight text-amber-300">@money($package->price)</span>
                        <span class="text-xs text-neutral-500">/ {{ $package->durationLabel() }}</span>
                    </div>

                    <div class="mt-5 flex items-center justify-between border-t border-neutral-800/70 pt-4">
                        <p class="text-xs text-neutral-500">{{ $package->bookings_count }} booking</p>

                        <div class="flex items-center gap-2">
                            <x-icon-button :href="route('packages.edit', $package)" title="Ubah paket">
                                <x-icon name="pencil" class="h-4 w-4"/>
                            </x-icon-button>

                            <form method="POST" action="{{ route('packages.destroy', $package) }}" data-confirm="Hapus paket {{ $package->name }}?">
                                @csrf
                                @method('DELETE')
                                <x-icon-button variant="danger" title="Hapus paket">
                                    <x-icon name="trash" class="h-4 w-4"/>
                                </x-icon-button>
                            </form>
                        </div>
                    </div>
                </x-panel>
            @endforeach
        </div>
    @endif
</x-layouts.app>
