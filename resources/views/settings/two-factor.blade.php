<x-layouts.app title="Aktifkan 2FA">
    <x-page-header
        title="Aktifkan Autentikasi Dua Faktor"
        subtitle="Amankan akun Anda dengan kode OTP yang dikirim ke alamat email."
    />

    <div class="mx-auto mt-6 max-w-2xl">
        <x-panel class="p-6 sm:p-8">
            <h3 class="text-sm font-semibold text-neutral-100">1. Periksa email Anda</h3>
            <p class="mt-1 text-xs leading-relaxed text-neutral-500">
                Kode OTP telah dikirim ke <span class="font-medium text-neutral-300">{{ $email }}</span>. Kode berlaku selama 5 menit.
            </p>

            <h3 class="mt-8 text-sm font-semibold text-neutral-100">2. Masukkan kode 6 digit</h3>
            <form method="POST" action="{{ route('two-factor.confirm') }}" class="mt-3 space-y-4">
                @csrf

                <x-field label="Kode OTP" name="code" hint="Masukkan 6 digit angka dari email Anda.">
                    <input
                        id="code"
                        type="text"
                        name="code"
                        inputmode="numeric"
                        autocomplete="one-time-code"
                        maxlength="6"
                        required
                        autofocus
                        class="form-input text-center text-lg tracking-[0.5em] @error('code') border-rose-500/70 @enderror"
                    >
                </x-field>

                <x-button>Verifikasi &amp; Aktifkan</x-button>
            </form>

            <div class="mt-6 flex flex-wrap items-center gap-5 border-t border-neutral-800/70 pt-6">
                <form method="POST" action="{{ route('two-factor.setup.resend') }}">
                    @csrf
                    <x-button variant="secondary">Kirim ulang kode OTP</x-button>
                </form>

                <form method="POST" action="{{ route('two-factor.cancel') }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="text-sm font-medium text-neutral-400 underline-offset-4 transition hover:text-neutral-200 hover:underline">Batalkan aktivasi</button>
                </form>
            </div>
        </x-panel>
    </div>
</x-layouts.app>
