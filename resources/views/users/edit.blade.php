<x-layouts.app title="Ubah Pengguna">
    <div class="mx-auto max-w-3xl">
        <x-page-header title="Ubah Pengguna" subtitle="Sesuaikan detail akun {{ $user->name }}."/>

        <x-panel class="mt-6 p-6 sm:p-8">
            @include('users._form')
        </x-panel>
    </div>
</x-layouts.app>
