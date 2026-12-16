@props(['status'])
@use(App\Enums\BookingStatus)

@php
    $colorClasses = match ($status) {
        BookingStatus::Pending => 'bg-amber-400/10 text-amber-300 ring-amber-400/20',
        BookingStatus::Confirmed => 'bg-sky-400/10 text-sky-300 ring-sky-400/20',
        BookingStatus::Completed => 'bg-emerald-400/10 text-emerald-300 ring-emerald-400/20',
        BookingStatus::Cancelled => 'bg-rose-400/10 text-rose-300 ring-rose-400/20',
    };
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-medium ring-1 ring-inset '.$colorClasses]) }}>
    <span class="mr-1.5 h-1.5 w-1.5 rounded-full bg-current"></span>
    {{ $status->label() }}
</span>
