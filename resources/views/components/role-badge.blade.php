@props(['role'])
@use(App\Enums\UserRole)

@php
    $colorClasses = match ($role) {
        UserRole::SuperAdmin => 'bg-amber-400/10 text-amber-300 ring-amber-400/20',
        default => 'bg-sky-400/10 text-sky-300 ring-sky-400/20',
    };
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-medium ring-1 ring-inset '.$colorClasses]) }}>
    {{ $role->label() }}
</span>
