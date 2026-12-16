@props(['paginator'])

@if ($paginator->hasPages())
    <div class="flex items-center justify-between gap-4 border-t border-neutral-800/70 px-6 py-4">
        <p class="text-xs text-neutral-500">
            @if ($paginator->total())
                Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }} data
            @else
                Tidak ada data
            @endif
        </p>
        <div class="flex items-center gap-2">
            @if ($paginator->onFirstPage())
                <span class="flex h-9 w-9 items-center justify-center rounded-xl border border-neutral-800/70 text-neutral-600" aria-hidden="true">
                    <x-icon name="chevron-left" class="h-4 w-4"/>
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Halaman sebelumnya" class="flex h-9 w-9 items-center justify-center rounded-xl border border-neutral-800/70 text-neutral-400 transition hover:border-neutral-600 hover:text-neutral-100">
                    <x-icon name="chevron-left" class="h-4 w-4"/>
                </a>
            @endif

            <span class="px-1 text-xs font-medium text-neutral-400">Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}</span>

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Halaman berikutnya" class="flex h-9 w-9 items-center justify-center rounded-xl border border-neutral-800/70 text-neutral-400 transition hover:border-neutral-600 hover:text-neutral-100">
                    <x-icon name="chevron-right" class="h-4 w-4"/>
                </a>
            @else
                <span class="flex h-9 w-9 items-center justify-center rounded-xl border border-neutral-800/70 text-neutral-600" aria-hidden="true">
                    <x-icon name="chevron-right" class="h-4 w-4"/>
                </span>
            @endif
        </div>
    </div>
@endif
