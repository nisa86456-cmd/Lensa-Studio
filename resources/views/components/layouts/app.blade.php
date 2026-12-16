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
            <script>
                (function() {
                    const CHANNEL_NAME = 'lensa_studio_single_tab';
                    const STORAGE_KEY = 'lensa_studio_active_tab';

                    let myTabId = null;
                    let blocker = null;

                    const showBlockedMessage = () => {
                        if (blocker) return;

                        const existing = document.getElementById('lensa_single_tab_blocker');
                        if (existing) {
                            existing.style.display = 'block';
                            return;
                        }

                        blocker = document.createElement('div');
                        blocker.id = 'lensa_single_tab_blocker';
                        blocker.style.cssText = `
                            position: fixed;
                            inset: 0;
                            background: rgba(0,0,0,0.85);
                            display: flex;
                            align-items: center;
                            justify-content: center;
                            z-index: 999999;
                            color: #fff;
                            font-family: system-ui, sans-serif;
                       `;
                        blocker.innerHTML = `
                            <div style="
                                background: #1f2937;
                                padding: 2rem 3rem;
                                border-radius: 1rem;
                                text-align: center;
                                max-width: 400px;
                                border: 1px solid #374151;
                                animation: fadeIn 0.3s ease-out;
                            ">
                                <div style="font-size: 4rem; margin-bottom: 1rem;">🚫</div>
                                <h3 style="margin-bottom: 0.5rem; font-size: 1.25rem;">Sesi Terbuka di Tab Lain</h3>
                                <p style="margin: 0.5rem 0 1rem; font-size: 0.9rem; opacity: 0.8;">Akun ini sedang digunakan di tab lain. Tab ini sekarang tidak aktif.</p>
                                <button id="lensa_use_this_tab" style="
                                    background: #f59e0b;
                                    color: #1a202c;
                                    border: none;
                                    padding: 0.75rem 1.5rem;
                                    border-radius: 0.5rem;
                                    font-weight: 600;
                                    font-size: 0.95rem;
                                    cursor: pointer;
                                    transition: background 0.2s;
                                ">Gunakan Tab Ini</button>
                            </div>
                        `;

                        blocker.addEventListener('click', (e) => {
                            if (e.target.id === 'lensa_use_this_tab' || e.target.parentElement.id === 'lensa_use_this_tab') {
                                window.location.reload();
                            }
                        });

                        document.body.appendChild(blocker);
                    };

                    const hideBlocker = () => {
                        if (blocker) {
                            blocker.remove();
                            blocker = null;
                        }
                    };

                    // BroadcastChannel for newer browsers
                    let channel = null;
                    try {
                        channel = new BroadcastChannel(CHANNEL_NAME);
                        channel.onmessage = (e) => {
                            if (e.data && e.data.tabId && e.data.tabId > (myTabId || 0)) {
                                showBlockedMessage();
                            }
                        };
                    } catch (e) {
                        // BroadcastChannel not supported
                    }

                    // Fallback: storage event listener
                    window.addEventListener('storage', (e) => {
                        if (e.key === STORAGE_KEY && e.newValue) {
                            try {
                                const data = JSON.parse(e.newValue);
                                if (data.tabId && data.tabId > (myTabId || 0)) {
                                    showBlockedMessage();
                                }
                            } catch (e) {}
                        }
                    });

                    // Initialize: claim this tab with unique timestamp
                    try {
                        myTabId = Date.now();
                        if (channel) {
                            channel.postMessage({ event: 'claim', tabId: myTabId });
                        }
                        localStorage.setItem(STORAGE_KEY, JSON.stringify({ event: 'claim', tabId: myTabId }));
                    } catch (e) {
                        // localStorage fallback
                    }

                    // Periodic refresh: update timestamp every 30 seconds
                    // to keep session alive and detect new tabs
                    setInterval(() => {
                        try {
                            const currentId = Date.now();
                            if (channel) {
                                channel.postMessage({ event: 'claim', tabId: currentId });
                            }
                            localStorage.setItem(STORAGE_KEY, JSON.stringify({ event: 'claim', tabId: currentId }));
                            myTabId = currentId;
                        } catch (e) {}
                    }, 30000);
                })();
            </script>
        @endauth
    </body>
</html>
