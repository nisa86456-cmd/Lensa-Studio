<x-layouts.app title="Tambah Klien">
    <div class="mx-auto max-w-3xl">
        <x-page-header title="Tambah Klien" subtitle="Daftarkan klien sebelum membuat bookingnya."/>

        <x-panel class="mt-6 p-6 sm:p-8">
            @include('clients._form')
        </x-panel>
    </div>
</x-layouts.app>
