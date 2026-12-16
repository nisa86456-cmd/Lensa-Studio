<?php

namespace Database\Seeders;

use App\Enums\BookingStatus;
use App\Enums\PaymentMethod;
use App\Models\Booking;
use App\Models\Client;
use App\Models\Package;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::factory()->superAdmin()->create([
            'name' => 'Admin Lensa Studio',
            'email' => 'admin@studio.com',
        ]);

        User::factory()->create([
            'name' => 'Dinda Staf Studio',
            'email' => 'staf@studio.com',
        ]);

        // Katalog paket foto studio.
        $packages = collect([
            ['name' => 'Paket Prewedding', 'description' => 'Sesi indoor dan outdoor, 3 outfit, 50 foto teredit, album premium, dan 2 foto cetak besar.', 'price' => 2500000, 'duration_minutes' => 240],
            ['name' => 'Paket Wisuda', 'description' => 'Sesi studio dan kampus, toga beserta atribut, 20 foto teredit, dan foto cetak.', 'price' => 750000, 'duration_minutes' => 90],
            ['name' => 'Paket Keluarga', 'description' => 'Sesi studio konsep casual hingga formal, 4 anggota keluarga, 25 foto teredit.', 'price' => 1250000, 'duration_minutes' => 120],
            ['name' => 'Foto Produk UMKM', 'description' => 'Sesi flat-lay dan styling untuk katalog online, 15 foto siap unggah.', 'price' => 500000, 'duration_minutes' => 90],
            ['name' => 'Pas Foto & Dokumen', 'description' => 'Pas foto resmi berbagai ukuran dengan retouching natural, siap 30 menit.', 'price' => 75000, 'duration_minutes' => 30],
            ['name' => 'Paket Personal Branding', 'description' => 'Sesi profesional untuk kebutuhan konten, 30 foto teredit, dan 5 video pendek.', 'price' => 1750000, 'duration_minutes' => 180],
        ])->mapWithKeys(fn (array $attributes) => [$attributes['name'] => Package::create($attributes)]);

        // Agenda sesi pada hari ini.
        $rina = Client::create([
            'name' => 'Rina Kartika',
            'phone' => '081234567890',
            'email' => 'rina.kartika@email.com',
            'notes' => 'Klien langganan, suka gaya foto natural.',
        ]);
        $bagas = Client::create([
            'name' => 'Bagas Pratama',
            'phone' => '081298765432',
            'notes' => 'Pemilik kedai kopi Kopi Senja.',
        ]);
        $wijaya = Client::create([
            'name' => 'Keluarga Wijaya',
            'phone' => '081377788899',
            'notes' => 'Datang berempat dengan anak kecil.',
        ]);

        $todayRina = Booking::create([
            'client_id' => $rina->id,
            'package_id' => $packages['Paket Prewedding']->id,
            'session_date' => now()->toDateString(),
            'session_time' => '09:00',
            'price' => $packages['Paket Prewedding']->price,
            'status' => BookingStatus::Confirmed,
            'notes' => 'Lokasi: Taman Sari. Bawa 2 outfit dan aksesoris.',
        ]);
        $todayBagas = Booking::create([
            'client_id' => $bagas->id,
            'package_id' => $packages['Foto Produk UMKM']->id,
            'session_date' => now()->toDateString(),
            'session_time' => '13:00',
            'price' => $packages['Foto Produk UMKM']->price,
            'status' => BookingStatus::Pending,
            'notes' => 'Produk kopi kemasan, sekitar 15 varian.',
        ]);
        Booking::create([
            'client_id' => $wijaya->id,
            'package_id' => $packages['Paket Keluarga']->id,
            'session_date' => now()->toDateString(),
            'session_time' => '15:00',
            'price' => $packages['Paket Keluarga']->price,
            'status' => BookingStatus::Pending,
        ]);

        // Klien lain untuk variasi data.
        $clients = Client::factory()->count(10)->create();

        // Sesi mendatang dalam dua minggu ke depan.
        Booking::factory()->recycle($clients)->recycle($packages->values())->upcoming()->count(6)->create();

        // Riwayat sesi yang telah selesai bulan ini.
        Booking::factory()->recycle($clients)->recycle($packages->values())->thisMonth()->count(8)->create([
            'status' => BookingStatus::Completed,
        ]);

        // Riwayat sesi pada bulan-bulan sebelumnya.
        Booking::factory()->recycle($clients)->recycle($packages->values())->completed()->count(14)->create();

        // Pembayaran hari ini: DP yang sudah masuk dan menunggu konfirmasi.
        Payment::create([
            'booking_id' => $todayRina->id,
            'amount' => 1000000,
            'method' => PaymentMethod::Transfer,
            'notes' => 'DP 40% via transfer BCA.',
        ]);
        Payment::create([
            'booking_id' => $todayBagas->id,
            'amount' => 250000,
            'method' => PaymentMethod::Qris,
            'notes' => 'DP melalui QRIS, konfirmasi via WhatsApp.',
        ]);

        // Pembayaran terkonfirmasi pada bulan berjalan.
        Booking::query()
            ->where('status', BookingStatus::Completed->value)
            ->take(6)
            ->get()
            ->each(function (Booking $booking, int $index): void {
                Payment::factory()->confirmed()->for($booking)->create([
                    'amount' => (int) round($booking->price * 0.5),
                    'method' => $index % 2 === 0 ? PaymentMethod::Cash : PaymentMethod::Transfer,
                ]);
            });

        // Pembayaran terkonfirmasi pada dua bulan sebelumnya.
        Booking::query()
            ->where('status', BookingStatus::Completed->value)
            ->skip(6)
            ->take(5)
            ->get()
            ->each(fn (Booking $booking) => Payment::factory()->confirmed()->for($booking)->create([
                'amount' => (int) round($booking->price * 0.5),
            ]));
    }
}
