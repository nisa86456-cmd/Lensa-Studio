<form method="POST" action="{{ $client->exists ? route('clients.update', $client) : route('clients.store') }}" class="space-y-6">
    @csrf
    @if ($client->exists)
        @method('PUT')
    @endif

    <div class="grid grid-cols-1 gap-x-6 gap-y-5 md:grid-cols-2">
        <x-field label="Nama Klien" name="name">
            <input type="text" id="name" name="name" value="{{ old('name', $client->name) }}" required placeholder="Contoh: Rina Kartika" class="form-input @error('name') border-rose-500/70 @enderror">
        </x-field>

        <x-field label="Nomor Telepon" name="phone" hint="Format bebas, contoh 081234567890.">
            <input type="tel" id="phone" name="phone" value="{{ old('phone', $client->phone) }}" required placeholder="081234567890" class="form-input @error('phone') border-rose-500/70 @enderror">
        </x-field>

        <x-field label="Alamat Email" name="email">
            <input type="email" id="email" name="email" value="{{ old('email', $client->email) }}" placeholder="nama@email.com" class="form-input @error('email') border-rose-500/70 @enderror">
        </x-field>

        <x-field label="Alamat" name="address">
            <input type="text" id="address" name="address" value="{{ old('address', $client->address) }}" placeholder="Jalan, nomor, kota" class="form-input @error('address') border-rose-500/70 @enderror">
        </x-field>

        <x-field label="Catatan" name="notes" class="md:col-span-2">
            <textarea id="notes" name="notes" rows="3" placeholder="Preferensi gaya foto, riwayat sesi, dsb." class="form-textarea @error('notes') border-rose-500/70 @enderror">{{ old('notes', $client->notes) }}</textarea>
        </x-field>
    </div>

    <div class="flex items-center justify-end gap-3 border-t border-neutral-800/70 pt-6">
        <x-button variant="secondary" :href="route('clients.index')">Batal</x-button>
        <x-button>{{ $client->exists ? 'Simpan Perubahan' : 'Simpan Klien' }}</x-button>
    </div>
</form>
