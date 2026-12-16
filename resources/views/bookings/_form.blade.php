@use(App\Enums\BookingStatus)

<form method="POST" action="{{ $booking->exists ? route('bookings.update', $booking) : route('bookings.store') }}" class="space-y-6">
    @csrf
    @if ($booking->exists)
        @method('PUT')
    @endif

    <div class="grid grid-cols-1 gap-x-6 gap-y-5 md:grid-cols-2">
        <x-field label="Klien" name="client_id">
            <select id="client_id" name="client_id" required class="form-select @error('client_id') border-rose-500/70 @enderror">
                <option value="" disabled {{ old('client_id', $booking->client_id) ? '' : 'selected' }}>Pilih klien</option>
                @foreach ($clients as $client)
                    <option value="{{ $client->id }}" {{ (string) old('client_id', $booking->client_id) === (string) $client->id ? 'selected' : '' }}>{{ $client->name }}</option>
                @endforeach
            </select>
            <p class="mt-2 text-xs text-neutral-500">
                Belum terdaftar?
                <a href="{{ route('clients.create') }}" class="font-medium text-amber-300/90 transition hover:text-amber-300">Tambah klien baru</a>
                terlebih dahulu.
            </p>
        </x-field>

        <x-field label="Paket Foto" name="package_id">
            <select id="package_id" name="package_id" required data-package-prices='{{ json_encode($packages->pluck('price', 'id')) }}' class="form-select @error('package_id') border-rose-500/70 @enderror">
                <option value="" disabled {{ old('package_id', $booking->package_id) ? '' : 'selected' }}>Pilih paket</option>
                @foreach ($packages as $package)
                    <option value="{{ $package->id }}" {{ (string) old('package_id', $booking->package_id) === (string) $package->id ? 'selected' : '' }}>{{ $package->name }}</option>
                @endforeach
            </select>
        </x-field>

        <x-field label="Tanggal Sesi" name="session_date">
            <input type="date" id="session_date" name="session_date" value="{{ old('session_date', $booking->session_date?->toDateString()) }}" required class="form-input @error('session_date') border-rose-500/70 @enderror">
        </x-field>

        <x-field label="Jam Sesi" name="session_time" hint="Jam operasional studio 09.00–17.00.">
            <input type="time" id="session_time" name="session_time" value="{{ old('session_time', $booking->session_time?->format('H:i')) }}" required class="form-input @error('session_time') border-rose-500/70 @enderror">
        </x-field>

        <x-field label="Harga (Rp)" name="price" hint="Terisi otomatis mengikuti paket, tetap dapat disesuaikan.">
            <input type="number" id="price" name="price" value="{{ old('price', $booking->price) }}" min="0" step="1000" required data-price-input class="form-input @error('price') border-rose-500/70 @enderror">
        </x-field>

        <x-field label="Status" name="status">
            <select id="status" name="status" required class="form-select @error('status') border-rose-500/70 @enderror">
                @foreach (BookingStatus::cases() as $case)
                    <option value="{{ $case->value }}" {{ old('status', $booking->status?->value ?? BookingStatus::Pending->value) === $case->value ? 'selected' : '' }}>{{ $case->label() }}</option>
                @endforeach
            </select>
        </x-field>

        <x-field label="Catatan" name="notes" class="md:col-span-2">
            <textarea id="notes" name="notes" rows="3" placeholder="Permintaan khusus, lokasi sesi, jumlah outfit, dsb." class="form-textarea @error('notes') border-rose-500/70 @enderror">{{ old('notes', $booking->notes) }}</textarea>
        </x-field>
    </div>

    <div class="flex items-center justify-end gap-3 border-t border-neutral-800/70 pt-6">
        <x-button variant="secondary" :href="route('bookings.index')">Batal</x-button>
        <x-button>{{ $booking->exists ? 'Simpan Perubahan' : 'Simpan Booking' }}</x-button>
    </div>
</form>
