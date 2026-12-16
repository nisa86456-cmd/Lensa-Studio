<x-layouts.app title="Ubah Klien">
    <div class="mx-auto max-w-3xl">
        <x-page-header title="Ubah Klien" subtitle="Sesuaikan data kontak {{ $client->name }}."/>

        <x-panel class="mt-6 p-6 sm:p-8">
            @include('clients._form')
        </x-panel>
    </div>
</x-layouts.app>
