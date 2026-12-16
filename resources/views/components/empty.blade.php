@props(['icon' => 'camera', 'title' => 'Belum ada data', 'description' => null])

<div class="flex flex-col items-center justify-center px-6 py-16 text-center">
    <span class="flex h-12 w-12 items-center justify-center rounded-xl bg-neutral-800/60 text-neutral-500">
        <x-icon :name="$icon" class="h-6 w-6"/>
    </span>
    <p class="mt-3 text-sm font-medium text-neutral-400">{{ $title }}</p>
    @if ($description)
        <p class="mt-1 text-xs text-neutral-600">{{ $description }}</p>
    @endif
</div>
