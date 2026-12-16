@php
    $panelClasses = 'fixed inset-y-0 left-0 z-50 flex w-72 -translate-x-full flex-col border-r border-neutral-800/70 bg-neutral-900 shadow-xl transition-transform duration-200 ease-out lg:static lg:z-auto lg:shrink-0 lg:translate-x-0 lg:bg-neutral-900/40 lg:shadow-none';
@endphp

<aside data-sidebar {{ $attributes->merge(['class' => $panelClasses]) }}>
    {{-- Merek studio --}}
    <div class="flex h-16 shrink-0 items-center gap-3 border-b border-neutral-800/70 px-6">
        <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-amber-400/10 text-amber-300 ring-1 ring-inset ring-amber-400/20">
            <x-icon name="aperture" class="h-5 w-5"/>
        </span>
        <span class="text-base font-semibold tracking-tight">{{ config('app.name') }}</span>

        {{-- Tombol tutup drawer (mobile) --}}
        <button type="button" data-sidebar-toggle class="ml-auto flex h-8 w-8 items-center justify-center rounded-lg text-neutral-400 transition hover:bg-neutral-800/70 hover:text-neutral-100 lg:hidden">
            <x-icon name="x" class="h-5 w-5"/>
            <span class="sr-only">Tutup menu navigasi</span>
        </button>
    </div>

    {{-- Navigasi menu --}}
    <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4">
        @if ($slot->isEmpty())
            <p class="px-3 pb-2 pt-1 text-[11px] font-semibold uppercase tracking-widest text-neutral-500">Menu Utama</p>

            <x-sidebar-link label="Dashboard" icon="dashboard" href="{{ route('dashboard') }}" :active="request()->routeIs('dashboard')" />
            <x-sidebar-link label="Booking" icon="calendar-days" href="{{ route('bookings.index') }}" :active="request()->routeIs('bookings.index') || request()->routeIs('bookings.create') || request()->routeIs('bookings.edit') || request()->routeIs('bookings.status')" />
            <x-sidebar-link label="Riwayat Booking" icon="clock" href="{{ route('bookings.history') }}" :active="request()->routeIs('bookings.history')" />
            <x-sidebar-link label="Konfirmasi Pembayaran" icon="banknotes" href="{{ route('payments.index') }}" :active="request()->routeIs('payments.*')" />

            <p class="px-3 pb-2 pt-5 text-[11px] font-semibold uppercase tracking-widest text-neutral-500">Katalog</p>

            <x-sidebar-link label="Paket Foto" icon="image" href="{{ route('packages.index') }}" :active="request()->routeIs('packages.*')" />
            <x-sidebar-link label="Klien" icon="users" href="{{ route('clients.index') }}" :active="request()->routeIs('clients.*')" />

            <p class="px-3 pb-2 pt-5 text-[11px] font-semibold uppercase tracking-widest text-neutral-500">Lainnya</p>

            <x-sidebar-link label="Laporan" icon="chart" href="{{ route('reports.index') }}" :active="request()->routeIs('reports.*')" />
            <x-sidebar-link label="Pengaturan" icon="settings" href="{{ route('settings.edit') }}" :active="request()->routeIs('settings.*')" />

            @if (auth()->user()->isSuperAdmin())
                <p class="px-3 pb-2 pt-5 text-[11px] font-semibold uppercase tracking-widest text-neutral-500">Staf</p>

                <x-sidebar-link label="Kelola Pengguna" icon="shield" href="{{ route('users.index') }}" :active="request()->routeIs('users.*')" />
            @endif
        @else
            {{ $slot }}
        @endif
    </nav>

    {{-- Profil pengguna --}}
    <div class="shrink-0 border-t border-neutral-800/70 p-4">
        <div class="flex items-center gap-3">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-amber-400/10 text-sm font-semibold text-amber-300 ring-1 ring-inset ring-amber-400/20">
                {{ auth()->user()->initials() }}
            </span>
            <div class="min-w-0 flex-1">
                <div class="flex items-center gap-2">
                    <p class="truncate text-sm font-medium text-neutral-200">{{ auth()->user()->name }}</p>
                    <span class="shrink-0">
                        <x-role-badge :role="auth()->user()->role"/>
                    </span>
                </div>
                <p class="truncate text-xs text-neutral-500">{{ auth()->user()->email }}</p>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" title="Keluar" class="flex h-8 w-8 items-center justify-center rounded-lg text-neutral-500 transition hover:bg-neutral-800/70 hover:text-neutral-200">
                    <x-icon name="log-out" class="h-4 w-4"/>
                </button>
            </form>
        </div>
    </div>
</aside>

{{-- Latar belakang drawer (mobile) --}}
<div data-sidebar-backdrop class="fixed inset-0 z-40 hidden bg-neutral-950/60 backdrop-blur-sm lg:hidden" aria-hidden="true"></div>
