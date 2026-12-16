@props(['label', 'icon', 'href' => '#', 'active' => false, 'disabled' => false])

@php
    $linkClasses = match (true) {
        $disabled => 'pointer-events-none text-neutral-600',
        $active => 'bg-amber-400/10 text-amber-300',
        default => 'text-neutral-400 hover:bg-neutral-800/60 hover:text-neutral-100',
    };
@endphp

<a
    href="{{ $disabled ? '#' : $href }}"
    @if ($disabled) aria-disabled="true" @endif
    {{ $attributes->merge(['class' => 'group flex items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium transition '.$linkClasses]) }}
>
    <x-icon :name="$icon" class="h-5 w-5 shrink-0"/>
    {{ $label }}
    @if ($disabled)
        <span class="ml-auto rounded-full bg-neutral-800/70 px-2 py-0.5 text-[10px] font-medium uppercase tracking-wide text-neutral-500">
            segera
        </span>
    @endif
</a>
