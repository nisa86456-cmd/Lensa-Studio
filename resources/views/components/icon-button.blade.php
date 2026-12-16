@props(['variant' => 'neutral', 'href' => null])

@php
    $variantClasses = match ($variant) {
        'success' => 'border-emerald-500/30 text-emerald-400/80 hover:border-emerald-500/60 hover:text-emerald-300 focus:ring-emerald-500/30',
        'danger' => 'border-rose-500/30 text-rose-400/80 hover:border-rose-500/60 hover:text-rose-300 focus:ring-rose-500/30',
        default => 'border-neutral-800 text-neutral-400 hover:border-neutral-600 hover:text-neutral-100 focus:ring-amber-400/30',
    };

    $classes = 'flex h-8 w-8 items-center justify-center rounded-lg border transition focus:outline-none focus:ring-2 '.$variantClasses;
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
@else
    <button {{ $attributes->merge(['type' => 'submit', 'class' => $classes]) }}>{{ $slot }}</button>
@endif
