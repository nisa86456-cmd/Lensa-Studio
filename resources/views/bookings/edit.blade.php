<x-layouts.app title="Ubah Booking">
    <div class="mx-auto max-w-3xl">
        <x-page-header title="Ubah Booking" subtitle="Sesuaikan detail booking {{ $booking->client->name }}."/>

        <x-panel class="mt-6 p-6 sm:p-8">
            @include('bookings._form')
        </x-panel>
    </div>
</x-layouts.app>
