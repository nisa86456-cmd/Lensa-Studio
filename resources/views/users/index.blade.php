<x-layouts.app title="Kelola Pengguna">
    <x-page-header
        title="Kelola Pengguna"
        subtitle="Akun staf yang dapat mengakses panel studio."
    >
        <x-button :href="route('users.create')">
            <x-icon name="plus" class="h-4 w-4"/>
            Tambah Pengguna
        </x-button>
    </x-page-header>

    <x-panel class="mt-6">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b border-neutral-800/70 text-xs font-medium uppercase tracking-wider text-neutral-500">
                        <th scope="col" class="px-6 py-3.5 font-medium">Nama</th>
                        <th scope="col" class="px-3 py-3.5 font-medium">Email</th>
                        <th scope="col" class="px-3 py-3.5 font-medium">Peran</th>
                        <th scope="col" class="px-3 py-3.5 font-medium">Dibuat</th>
                        <th scope="col" class="px-6 py-3.5 text-right font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-800/60">
                    @forelse ($users as $user)
                        <tr class="transition hover:bg-neutral-800/30">
                            <td class="px-6 py-4 font-medium text-neutral-100">{{ $user->name }}</td>
                            <td class="px-3 py-4 text-neutral-400">{{ $user->email }}</td>
                            <td class="px-3 py-4">
                                <x-role-badge :role="$user->role"/>
                            </td>
                            <td class="px-3 py-4 text-neutral-400">{{ $user->created_at->translatedFormat('d M Y') }}</td>
                            <td class="px-6 py-4">
                                <div class="flex items-center justify-end gap-2">
                                    <x-icon-button :href="route('users.edit', $user)" title="Ubah pengguna">
                                        <x-icon name="pencil" class="h-4 w-4"/>
                                    </x-icon-button>

                                    @unless ($user->is(auth()->user()))
                                        <form method="POST" action="{{ route('users.destroy', $user) }}" data-confirm="Hapus akun {{ $user->name }}?">
                                            @csrf
                                            @method('DELETE')
                                            <x-icon-button variant="danger" title="Hapus pengguna">
                                                <x-icon name="trash" class="h-4 w-4"/>
                                            </x-icon-button>
                                        </form>
                                    @endunless
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <x-empty
                                    icon="users"
                                    title="Belum ada pengguna"
                                    description="Akun staf yang dibuat akan tampil di sini."
                                />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-pagination :paginator="$users"/>
    </x-panel>
</x-layouts.app>
