@use(App\Enums\PaymentMethod)
@use(App\Enums\PaymentStatus)

<x-layouts.app title="Konfirmasi Pembayaran">
    <x-page-header
        title="Konfirmasi Pembayaran"
        subtitle="Catat pemasukan dan verifikasi pembayaran yang masuk."
    />

    {{-- Form catat pembayaran baru --}}
    <x-panel class="mt-6 p-6 sm:p-8">
        <h3 class="text-sm font-semibold text-neutral-100">Catat Pembayaran</h3>
        <p class="mt-1 text-xs text-neutral-500">Pembayaran baru tercatat sebagai menunggu konfirmasi sampai diverifikasi.</p>

        <form method="POST" action="{{ route('payments.store') }}" class="mt-5 grid grid-cols-1 gap-x-6 gap-y-5 md:grid-cols-2 lg:grid-cols-4">
            @csrf

            <x-field label="Booking" name="booking_id" class="lg:col-span-2">
                <select id="booking_id" name="booking_id" required class="form-select @error('booking_id') border-rose-500/70 @enderror">
                    <option value="" disabled {{ old('booking_id') ? '' : 'selected' }}>Pilih booking aktif</option>
                    @foreach ($bookings as $booking)
                        <option value="{{ $booking->id }}" {{ (string) old('booking_id') === (string) $booking->id ? 'selected' : '' }}>
                            {{ $booking->client->name }} &mdash; {{ $booking->package->name }} ({{ $booking->session_date->translatedFormat('d M Y') }})
                        </option>
                    @endforeach
                </select>
            </x-field>

            <x-field label="Jumlah (Rp)" name="amount">
                <input type="number" id="amount" name="amount" value="{{ old('amount') }}" min="1000" step="1000" required placeholder="250000" class="form-input @error('amount') border-rose-500/70 @enderror">
            </x-field>

            <x-field label="Metode" name="method">
                <select id="method" name="method" required class="form-select @error('method') border-rose-500/70 @enderror">
                    @foreach (PaymentMethod::cases() as $case)
                        <option value="{{ $case->value }}" {{ old('method', PaymentMethod::Transfer->value) === $case->value ? 'selected' : '' }}>{{ $case->label() }}</option>
                    @endforeach
                </select>
            </x-field>

            <x-field label="Catatan" name="notes" class="md:col-span-2 lg:col-span-3">
                <input type="text" id="notes" name="notes" value="{{ old('notes') }}" placeholder="Contoh: DP 40% via transfer BCA" class="form-input @error('notes') border-rose-500/70 @enderror">
            </x-field>

            <div class="md:col-span-2 lg:col-span-3">
                <label for="terms_agreed" class="flex cursor-pointer items-start gap-3 rounded-xl border border-neutral-800 bg-neutral-950/70 px-4 py-3.5 text-sm leading-relaxed text-neutral-400">
                    <input
                        id="terms_agreed"
                        type="checkbox"
                        name="terms_agreed"
                        value="1"
                        @checked(old('terms_agreed'))
                        required
                        class="mt-0.5 h-4 w-4 shrink-0 rounded border-neutral-700 bg-neutral-950 text-amber-500 accent-amber-500 focus:ring-2 focus:ring-amber-500/30"
                    >
                    <span>
                        Saya telah membaca dan menyetujui
                        <a href="{{ route('terms') }}" target="_blank" rel="noopener noreferrer" class="font-medium text-amber-300 underline-offset-4 hover:underline">Syarat &amp; Ketentuan</a>
                        {{ config('app.name') }}.
                    </span>
                </label>
                @error('terms_agreed')
                    <p class="mt-2 flex items-center gap-1.5 text-sm text-rose-400">
                        <x-icon name="alert" class="h-4 w-4 shrink-0"/>
                        {{ $message }}
                    </p>
                @enderror
            </div>

            <div class="flex items-end justify-end">
                <x-button class="w-full md:w-auto">
                    <x-icon name="plus" class="h-4 w-4"/>
                    Catat Pembayaran
                </x-button>
            </div>
        </form>
    </x-panel>

    {{-- Tab status --}}
    <div class="mt-6 flex flex-wrap items-center gap-2">
        @foreach ([
            PaymentStatus::Pending->value => 'Menunggu',
            PaymentStatus::Confirmed->value => 'Terkonfirmasi',
            PaymentStatus::Rejected->value => 'Ditolak',
            'all' => 'Semua',
        ] as $value => $label)
            <a
                href="{{ route('payments.index', ['status' => $value]) }}"
                class="rounded-full px-3.5 py-1.5 text-xs font-medium transition {{ ($status?->value ?? 'all') === $value ? 'bg-amber-400/10 text-amber-300 ring-1 ring-inset ring-amber-400/30' : 'text-neutral-400 ring-1 ring-inset ring-neutral-800/70 hover:text-neutral-100 hover:ring-neutral-700' }}"
            >
                {{ $label }}
            </a>
        @endforeach
    </div>

    {{-- Daftar pembayaran --}}
    <x-panel class="mt-4">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b border-neutral-800/70 text-xs font-medium uppercase tracking-wider text-neutral-500">
                        <th scope="col" class="px-6 py-3.5 font-medium">Klien</th>
                        <th scope="col" class="px-3 py-3.5 font-medium">Booking</th>
                        <th scope="col" class="px-3 py-3.5 text-right font-medium">Jumlah</th>
                        <th scope="col" class="px-3 py-3.5 font-medium">Metode</th>
                        <th scope="col" class="px-3 py-3.5 font-medium">Status</th>
                        <th scope="col" class="px-3 py-3.5 font-medium">Waktu</th>
                        <th scope="col" class="px-6 py-3.5 text-right font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-800/60">
                    @forelse ($payments as $payment)
                        <tr class="transition hover:bg-neutral-800/30">
                            <td class="px-6 py-4">
                                <p class="font-medium text-neutral-100">{{ $payment->booking->client->name }}</p>
                                @if ($payment->booking->client->phone)
                                    <p class="mt-0.5 text-xs text-neutral-500">{{ $payment->booking->client->phone }}</p>
                                @endif
                            </td>
                            <td class="px-3 py-4">
                                <p class="text-neutral-300">{{ $payment->booking->package->name }}</p>
                                <p class="mt-0.5 text-xs text-neutral-500">Sesi {{ $payment->booking->session_date->translatedFormat('d M Y') }}</p>
                            </td>
                            <td class="px-3 py-4 text-right font-medium text-neutral-200">@money($payment->amount)</td>
                            <td class="px-3 py-4 text-neutral-300">{{ $payment->method->label() }}</td>
                            <td class="px-3 py-4">
                                <x-payment-badge :status="$payment->status"/>
                            </td>
                            <td class="px-3 py-4">
                                @if ($payment->paid_at)
                                    <p class="text-neutral-300">{{ $payment->paid_at->translatedFormat('d M Y') }}</p>
                                    <p class="mt-0.5 text-xs text-neutral-500">Diverifikasi</p>
                                @else
                                    <p class="text-neutral-300">{{ $payment->created_at->translatedFormat('d M Y') }}</p>
                                    <p class="mt-0.5 text-xs text-neutral-500">Dicatat</p>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex items-center justify-end gap-2">
                                    @if ($payment->status === PaymentStatus::Pending)
                                        <form method="POST" action="{{ route('payments.confirm', $payment) }}">
                                            @csrf
                                            @method('PATCH')
                                            <x-icon-button variant="success" title="Konfirmasi pembayaran">
                                                <x-icon name="check" class="h-4 w-4"/>
                                            </x-icon-button>
                                        </form>

                                        <form method="POST" action="{{ route('payments.reject', $payment) }}" data-confirm="Tolak pembayaran {{ $payment->booking->client->name }} sebesar Rp {{ number_format($payment->amount, 0, ',', '.') }}?">
                                            @csrf
                                            @method('PATCH')
                                            <x-icon-button variant="danger" title="Tolak pembayaran">
                                                <x-icon name="x" class="h-4 w-4"/>
                                            </x-icon-button>
                                        </form>
                                    @else
                                        <span class="text-xs text-neutral-600">&mdash;</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <x-empty
                                    icon="banknotes"
                                    title="Belum ada pembayaran"
                                    description="Pembayaran yang dicatat akan tampil di sini menunggu konfirmasi Anda."
                                />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-pagination :paginator="$payments"/>
    </x-panel>
</x-layouts.app>
