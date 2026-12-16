<x-layouts.public :title="$termsConfirmed ? 'Permintaan Terkirim' : 'Konfirmasi Syarat & Ketentuan'" :studio="$studio">
    <div class="mx-auto max-w-xl">
        @if (! $termsConfirmed)
            <div class="rounded-2xl border border-neutral-800/70 bg-neutral-900/40 p-8 sm:p-10">
                <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-amber-400/10 text-amber-300 ring-1 ring-inset ring-amber-400/20">
                    <x-icon name="shield" class="h-7 w-7"/>
                </span>

                <h1 class="mt-6 text-center text-2xl font-bold tracking-tight text-neutral-50">Konfirmasi Syarat &amp; Ketentuan</h1>
                <p class="mt-2 text-center text-sm leading-relaxed text-neutral-400">
                    Setujui Syarat &amp; Ketentuan {{ $studio['name'] }} untuk melihat rincian permintaan dan instruksi pembayaran.
                </p>

                <form method="POST" action="{{ route('booking.success.terms') }}" class="mt-8">
                    @csrf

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
                            {{ $studio['name'] }}.
                        </span>
                    </label>
                    @error('terms_agreed')
                        <p class="mt-2 flex items-center gap-1.5 text-sm text-rose-400">
                            <x-icon name="alert" class="h-4 w-4 shrink-0"/>
                            {{ $message }}
                        </p>
                    @enderror

                    <x-button class="mt-5 w-full">
                        Lihat Instruksi Pembayaran
                        <x-icon name="arrow-right" class="h-4 w-4"/>
                    </x-button>
                </form>
            </div>
        @else
            <div class="rounded-2xl border border-neutral-800/70 bg-neutral-900/40 p-8 text-center sm:p-10">
                <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-400/10 text-emerald-300 ring-1 ring-inset ring-emerald-400/20">
                    <x-icon name="check" class="h-7 w-7"/>
                </span>

                <h1 class="mt-6 text-2xl font-bold tracking-tight text-neutral-50">Permintaan Sesi Terkirim</h1>
                <p class="mt-2 text-sm leading-relaxed text-neutral-400">
                    Terima kasih, {{ $booking->client->name }}! Tim {{ $studio['name'] }} akan menghubungi Anda
                    di <span class="font-medium text-neutral-200">{{ $booking->client->phone }}</span> untuk konfirmasi jadwal.
                </p>

                <dl class="mt-8 space-y-3 rounded-xl border border-neutral-800 bg-neutral-950/70 px-5 py-5 text-left text-sm">
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-neutral-500">Nomor permintaan</dt>
                        <dd class="font-mono font-medium text-neutral-100">#{{ str_pad((string) $booking->id, 4, '0', STR_PAD_LEFT) }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-neutral-500">Paket</dt>
                        <dd class="font-medium text-neutral-100">{{ $booking->package->name }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-neutral-500">Jadwal sesi</dt>
                        <dd class="font-medium text-neutral-100">{{ $booking->session_date->translatedFormat('d F Y') }} &middot; {{ $booking->session_time->format('H.i') }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-neutral-500">Estimasi biaya</dt>
                        <dd class="font-semibold text-amber-300">@money($booking->price)</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-neutral-500">Status</dt>
                        <dd><x-status-badge :status="$booking->status"/></dd>
                    </div>
                </dl>

                <p class="mt-6 text-xs leading-relaxed text-neutral-500">
                    Simpan nomor permintaan ini sebagai referensi. Pembayaran dilakukan setelah jadwal dikonfirmasi oleh tim studio.
                </p>

                <div class="mt-8 flex flex-wrap items-center justify-center gap-3">
                    <x-button :href="route('home')">Kembali ke Beranda</x-button>
                    <x-button variant="secondary" :href="route('booking.create')">Pesan Sesi Lain</x-button>
                </div>
            </div>
        @endif
    </div>
</x-layouts.public>
