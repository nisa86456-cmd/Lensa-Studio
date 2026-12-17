@props(['title' => 'Dashboard'])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title }} — {{ config('app.name') }}</title>

        @fonts

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-neutral-950 font-sans text-neutral-100 antialiased selection:bg-amber-400/30">
        <div class="flex min-h-screen">
            <x-sidebar/>

            {{-- Kolom utama --}}
            <div class="flex min-w-0 flex-1 flex-col">
                {{-- Topbar (mobile) --}}
                <header class="flex h-16 items-center justify-between border-b border-neutral-800/70 px-4 sm:px-6 lg:hidden">
                    <div class="flex items-center gap-2.5">
                        <button type="button" data-sidebar-toggle class="flex h-10 w-10 items-center justify-center rounded-lg text-neutral-400 transition hover:bg-neutral-800/70 hover:text-neutral-100">
                            <x-icon name="menu" class="h-5 w-5"/>
                            <span class="sr-only">Buka menu navigasi</span>
                        </button>
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-amber-400/10 text-amber-300 ring-1 ring-inset ring-amber-400/20">
                            <x-icon name="aperture" class="h-5 w-5"/>
                        </span>
                        <span class="font-semibold tracking-tight">{{ config('app.name') }}</span>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium text-neutral-400 transition hover:bg-neutral-800/70 hover:text-neutral-100">
                            <x-icon name="log-out" class="h-4 w-4"/>
                            Keluar
                        </button>
                    </form>
                </header>

                {{-- Topbar (desktop) --}}
                <header class="hidden h-16 items-center justify-between border-b border-neutral-800/70 px-8 lg:flex">
                    <h1 class="text-lg font-semibold text-neutral-100">{{ $title }}</h1>
                    <div class="flex items-center gap-5">
                        <p class="text-sm text-neutral-400">{{ now()->translatedFormat('l, d F Y') }}</p>
                        <span class="flex h-9 w-9 items-center justify-center rounded-full bg-amber-400/10 text-sm font-semibold text-amber-300 ring-1 ring-inset ring-amber-400/20">
                            {{ auth()->user()->initials() }}
                        </span>
                    </div>
                </header>

                <main class="mx-auto w-full max-w-7xl flex-1 px-4 py-6 sm:px-6 lg:px-8">
                    @if (session('status'))
                        <div class="mb-6 flex items-start gap-3 rounded-2xl border border-emerald-500/30 bg-emerald-400/10 px-5 py-4 text-sm text-emerald-200" role="status">
                            <x-icon name="check" class="mt-0.5 h-4 w-4 shrink-0"/>
                            {{ session('status') }}
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="mb-6 flex items-start gap-3 rounded-2xl border border-rose-500/30 bg-rose-400/10 px-5 py-4 text-sm text-rose-200" role="alert">
                            <x-icon name="alert" class="mt-0.5 h-4 w-4 shrink-0"/>
                            {{ session('error') }}
                        </div>
                    @endif

                    {{ $slot }}
                </main>
            </div>
        </div>

        {{-- Formulir tersembunyi untuk mengunci layar setelah batas idle. --}}
        <form
            method="POST"
            action="{{ route('session.lock') }}"
            data-auto-lock-form
            data-auto-lock-timeout="{{ (int) config('session.idle_timeout') }}"
            data-auto-lock-url="{{ route('session.heartbeat') }}"
            class="hidden"
        >
            @csrf
        </form>

        @auth
 {{-- Single Tab Session --}}
            <script src="{{ asset('js/single-tab-protection.js') }}"></script>
        @endauth
    </body>
</html>
