<x-layouts.guest title="Login Diverifikasi">
    <div class="flex min-h-screen items-center justify-center p-4 sm:p-6">
        <div class="relative w-full max-w-md overflow-hidden rounded-3xl border border-neutral-800/70 bg-neutral-900/60 p-8 shadow-2xl shadow-black/50 sm:p-10">
            <div class="pointer-events-none absolute -top-24 right-0 h-64 w-64 rounded-full bg-emerald-400/10 blur-3xl"></div>

            <div class="relative">
                <div class="mb-8 flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-400/10 text-emerald-300 ring-1 ring-inset ring-emerald-400/20">
                        <x-icon name="check" class="h-6 w-6"/>
                    </span>
                    <span class="text-lg font-semibold tracking-tight">{{ config('app.name') }}</span>
                </div>

                <h1 class="text-2xl font-semibold tracking-tight text-neutral-50">Login berhasil diverifikasi</h1>
                <p class="mt-3 text-sm leading-relaxed text-neutral-400">
                    Percobaan login telah diverifikasi dan kode OTP 6 digit telah dikirim ke
                    <span class="font-medium text-neutral-300">{{ $email }}</span>.
                    Kembali ke tab tempat Anda memulai login; halaman tersebut akan otomatis beralih ke formulir kode OTP.
                </p>

                <div class="mt-6 flex items-start gap-2.5 rounded-xl border border-neutral-800 bg-neutral-950/40 px-4 py-3 text-sm leading-relaxed text-neutral-400">
                    <x-icon name="shield" class="mt-0.5 h-4 w-4 shrink-0 text-amber-300"/>
                    <p>Demi keamanan, kode OTP hanya berlaku selama 5 menit dan tidak boleh dibagikan kepada siapa pun.</p>
                </div>

                <p class="mt-8 text-center text-sm text-neutral-500">
                    Tab ini boleh ditutup.
                </p>
            </div>
        </div>
    </div>
</x-layouts.guest>
