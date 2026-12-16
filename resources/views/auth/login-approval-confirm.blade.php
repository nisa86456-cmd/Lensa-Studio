<x-layouts.guest :title="$action === 'approve' ? 'Konfirmasi Login' : 'Batalkan Login'">
    <div class="flex min-h-screen items-center justify-center p-4 sm:p-6">
        <div class="relative w-full max-w-md overflow-hidden rounded-3xl border border-neutral-800/70 bg-neutral-900/60 p-8 shadow-2xl shadow-black/50 sm:p-10">
            <div class="pointer-events-none absolute -top-24 right-0 h-64 w-64 rounded-full {{ $action === 'approve' ? 'bg-emerald-400/10' : 'bg-rose-400/10' }} blur-3xl"></div>

            <div class="relative">
                <div class="mb-8 flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl {{ $action === 'approve' ? 'bg-emerald-400/10 text-emerald-300 ring-emerald-400/20' : 'bg-rose-400/10 text-rose-300 ring-rose-400/20' }} ring-1 ring-inset">
                        <x-icon :name="$action === 'approve' ? 'shield' : 'alert'" class="h-6 w-6"/>
                    </span>
                    <span class="text-lg font-semibold tracking-tight">{{ config('app.name') }}</span>
                </div>

                <h1 class="text-2xl font-semibold tracking-tight text-neutral-50">
                    {{ $action === 'approve' ? 'Konfirmasi percobaan login' : 'Batalkan percobaan login' }}
                </h1>
                <p class="mt-1.5 text-sm leading-relaxed text-neutral-400">
                    @if ($action === 'approve')
                        Pastikan detail di bawah ini sesuai dengan aktivitas Anda sebelum melanjutkan verifikasi.
                    @else
                        Percobaan login akan dibatalkan dan kode OTP yang terkait tidak dapat digunakan.
                    @endif
                </p>

                <div class="mt-6 space-y-2.5 rounded-xl border border-neutral-800 bg-neutral-950/40 px-4 py-4 text-sm leading-relaxed">
                    <div class="flex justify-between gap-4">
                        <span class="text-neutral-500">Email</span>
                        <span class="break-all text-right font-medium text-neutral-200">{{ $email }}</span>
                    </div>
                    <div class="flex justify-between gap-4">
                        <span class="text-neutral-500">Waktu</span>
                        <span class="text-right text-neutral-300">{{ $attemptedAt->format('d M Y, H:i') }}</span>
                    </div>
                    <div class="flex justify-between gap-4">
                        <span class="text-neutral-500">Alamat IP</span>
                        <span class="text-right text-neutral-300">{{ $ipAddress ?: 'Tidak diketahui' }}</span>
                    </div>
                    <div class="flex justify-between gap-4">
                        <span class="shrink-0 text-neutral-500">Perangkat</span>
                        <span class="break-words text-right text-neutral-300">{{ $userAgent ?: 'Tidak diketahui' }}</span>
                    </div>
                </div>

                <p class="mt-4 flex items-start gap-2 text-xs leading-relaxed text-neutral-500">
                    <x-icon name="clock" class="mt-0.5 h-3.5 w-3.5 shrink-0"/>
                    Tautan ini berlaku {{ $expiresInMinutes }} menit dan hanya dapat digunakan satu kali.
                </p>

                <form method="POST" action="{{ $action === 'approve' ? route('login.approval.approve', ['token' => $token]) : route('login.approval.reject', ['token' => $token]) }}" class="mt-6">
                    @csrf
                    <button
                        type="submit"
                        class="flex w-full items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold shadow-lg transition focus:outline-none focus:ring-2 active:scale-[0.99] {{ $action === 'approve' ? 'bg-emerald-400 text-neutral-950 shadow-emerald-400/10 hover:bg-emerald-300 focus:ring-emerald-400/40' : 'bg-rose-500 text-white shadow-rose-500/10 hover:bg-rose-400 focus:ring-rose-400/40' }}"
                    >
                        {{ $action === 'approve' ? 'Ya, verifikasi login' : 'Ya, batalkan login' }}
                        <x-icon name="arrow-right" class="h-4 w-4"/>
                    </button>
                </form>

                <p class="mt-6 text-center text-sm text-neutral-500">
                    <a
                        href="{{ $action === 'approve' ? route('login.approval.confirm-reject', ['token' => $token]) : route('login.approval.confirm-approve', ['token' => $token]) }}"
                        class="font-medium text-amber-300 underline-offset-4 transition hover:text-amber-200 hover:underline"
                    >
                        {{ $action === 'approve' ? 'Bukan, batalkan login' : 'Kembali ke konfirmasi login' }}
                    </a>
                </p>
            </div>
        </div>
    </div>
</x-layouts.guest>
