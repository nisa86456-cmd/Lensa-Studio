<x-layouts.guest title="Lupa Kata Sandi">
    <div class="flex min-h-screen items-center justify-center p-4 sm:p-6">
        <div class="relative w-full max-w-md overflow-hidden rounded-3xl border border-neutral-800/70 bg-neutral-900/60 p-8 shadow-2xl shadow-black/50 sm:p-10">
            <div class="pointer-events-none absolute -top-24 right-0 h-64 w-64 rounded-full bg-amber-400/10 blur-3xl"></div>

            <div class="relative">
                <div class="mb-8 flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-400/10 text-amber-300 ring-1 ring-inset ring-amber-400/20">
                        <x-icon name="lock" class="h-6 w-6"/>
                    </span>
                    <span class="text-lg font-semibold tracking-tight">{{ config('app.name') }}</span>
                </div>

                <h1 class="text-2xl font-semibold tracking-tight text-neutral-50">Lupa kata sandi?</h1>
                <p class="mt-1.5 text-sm leading-relaxed text-neutral-400">
                    Masukkan alamat email akun Anda. Kami akan mengirim tautan untuk mengatur ulang kata sandi.
                </p>

                @if (session('status'))
                    <div class="mt-6 flex items-start gap-2.5 rounded-xl border border-amber-400/30 bg-amber-400/10 px-4 py-3 text-sm leading-relaxed text-amber-200">
                        <x-icon name="clock" class="mt-0.5 h-4 w-4 shrink-0"/>
                        <p>{{ session('status') }}</p>
                    </div>
                @endif

                <form method="POST" action="{{ route('password.email') }}" class="mt-8 space-y-5">
                    @csrf

                    <div>
                        <label for="email" class="mb-2 block text-sm font-medium text-neutral-300">Alamat Email</label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-neutral-500">
                                <x-icon name="mail" class="h-4 w-4"/>
                            </span>
                            <input
                                id="email"
                                type="email"
                                name="email"
                                value="{{ old('email') }}"
                                required
                                autofocus
                                autocomplete="email"
                                placeholder="nama@email.com"
                                class="block w-full rounded-xl border border-neutral-800 bg-neutral-950/70 py-2.5 pl-10 pr-4 text-sm text-neutral-100 placeholder-neutral-600 transition focus:border-amber-500/70 focus:outline-none focus:ring-2 focus:ring-amber-500/20 @error('email') border-rose-500/70 focus:border-rose-500/70 focus:ring-rose-500/20 @enderror"
                            >
                        </div>
                        @error('email')
                            <p class="mt-2 flex items-center gap-1.5 text-sm text-rose-400">
                                <x-icon name="alert" class="h-4 w-4 shrink-0"/>
                                {{ $message }}
                            </p>
                        @enderror
                    </div>

                    <div>
                        <label for="terms_agreed" class="flex cursor-pointer items-start gap-3 rounded-xl border border-neutral-800 bg-neutral-950/70 px-4 py-3.5 text-sm leading-relaxed text-neutral-400">
                            <input
                                id="terms_agreed"
                                type="checkbox"
                                name="terms_agreed"
                                value="1"
                                @checked(old('terms_agreed'))
                                required
                                class="mt-0.5 h-4 w-4 shrink-0 rounded border-neutral-700 bg-neutral-950 text-amber-500 accent-amber-500 focus:ring-2 focus:ring-amber-500/30"
                            >
                            <span>
                                Saya telah membaca dan menyetujui
                                <a href="{{ route('terms') }}" target="_blank" rel="noopener noreferrer" class="font-medium text-amber-300 underline-offset-4 hover:underline">Syarat &amp; Ketentuan</a>
                                {{ config('app.name') }}.
                            </span>
                        </label>
                        @error('terms_agreed')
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
                        Kirim Tautan Pengaturan Ulang
                        <x-icon name="arrow-right" class="h-4 w-4 transition group-hover:translate-x-0.5"/>
                    </button>
                </form>

                <p class="mt-6 text-center text-sm text-neutral-500">
                    <a href="{{ route('login') }}" class="font-medium text-amber-300 underline-offset-4 transition hover:text-amber-200 hover:underline">Kembali ke halaman masuk</a>
                </p>
            </div>
        </div>
    </div>
</x-layouts.guest>
