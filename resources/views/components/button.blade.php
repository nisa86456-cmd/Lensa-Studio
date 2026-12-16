@props(['variant' => 'primary', 'href' => null])

@php
    $variantClasses = match ($variant) {
        'secondary' => 'border border-neutral-700 text-neutral-300 hover:border-neutral-600 hover:bg-neutral-800/70 hover:text-neutral-100 focus:ring-amber-400/30',
        'success' => 'border border-emerald-500/40 text-emerald-300 hover:bg-emerald-500/10 focus:ring-emerald-500/30',
        'danger' => 'border border-rose-500/40 text-rose-300 hover:bg-rose-500/10 focus:ring-rose-500/30',
        default => 'bg-amber-400 text-neutral-950 shadow-lg shadow-amber-400/10 hover:bg-amber-300 focus:ring-amber-400/40',
    };

    $classes = 'inline-flex items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold transition focus:outline-none focus:ring-2 active:scale-[0.99] '.$variantClasses;
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
@else
    <button {{ $attributes->merge(['type' => 'submit', 'class' => $classes]) }}>{{ $slot }}</button>
@endif
