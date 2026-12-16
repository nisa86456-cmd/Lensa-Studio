<x-layouts.app title="Ubah Paket Foto">
    <div class="mx-auto max-w-3xl">
        <x-page-header title="Ubah Paket Foto" subtitle="Sesuaikan detail paket {{ $package->name }}."/>

        <x-panel class="mt-6 p-6 sm:p-8">
            @include('packages._form')
        </x-panel>
    </div>
</x-layouts.app>
