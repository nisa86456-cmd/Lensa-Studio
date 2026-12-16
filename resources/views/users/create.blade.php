<x-layouts.app title="Tambah Pengguna">
    <div class="mx-auto max-w-3xl">
        <x-page-header title="Tambah Pengguna" subtitle="Buat akun staf untuk mengelola studio."/>

        <x-panel class="mt-6 p-6 sm:p-8">
            @include('users._form')
        </x-panel>
    </div>
</x-layouts.app>
