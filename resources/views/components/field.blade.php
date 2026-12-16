@props(['label' => null, 'name' => null, 'hint' => null])

<div {{ $attributes }}>
    @if ($label && $name)
        <label for="{{ $name }}" class="form-label">{{ $label }}</label>
    @endif

    {{ $slot }}

    @if ($hint)
        <p class="mt-2 text-xs text-neutral-500">{{ $hint }}</p>
    @endif

    @error($name)
        <p class="mt-2 flex items-center gap-1.5 text-sm text-rose-400">
            <x-icon name="alert" class="h-4 w-4 shrink-0"/>
            {{ $message }}
        </p>
    @enderror
</div>
