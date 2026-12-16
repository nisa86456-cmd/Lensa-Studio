<x-layouts.app title="Akses Ditolak">
    <div class="mx-auto flex max-w-xl flex-col items-center px-6 py-20 text-center">
        <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-rose-400/10 text-rose-300 ring-1 ring-inset ring-rose-400/20">
            <x-icon name="lock" class="h-7 w-7"/>
        </span>
        <p class="mt-6 text-4xl font-bold tracking-tight text-neutral-50">403</p>
        <h2 class="mt-2 text-lg font-semibold text-neutral-100">Akses Ditolak</h2>
        <p class="mt-2 text-sm text-neutral-400">
            Anda tidak memiliki izin untuk mengakses halaman ini. Hubungi admin super bila membutuhkan akses tambahan.
        </p>
        <x-button :href="route('dashboard')" class="mt-8">
            Kembali ke Dashboard
        </x-button>
    </div>
</x-layouts.app>
