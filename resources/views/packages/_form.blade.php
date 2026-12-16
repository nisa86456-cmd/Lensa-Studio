<form method="POST" action="{{ $package->exists ? route('packages.update', $package) : route('packages.store') }}" class="space-y-6">
    @csrf
    @if ($package->exists)
        @method('PUT')
    @endif

    <div class="grid grid-cols-1 gap-x-6 gap-y-5 md:grid-cols-2">
        <x-field label="Nama Paket" name="name" class="md:col-span-2">
            <input type="text" id="name" name="name" value="{{ old('name', $package->name) }}" required placeholder="Contoh: Paket Prewedding" class="form-input @error('name') border-rose-500/70 @enderror">
        </x-field>

        <x-field label="Deskripsi" name="description" class="md:col-span-2">
            <textarea id="description" name="description" rows="3" placeholder="Isi paket: jumlah foto, jumlah outfit, cetakan, dsb." class="form-textarea @error('description') border-rose-500/70 @enderror">{{ old('description', $package->description) }}</textarea>
        </x-field>

        <x-field label="Harga (Rp)" name="price">
            <input type="number" id="price" name="price" value="{{ old('price', $package->price) }}" min="0" step="1000" required placeholder="750000" class="form-input @error('price') border-rose-500/70 @enderror">
        </x-field>

        <x-field label="Durasi Sesi" name="duration_minutes">
            <select id="duration_minutes" name="duration_minutes" required class="form-select @error('duration_minutes') border-rose-500/70 @enderror">
                @foreach ([30 => '30 menit', 60 => '1 jam', 90 => '1 jam 30 menit', 120 => '2 jam', 180 => '3 jam', 240 => '4 jam'] as $minutes => $label)
                    <option value="{{ $minutes }}" {{ (string) old('duration_minutes', $package->duration_minutes ?? 120) === (string) $minutes ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
        </x-field>

        <x-field name="is_active" class="md:col-span-2">
            <label for="is_active" class="flex cursor-pointer items-center gap-3 rounded-xl border border-neutral-800 bg-neutral-950/70 px-4 py-3.5 transition hover:border-neutral-700">
                <input type="checkbox" id="is_active" name="is_active" value="1" {{ old('is_active', $package->exists ? $package->is_active : true) ? 'checked' : '' }} class="form-checkbox">
                <span class="text-sm text-neutral-200">Paket aktif dan bisa dipilih saat membuat booking</span>
            </label>
        </x-field>
    </div>

    <div class="flex items-center justify-end gap-3 border-t border-neutral-800/70 pt-6">
        <x-button variant="secondary" :href="route('packages.index')">Batal</x-button>
        <x-button>{{ $package->exists ? 'Simpan Perubahan' : 'Simpan Paket' }}</x-button>
    </div>
</form>
