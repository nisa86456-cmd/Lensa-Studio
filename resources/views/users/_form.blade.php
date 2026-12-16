@use(App\Enums\UserRole)

<form method="POST" action="{{ $user->exists ? route('users.update', $user) : route('users.store') }}" class="space-y-6">
    @csrf
    @if ($user->exists)
        @method('PUT')
    @endif

    <div class="grid grid-cols-1 gap-x-6 gap-y-5 md:grid-cols-2">
        <x-field label="Nama" name="name">
            <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" required placeholder="Nama lengkap" class="form-input @error('name') border-rose-500/70 @enderror">
        </x-field>

        <x-field label="Alamat Email" name="email">
            <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}" required placeholder="nama@email.com" class="form-input @error('email') border-rose-500/70 @enderror">
        </x-field>

        <x-field label="Peran" name="role">
            <select id="role" name="role" required class="form-select @error('role') border-rose-500/70 @enderror">
                @foreach (UserRole::cases() as $case)
                    <option value="{{ $case->value }}" {{ old('role', $user->role?->value ?? UserRole::Admin->value) === $case->value ? 'selected' : '' }}>{{ $case->label() }}</option>
                @endforeach
            </select>
        </x-field>

        <x-field label="Kata Sandi" name="password" hint="{{ $user->exists ? 'Biarkan kosong bila tidak ingin mengganti.' : 'Minimal 8 karakter.' }}">
            <input type="password" id="password" name="password" {{ $user->exists ? '' : 'required' }} autocomplete="new-password" class="form-input @error('password') border-rose-500/70 @enderror">
        </x-field>

        <x-field label="Konfirmasi Kata Sandi" name="password_confirmation">
            <input type="password" id="password_confirmation" name="password_confirmation" {{ $user->exists ? '' : 'required' }} autocomplete="new-password" class="form-input">
        </x-field>
    </div>

    <div class="flex items-center justify-end gap-3 border-t border-neutral-800/70 pt-6">
        <x-button variant="secondary" :href="route('users.index')">Batal</x-button>
        <x-button>{{ $user->exists ? 'Simpan Perubahan' : 'Simpan Akun' }}</x-button>
    </div>
</form>
