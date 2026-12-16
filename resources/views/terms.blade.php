<x-layouts.public title="Syarat & Ketentuan" :studio="$studio">
    <div class="mx-auto max-w-3xl">
        <div class="text-center">
            <h1 class="text-3xl font-bold tracking-tight text-neutral-50">Syarat &amp; Ketentuan</h1>
            <p class="mt-2 text-sm leading-relaxed text-neutral-400">
                Ketentuan layanan pemesanan sesi foto di {{ $studio['name'] }}.
            </p>
        </div>

        @php
            $sections = [
                ['Permintaan dan Konfirmasi', 'Pengiriman formulir merupakan permintaan sesi, bukan konfirmasi jadwal. Jadwal dianggap pasti setelah tim studio menghubungi Anda melalui kontak yang diberikan.'],
                ['Jadwal dan Pelaksanaan Sesi', 'Datang sesuai jadwal yang dikonfirmasi, sebaiknya 10 menit lebih awal. Perubahan jadwal dapat diminta selambat-lambatnya 1x24 jam sebelum sesi dan bergantung pada ketersediaan tim.'],
                ['Harga dan Pembayaran', 'Harga mengikuti paket di katalog saat pemesanan. Pembayaran diselesaikan bersama tim studio setelah jadwal dikonfirmasi. Situs ini tidak memungut pembayaran.'],
                ['Pembatalan', 'Pembatalan atau penjadwalan ulang disampaikan melalui kontak studio. Untuk pembatalan kurang dari 1x24 jam sebelum sesi, tim akan membantu mencari solusi terbaik.'],
                ['Hasil Foto', 'Hasil foto teredit diserahkan sesuai detail paket. Foto dapat dipakai untuk keperluan pribadi; keberatan penggunaan portofolio dapat disampaikan sebelum sesi.'],
                ['Data Pribadi', 'Nama, nomor telepon, dan email yang Anda berikan hanya digunakan untuk mengelola pemesanan dan menghubungi Anda terkait sesi.'],
                ['Term of Condition', 'Dengan melanjutkan pemesanan, Anda dinyatakan telah membaca, memahami, dan menyetujui seluruh ketentuan yang berlaku pada layanan studio.'],
            ];
        @endphp

        <div class="mt-8 space-y-4">
            @foreach ($sections as $index => $section)
                <section class="rounded-2xl border border-neutral-800/70 bg-neutral-900/40 p-6">
                    <h2 class="text-base font-semibold tracking-tight text-neutral-100">{{ $index + 1 }}. {{ $section[0] }}</h2>
                    <p class="mt-2 text-sm leading-relaxed text-neutral-400">{{ $section[1] }}</p>
                </section>
            @endforeach
        </div>

        <div class="mt-6 rounded-2xl border border-neutral-800/70 bg-neutral-900/40 p-6">
            <h2 class="text-base font-semibold tracking-tight text-neutral-100">Hubungi Kami</h2>
            <p class="mt-2 text-sm leading-relaxed text-neutral-400">
                Pertanyaan mengenai ketentuan ini dapat disampaikan melalui kontak di bawah ini.
            </p>
            <div class="mt-4 flex flex-wrap gap-x-6 gap-y-2 text-sm text-amber-300">
                @if ($studio['email'])
                    <a href="mailto:{{ $studio['email'] }}" class="underline-offset-4 hover:underline">{{ $studio['email'] }}</a>
                @endif
                @if ($studio['phone'])
                    <a href="tel:{{ $studio['phone'] }}" class="underline-offset-4 hover:underline">{{ $studio['phone'] }}</a>
                @endif
            </div>
        </div>

        <div class="mt-8 text-center">
            <x-button :href="route('booking.create')">Pesan Sesi Sekarang</x-button>
        </div>
    </div>
</x-layouts.public>
