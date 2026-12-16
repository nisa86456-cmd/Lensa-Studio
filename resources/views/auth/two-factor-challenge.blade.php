<x-layouts.guest title="Verifikasi Dua Faktor">
    <div class="flex min-h-screen items-center justify-center p-4 sm:p-6">
        <div class="relative w-full max-w-md overflow-hidden rounded-3xl border border-neutral-800/70 bg-neutral-900/60 p-8 shadow-2xl shadow-black/50 sm:p-10">
            <div class="pointer-events-none absolute -top-24 right-0 h-64 w-64 rounded-full bg-amber-400/10 blur-3xl"></div>

            <div class="relative">
                <div class="mb-8 flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-400/10 text-amber-300 ring-1 ring-inset ring-amber-400/20">
                        <x-icon name="shield" class="h-6 w-6"/>
                    </span>
                    <span class="text-lg font-semibold tracking-tight">{{ config('app.name') }}</span>
                </div>

                @if (session('status'))
                    <div class="mb-6 flex items-start gap-2.5 rounded-xl border border-amber-400/30 bg-amber-400/10 px-4 py-3 text-sm leading-relaxed text-amber-200">
                        <x-icon name="clock" class="mt-0.5 h-4 w-4 shrink-0"/>
                        <p>{{ session('status') }}</p>
                    </div>
                @endif

                @unless ($approved)
                    <h1 class="text-2xl font-semibold tracking-tight text-neutral-50">Menunggu persetujuan</h1>
                    <p class="mt-1.5 text-sm leading-relaxed text-neutral-400">
                        Kami telah mengirim email berisi detail login dan dua tombol konfirmasi ke
                        <span class="font-medium text-neutral-300">{{ $email }}</span>.
                    </p>

                    <div class="mt-6 space-y-3 rounded-xl border border-neutral-800 bg-neutral-950/40 px-4 py-4 text-sm leading-relaxed text-neutral-400">
                        <p>1. Buka email dari {{ config('app.name') }}.</p>
                        <p>2. Tekan tombol <span class="font-medium text-emerald-300">Ya, Itu Saya</span> jika Anda mengenali percobaan login ini.</p>
                        <p>3. Kode OTP 6 digit akan dikirim ke email Anda.</p>
                    </div>

                    <form method="GET" action="{{ route('two-factor.challenge') }}" class="mt-5">
                        <button
                            type="submit"
                            class="w-full rounded-xl border border-neutral-800 bg-neutral-950/40 px-4 py-2.5 text-sm font-medium text-neutral-300 transition hover:border-neutral-700 hover:text-neutral-100 focus:outline-none focus:ring-2 focus:ring-amber-400/30"
                        >
                            Muat ulang status
                        </button>
                    </form>

                    <p class="mt-6 text-center text-sm text-neutral-500">
                        <a href="{{ route('login') }}" class="font-medium text-amber-300 underline-offset-4 transition hover:text-amber-200 hover:underline">Kembali ke halaman masuk</a>
                    </p>

                    <script>
                        window.setTimeout(function () {
                            window.location.reload();
                        }, 5000);
                    </script>
                @else
                    <h1 class="text-2xl font-semibold tracking-tight text-neutral-50">Verifikasi dua faktor</h1>
                    <p class="mt-1.5 text-sm leading-relaxed text-neutral-400">
                        Masukkan kode OTP 6 digit yang kami kirim ke <span class="font-medium text-neutral-300">{{ $email }}</span>.
                    </p>

                    <form method="POST" action="{{ route('two-factor.verify') }}" class="mt-8 space-y-5">
                        @csrf

                        <div>
                            <label for="code" class="mb-2 block text-sm font-medium text-neutral-300">Kode OTP</label>
                            <input
                                id="code"
                                type="text"
                                name="code"
                                inputmode="numeric"
                                autocomplete="one-time-code"
                                maxlength="6"
                                autofocus
                                placeholder="000000"
                                class="block w-full rounded-xl border border-neutral-800 bg-neutral-950/70 px-4 py-3 text-center text-lg tracking-[0.5em] text-neutral-100 placeholder-neutral-700 transition focus:border-amber-500/70 focus:outline-none focus:ring-2 focus:ring-amber-500/20 @error('code') border-rose-500/70 focus:border-rose-500/70 focus:ring-rose-500/20 @enderror"
                            >
                            @error('code')
                                <p class="mt-2 flex items-center gap-1.5 text-sm text-rose-400">
                                    <x-icon name="alert" class="h-4 w-4 shrink-0"/>
                                    {{ $message }}
                                </p>
                            @enderror
                        </div>

                        <button
                            type="submit"
                            class="group flex w-full items-center justify-center gap-2 rounded-xl bg-amber-400 px-4 py-2.5 text-sm font-semibold text-neutral-950 shadow-lg shadow-amber-400/10 transition hover:bg-amber-300 focus:outline-none focus:ring-2 focus:ring-amber-400/40 active:scale-[0.99]"
                        >
                            Verifikasi
                            <x-icon name="arrow-right" class="h-4 w-4 transition group-hover:translate-x-0.5"/>
                        </button>
                    </form>

                    <form method="POST" action="{{ route('two-factor.resend') }}" class="mt-5">
                        @csrf
                        <button
                            type="submit"
                            class="w-full rounded-xl border border-neutral-800 bg-neutral-950/40 px-4 py-2.5 text-sm font-medium text-neutral-300 transition hover:border-neutral-700 hover:text-neutral-100 focus:outline-none focus:ring-2 focus:ring-amber-400/30"
                        >
                            Kirim ulang kode OTP
                        </button>
                    </form>

                    <p class="mt-6 text-center text-sm text-neutral-500">
                        <a href="{{ route('login') }}" class="font-medium text-amber-300 underline-offset-4 transition hover:text-amber-200 hover:underline">Kembali ke halaman masuk</a>
                    </p>
                @endunless
            </div>
        </div>
    </div>
</x-layouts.guest>
