<x-layouts.guest title="Layar Terkunci">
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

                <h1 class="text-2xl font-semibold tracking-tight text-neutral-50">Layar terkunci</h1>
                <p class="mt-3 text-sm leading-relaxed text-neutral-400">
                    {{ session('status') ?? 'Sesi Anda berakhir otomatis karena tidak ada aktivitas selama 1 menit. Silakan masuk kembali untuk melanjutkan.' }}
                </p>

                <div class="mt-6 flex items-start gap-2.5 rounded-xl border border-neutral-800 bg-neutral-950/40 px-4 py-3 text-sm leading-relaxed text-neutral-400">
                    <x-icon name="shield" class="mt-0.5 h-4 w-4 shrink-0 text-amber-300"/>
                    <p>Demi keamanan, sesi aktif otomatis dikunci setelah 1 menit tanpa aktivitas.</p>
                </div>

                <x-button :href="route('login')" class="mt-8 w-full">
                    <x-icon name="arrow-right" class="h-4 w-4"/>
                    Masuk kembali
                </x-button>
            </div>
        </div>
    </div>
</x-layouts.guest>
