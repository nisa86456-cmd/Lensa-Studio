@props(['title' => null, 'studio' => null])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title ? $title.' — '.config('app.name') : config('app.name') }}</title>

        @fonts

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-neutral-950 font-sans text-neutral-100 antialiased selection:bg-amber-400/30">
        {{-- Bilah navigasi publik --}}
        <header class="sticky top-0 z-40 border-b border-neutral-800/70 bg-neutral-950/80 backdrop-blur">
            <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-4 sm:px-6">
                <a href="{{ route('home') }}" class="flex items-center gap-3">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-amber-400/10 text-amber-300 ring-1 ring-inset ring-amber-400/20">
                        <x-icon name="aperture" class="h-5 w-5"/>
                    </span>
                    <span class="text-base font-semibold tracking-tight">{{ config('app.name') }}</span>
                </a>

                <nav class="flex items-center gap-3 sm:gap-5">
                    <a href="{{ route('home') }}#paket" class="hidden text-sm font-medium text-neutral-400 transition hover:text-neutral-100 sm:block">Paket</a>

                    @auth
                        <a href="{{ route('dashboard') }}" class="text-sm font-medium text-neutral-400 transition hover:text-neutral-100">Panel Studio</a>
                    @else
                        <a href="{{ route('login') }}" class="text-sm font-medium text-neutral-400 transition hover:text-neutral-100">Masuk</a>
                    @endauth

                    <x-button :href="route('booking.create')">Pesan Sesi</x-button>
                </nav>
            </div>
        </header>

        {{-- Notifikasi sekali tampil --}}
        @if (session('status'))
            <div class="mx-auto mt-4 max-w-6xl px-4 sm:px-6">
                <div class="flex items-center gap-3 rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-300">
                    <x-icon name="check" class="h-4 w-4 shrink-0"/>
                    {{ session('status') }}
                </div>
            </div>
        @endif

        @if (session('error'))
            <div class="mx-auto mt-4 max-w-6xl px-4 sm:px-6">
                <div class="flex items-center gap-3 rounded-xl border border-rose-500/30 bg-rose-500/10 px-4 py-3 text-sm text-rose-300">
                    <x-icon name="alert" class="h-4 w-4 shrink-0"/>
                    {{ session('error') }}
                </div>
            </div>
        @endif

        <main class="mx-auto w-full max-w-6xl px-4 py-10 sm:px-6 sm:py-14">
            {{ $slot }}
        </main>

        {{-- Catatan kaki --}}
        <footer class="border-t border-neutral-800/70 bg-neutral-900/30">
            <div class="mx-auto flex max-w-6xl flex-col gap-4 px-4 py-8 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <div class="flex items-center gap-3">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-amber-400/10 text-amber-300 ring-1 ring-inset ring-amber-400/20">
                        <x-icon name="aperture" class="h-5 w-5"/>
                    </span>
                    <div>
                        <p class="text-sm font-semibold tracking-tight">{{ $studio['name'] ?? config('app.name') }}</p>
                        <p class="mt-0.5 text-xs text-neutral-500">&copy; {{ now()->year }} {{ $studio['name'] ?? config('app.name') }}</p>
                    </div>
                </div>

                <div class="flex flex-wrap gap-x-6 gap-y-1.5 text-xs text-neutral-400">
                    @if (($studio['phone'] ?? null))
                        <span>{{ $studio['phone'] }}</span>
                    @endif
                    @if (($studio['email'] ?? null))
                        <span>{{ $studio['email'] }}</span>
                    @endif
                    @if (($studio['address'] ?? null))
                        <span>{{ $studio['address'] }}</span>
                    @endif
                    <a href="{{ route('terms') }}" class="underline-offset-4 transition hover:text-amber-300 hover:underline">Syarat &amp; Ketentuan</a>
                </div>
            </div>
        </footer>
    </body>
</html>
