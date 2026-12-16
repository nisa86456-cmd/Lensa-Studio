@props(['title', 'subtitle' => null])

<div class="flex flex-wrap items-end justify-between gap-4">
    <div>
        <h2 class="text-2xl font-bold tracking-tight text-neutral-50">{{ $title }}</h2>
        @if ($subtitle)
            <p class="mt-1 text-sm text-neutral-400">{{ $subtitle }}</p>
        @endif
    </div>
    @if ($slot->isNotEmpty())
        <div class="flex flex-wrap items-center gap-3">{{ $slot }}</div>
    @endif
</div>
