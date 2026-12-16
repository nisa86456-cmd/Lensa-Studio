<x-layouts.app title="Tambah Booking">
    <div class="mx-auto max-w-3xl">
        <x-page-header title="Tambah Booking" subtitle="Catat jadwal sesi baru ke agenda studio."/>

        <x-panel class="mt-6 p-6 sm:p-8">
            @include('bookings._form')
        </x-panel>
    </div>
</x-layouts.app>
