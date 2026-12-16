@props(['label', 'value', 'icon', 'hint' => null])

<div {{ $attributes->merge(['class' => 'rounded-2xl border border-neutral-800/70 bg-neutral-900/40 p-5 transition hover:border-neutral-700/70']) }}>
    <div class="flex items-center gap-4">
        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-amber-400/10 text-amber-300 ring-1 ring-inset ring-amber-400/20">
            <x-icon :name="$icon" class="h-5 w-5"/>
        </div>
        <div class="min-w-0">
            <p class="text-sm text-neutral-400">{{ $label }}</p>
            <p class="mt-0.5 truncate text-2xl font-semibold tracking-tight text-neutral-50">{{ $value }}</p>
            @if ($hint)
                <p class="mt-1 truncate text-xs text-neutral-500">{{ $hint }}</p>
            @endif
        </div>
    </div>
</div>
