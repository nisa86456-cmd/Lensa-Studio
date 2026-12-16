<x-layouts.public title="Pesan Sesi Foto" :studio="$studio">
    <div class="mx-auto max-w-2xl">
        <div class="text-center">
            <h1 class="text-3xl font-bold tracking-tight text-neutral-50">Pesan Sesi Foto</h1>
            <p class="mt-2 text-sm leading-relaxed text-neutral-400">
                Isi formulir di bawah, tim {{ $studio['name'] }} akan menghubungi Anda untuk konfirmasi jadwal.
                Tidak perlu membuat akun.
            </p>
        </div>

        <div class="mt-8 rounded-2xl border border-neutral-800/70 bg-neutral-900/40 p-6 sm:p-8">
            <form method="POST" action="{{ route('booking.store') }}" class="grid grid-cols-1 gap-x-6 gap-y-5 sm:grid-cols-2">
                @csrf

                <x-field label="Nama Lengkap" name="name">
                    <input type="text" id="name" name="name" value="{{ old('name') }}" required placeholder="Nama Anda" class="form-input @error('name') border-rose-500/70 @enderror">
                </x-field>

                <x-field label="Nomor WhatsApp / Telepon" name="phone" hint="Kami menghubungi lewat nomor ini.">
                    <input type="tel" id="phone" name="phone" value="{{ old('phone') }}" required placeholder="081234567890" class="form-input @error('phone') border-rose-500/70 @enderror">
                </x-field>

                <x-field label="Alamat Email" name="email" hint="Opsional.">
                    <input type="email" id="email" name="email" value="{{ old('email') }}" placeholder="nama@email.com" class="form-input @error('email') border-rose-500/70 @enderror">
                </x-field>

                <x-field label="Paket Foto" name="package_id">
                    <select id="package_id" name="package_id" required data-package-prices="{{ $packages->mapWithKeys(fn ($package) => [$package->id => $package->price]) }}" class="form-select @error('package_id') border-rose-500/70 @enderror">
                        <option value="" disabled {{ old('package_id', $selectedPackageId) ? '' : 'selected' }}>Pilih paket foto</option>
                        @foreach ($packages as $package)
                            <option value="{{ $package->id }}" {{ (string) old('package_id', $selectedPackageId) === (string) $package->id ? 'selected' : '' }}>
                                {{ $package->name }} — @money($package->price)
                            </option>
                        @endforeach
                    </select>
                </x-field>

                <x-field label="Tanggal Sesi" name="session_date">
                    <input type="date" id="session_date" name="session_date" value="{{ old('session_date') }}" min="{{ now()->toDateString() }}" required class="form-input @error('session_date') border-rose-500/70 @enderror">
                </x-field>

                <x-field label="Jam Sesi" name="session_time">
                    <select id="session_time" name="session_time" required class="form-select @error('session_time') border-rose-500/70 @enderror">
                        <option value="" disabled {{ old('session_time') ? '' : 'selected' }}>Pilih jam</option>
                        @foreach (['09:00', '10:00', '11:00', '12:00', '13:00', '14:00', '15:00', '16:00', '17:00', '18:00', '19:00'] as $hour)
                            <option value="{{ $hour }}" {{ old('session_time') === $hour ? 'selected' : '' }}>{{ $hour }}</option>
                        @endforeach
                    </select>
                </x-field>

                <x-field label="Catatan" name="notes" hint="Opsional: lokasi, konsep, jumlah orang, dsb." class="sm:col-span-2">
                    <textarea id="notes" name="notes" rows="3" placeholder="Contoh: sesi outdoor di taman, berdua saja." class="form-textarea @error('notes') border-rose-500/70 @enderror">{{ old('notes') }}</textarea>
                </x-field>

                <div class="sm:col-span-2">
                    <div class="flex items-center justify-between rounded-xl border border-neutral-800 bg-neutral-950/70 px-4 py-3.5">
                        <span class="text-sm text-neutral-400">Estimasi biaya paket terpilih</span>
                        <span data-price-display class="text-base font-bold tracking-tight text-amber-300">&mdash;</span>
                    </div>
                    <p class="mt-2 text-xs text-neutral-500">Pembayaran diselesaikan bersama tim studio setelah jadwal dikonfirmasi.</p>
                </div>

                <div class="sm:col-span-2">
                    <label for="terms_agreed" class="flex cursor-pointer items-start gap-3 rounded-xl border border-neutral-800 bg-neutral-950/70 px-4 py-3.5 text-sm leading-relaxed text-neutral-400">
                        <input id="terms_agreed" type="checkbox" name="terms_agreed" value="1" @checked(old('terms_agreed')) required class="mt-0.5 h-4 w-4 shrink-0 rounded border-neutral-700 bg-neutral-950 text-amber-500 accent-amber-500 focus:ring-2 focus:ring-amber-500/30">
                            <span>
                                Saya telah membaca, memahami, dan menyetujui
                                <a href="{{ route('terms') }}" target="_blank" rel="noopener noreferrer" class="font-medium text-amber-300 underline-offset-4 hover:underline">Syarat &amp; Ketentuan (Term of Condition)</a>
                                {{ $studio['name'] }}, termasuk ketentuan jadwal, pembayaran, dan pembatalan.
                            </span>
                    </label>
                    @error('terms_agreed')
                        <p class="mt-2 flex items-center gap-1.5 text-sm text-rose-400">
                            <x-icon name="alert" class="h-4 w-4 shrink-0"/>
                            {{ $message }}
                        </p>
                    @enderror
                </div>

                <div class="sm:col-span-2">
                    <x-button class="w-full">
                        Kirim Permintaan Sesi
                        <x-icon name="arrow-right" class="h-4 w-4"/>
                    </x-button>
                </div>
            </form>
        </div>

        <p class="mt-6 text-center text-xs text-neutral-500">
            Sudah pernah memesan? Cukup isi nomor telepon yang sama &mdash; riwayat sesi Anda tetap terhubung.
        </p>
    </div>
</x-layouts.public>
