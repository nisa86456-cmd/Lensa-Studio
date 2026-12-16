<x-layouts.public title="Beranda" :studio="$studio">
    {{-- Bagian pembuka --}}
    <section class="relative overflow-hidden rounded-3xl border border-neutral-800/70 bg-neutral-900/40 px-6 py-16 sm:px-12 sm:py-20">
        <div class="pointer-events-none absolute -top-24 right-0 h-72 w-72 rounded-full bg-amber-400/10 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-32 left-0 h-72 w-72 rounded-full bg-neutral-700/20 blur-3xl"></div>

        <div class="relative max-w-2xl">
            <div class="flex items-center gap-2 text-amber-300/80">
                <x-icon name="camera" class="h-4 w-4"/>
                <span class="text-xs font-semibold uppercase tracking-widest">Studio Foto Profesional</span>
            </div>

            <h1 class="mt-5 text-4xl font-bold leading-tight tracking-tight text-neutral-50 sm:text-5xl">
                Abadikan momen terbaik Anda bersama {{ $studio['name'] }}
            </h1>

            <p class="mt-5 text-base leading-relaxed text-neutral-400 sm:text-lg">
                Mulai dari pas foto hingga sesi prewedding — pilih paket favorit Anda,
                tentukan jadwal, dan tim kami akan menghubungi untuk konfirmasi. Tanpa perlu membuat akun.
            </p>

            <div class="mt-8 flex flex-wrap items-center gap-3">
                <x-button :href="route('booking.create')">
                    Pesan Sesi Sekarang
                    <x-icon name="arrow-right" class="h-4 w-4"/>
                </x-button>
                <x-button variant="secondary" :href="route('home').'#paket'">Lihat Paket</x-button>
            </div>
        </div>
    </section>

    {{-- Katalog paket --}}
    <section id="paket" class="mt-14 scroll-mt-24">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h2 class="text-2xl font-bold tracking-tight text-neutral-50">Paket Foto Kami</h2>
                <p class="mt-1.5 text-sm text-neutral-400">Harga transparan, hasil profesional. Pilih yang paling sesuai kebutuhan Anda.</p>
            </div>
            <p class="text-xs text-neutral-500">{{ $packages->count() }} paket tersedia</p>
        </div>

        @if ($packages->isEmpty())
            <div class="mt-8 rounded-2xl border border-neutral-800/70 bg-neutral-900/40 px-6 py-16 text-center">
                <p class="text-sm text-neutral-400">Katalog paket sedang disiapkan. Silakan kembali lagi nanti.</p>
            </div>
        @else
            <div class="mt-8 grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
                @foreach ($packages as $package)
                    <div class="flex flex-col rounded-2xl border border-neutral-800/70 bg-neutral-900/40 p-6 transition hover:border-amber-400/30">
                        <h3 class="text-base font-semibold tracking-tight text-neutral-100">{{ $package->name }}</h3>

                        <p class="mt-2 min-h-10 text-sm leading-relaxed text-neutral-400">{{ $package->description }}</p>

                        <div class="mt-4 flex items-baseline gap-2">
                            <span class="text-xl font-bold tracking-tight text-amber-300">@money($package->price)</span>
                            <span class="text-xs text-neutral-500">/ {{ $package->durationLabel() }}</span>
                        </div>

                        <div class="mt-5 border-t border-neutral-800/70 pt-5">
                            <x-button variant="secondary" :href="route('booking.create', ['package' => $package->id])" class="w-full">
                                Pesan Paket Ini
                            </x-button>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    {{-- Cara memesan --}}
    <section class="mt-14 grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div class="rounded-2xl border border-neutral-800/70 bg-neutral-900/40 p-6">
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-400/10 text-amber-300 ring-1 ring-inset ring-amber-400/20 text-sm font-bold">1</span>
            <h3 class="mt-4 text-sm font-semibold text-neutral-100">Pilih paket & jadwal</h3>
            <p class="mt-1.5 text-sm leading-relaxed text-neutral-400">Isi formulir singkat dengan nama, nomor telepon, dan tanggal sesi yang diinginkan.</p>
        </div>
        <div class="rounded-2xl border border-neutral-800/70 bg-neutral-900/40 p-6">
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-400/10 text-amber-300 ring-1 ring-inset ring-amber-400/20 text-sm font-bold">2</span>
            <h3 class="mt-4 text-sm font-semibold text-neutral-100">Tunggu konfirmasi</h3>
            <p class="mt-1.5 text-sm leading-relaxed text-neutral-400">Tim studio menghubungi Anda untuk memastikan ketersediaan jadwal dan detail sesi.</p>
        </div>
        <div class="rounded-2xl border border-neutral-800/70 bg-neutral-900/40 p-6">
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-400/10 text-amber-300 ring-1 ring-inset ring-amber-400/20 text-sm font-bold">3</span>
            <h3 class="mt-4 text-sm font-semibold text-neutral-100">Sesi foto & hasil</h3>
            <p class="mt-1.5 text-sm leading-relaxed text-neutral-400">Datang sesuai jadwal, hasil foto teredit dikirim sesuai kesepakatan paket.</p>
        </div>
    </section>
</x-layouts.public>
