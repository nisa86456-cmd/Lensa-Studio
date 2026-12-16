<x-layouts.app title="Pengaturan">
    <x-page-header
        title="Pengaturan"
        subtitle="Identitas studio dan keamanan akun Anda."
    />

    <div class="mx-auto mt-6 max-w-3xl space-y-6">
        {{-- Profil studio --}}
        <x-panel class="p-6 sm:p-8">
            <h3 class="text-sm font-semibold text-neutral-100">Profil Studio</h3>
            <p class="mt-1 text-xs text-neutral-500">Identitas ini tercetak pada halaman laporan.</p>

            <form method="POST" action="{{ route('settings.update') }}" class="mt-5 grid grid-cols-1 gap-x-6 gap-y-5 md:grid-cols-2">
                @csrf
                @method('PUT')

                <x-field label="Nama Studio" name="studio_name" class="md:col-span-2">
                    <input type="text" id="studio_name" name="studio_name" value="{{ old('studio_name', $studio['name']) }}" required class="form-input @error('studio_name') border-rose-500/70 @enderror">
                </x-field>

                <x-field label="Nomor Telepon" name="studio_phone">
                    <input type="tel" id="studio_phone" name="studio_phone" value="{{ old('studio_phone', $studio['phone']) }}" placeholder="081234567890" class="form-input @error('studio_phone') border-rose-500/70 @enderror">
                </x-field>

                <x-field label="Alamat Email" name="studio_email">
                    <input type="email" id="studio_email" name="studio_email" value="{{ old('studio_email', $studio['email']) }}" placeholder="studio@email.com" class="form-input @error('studio_email') border-rose-500/70 @enderror">
                </x-field>

                <x-field label="Alamat Studio" name="studio_address" class="md:col-span-2">
                    <textarea id="studio_address" name="studio_address" rows="2" placeholder="Jalan, nomor, kota" class="form-textarea @error('studio_address') border-rose-500/70 @enderror">{{ old('studio_address', $studio['address']) }}</textarea>
                </x-field>

                <div class="flex items-center justify-end md:col-span-2">
                    <x-button>Simpan Profil</x-button>
                </div>
            </form>
        </x-panel>

        {{-- Kata sandi --}}
        <x-panel class="p-6 sm:p-8">
            <h3 class="text-sm font-semibold text-neutral-100">Kata Sandi</h3>
            <p class="mt-1 text-xs text-neutral-500">Ganti kata sandi untuk akun {{ auth()->user()->email }}.</p>

            <form method="POST" action="{{ route('settings.password') }}" class="mt-5 space-y-5">
                @csrf
                @method('PUT')

                <x-field label="Kata Sandi Saat Ini" name="current_password">
                    <input type="password" id="current_password" name="current_password" required autocomplete="current-password" class="form-input @error('current_password') border-rose-500/70 @enderror">
                </x-field>

                <x-field label="Kata Sandi Baru" name="password" hint="Minimal 8 karakter.">
                    <input type="password" id="password" name="password" required autocomplete="new-password" class="form-input @error('password') border-rose-500/70 @enderror">
                </x-field>

                <x-field label="Konfirmasi Kata Sandi Baru" name="password_confirmation">
                    <input type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password" class="form-input">
                </x-field>

                <div class="flex items-center justify-end">
                    <x-button>Perbarui Kata Sandi</x-button>
                </div>
            </form>
        </x-panel>

        {{-- Autentikasi dua faktor --}}
        <x-panel class="p-6 sm:p-8">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h3 class="text-sm font-semibold text-neutral-100">Autentikasi Dua Faktor</h3>
                    <p class="mt-1 text-xs text-neutral-500">Gunakan kode OTP yang dikirim ke alamat email Anda untuk mengamankan akun.</p>
                </div>

                @if (auth()->user()->hasTwoFactorAuthenticationEnabled())
                    <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-500/40 bg-emerald-500/10 px-3 py-1 text-xs font-semibold text-emerald-300">
                        <x-icon name="check" class="h-3.5 w-3.5"/>
                        Aktif
                    </span>
                @else
                    <span class="inline-flex items-center gap-1.5 rounded-full border border-neutral-700 bg-neutral-800/60 px-3 py-1 text-xs font-semibold text-neutral-400">
                        Nonaktif
                    </span>
                @endif
            </div>

            @if (! auth()->user()->hasTwoFactorAuthenticationEnabled())
                <div class="mt-5 rounded-xl border border-neutral-800/70 bg-neutral-950/40 px-4 py-3 text-sm leading-relaxed text-neutral-400">
                    Setelah aktif, Anda perlu memasukkan kode OTP dari email setiap kali masuk.
                </div>

                <form method="POST" action="{{ route('two-factor.enable') }}" class="mt-5">
                    @csrf
                    <x-button>
                        <x-icon name="shield" class="h-4 w-4"/>
                        Aktifkan OTP Email
                    </x-button>
                </form>
            @else
                <div class="mt-6 border-t border-neutral-800/70 pt-6">
                    <form method="POST" action="{{ route('two-factor.disable') }}" class="max-w-md space-y-4" data-confirm="Nonaktifkan autentikasi dua faktor?">
                        @csrf
                        @method('DELETE')

                        <div>
                            <label for="disable_password" class="mb-2 block text-sm font-medium text-neutral-300">Kata Sandi Saat Ini</label>
                            <input
                                id="disable_password"
                                type="password"
                                name="current_password"
                                required
                                autocomplete="current-password"
                                class="form-input @error('current_password') border-rose-500/70 @enderror"
                            >
                            @error('current_password')
                                <p class="mt-2 flex items-center gap-1.5 text-sm text-rose-400">
                                    <x-icon name="alert" class="h-4 w-4 shrink-0"/>
                                    {{ $message }}
                                </p>
                            @enderror
                        </div>

                        <x-button variant="danger">Nonaktifkan 2FA</x-button>
                    </form>
                </div>
            @endif
        </x-panel>
    </div>
</x-layouts.app>
