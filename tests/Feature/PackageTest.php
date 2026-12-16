<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Package;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PackageTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Tamu diarahkan ke halaman login dari halaman paket.
     */
    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('packages.index'))->assertRedirect('/login');
        $this->get(route('packages.create'))->assertRedirect('/login');
    }

    /**
     * Katalog paket menampilkan daftar paket beserta jumlah bookingnya.
     */
    public function test_index_lists_packages_with_booking_counts(): void
    {
        $user = User::factory()->create();

        $popular = Package::factory()->create(['name' => 'Paket Favorit']);
        Booking::factory()->count(2)->for($popular)->create();

        $lonely = Package::factory()->create(['name' => 'Paket Sepi']);

        $response = $this->actingAs($user)->get(route('packages.index'));

        $response->assertOk();
        $response->assertViewIs('packages.index');
        $response->assertSee('Paket Favorit');
        $response->assertSee('Paket Sepi');

        $packages = $response->viewData('packages');

        $this->assertSame(2, $packages->firstWhere('id', $popular->id)->bookings_count);
        $this->assertSame(0, $packages->firstWhere('id', $lonely->id)->bookings_count);
    }

    /**
     * Paket baru dapat disimpan dengan data yang valid.
     */
    public function test_store_creates_package(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('packages.store'), [
            'name' => 'Paket Wisuda',
            'description' => 'Sesi studio dengan toga, 20 foto teredit.',
            'price' => 750000,
            'duration_minutes' => 90,
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('packages.index'));
        $response->assertSessionHas('status');
        $this->assertDatabaseHas('packages', [
            'name' => 'Paket Wisuda',
            'price' => 750000,
            'duration_minutes' => 90,
            'is_active' => true,
        ]);
    }

    /**
     * Nama paket yang sudah dipakai tidak dapat dipakai lagi.
     */
    public function test_store_rejects_duplicate_name(): void
    {
        $user = User::factory()->create();
        Package::factory()->create(['name' => 'Paket Duplikat']);

        $response = $this->actingAs($user)->post(route('packages.store'), [
            'name' => 'Paket Duplikat',
            'description' => null,
            'price' => 500000,
            'duration_minutes' => 60,
            'is_active' => '1',
        ]);

        $response->assertSessionHasErrors('name');
        $this->assertDatabaseCount('packages', 1);
    }

    /**
     * Paket dapat diperbarui dengan data yang valid.
     */
    public function test_update_modifies_package(): void
    {
        $user = User::factory()->create();
        $package = Package::factory()->create(['price' => 500000, 'is_active' => true]);

        $response = $this->actingAs($user)->put(route('packages.update', $package), [
            'name' => $package->name,
            'description' => 'Deskripsi baru.',
            'price' => 650000,
            'duration_minutes' => 120,
            'is_active' => '0',
        ]);

        $response->assertRedirect(route('packages.index'));
        $this->assertDatabaseHas('packages', [
            'id' => $package->id,
            'price' => 650000,
            'duration_minutes' => 120,
            'is_active' => false,
        ]);
    }

    /**
     * Paket yang belum pernah dipakai booking dapat dihapus.
     */
    public function test_delete_removes_unused_package(): void
    {
        $user = User::factory()->create();
        $package = Package::factory()->create();

        $response = $this->actingAs($user)->delete(route('packages.destroy', $package));

        $response->assertRedirect(route('packages.index'));
        $response->assertSessionHas('status');
        $this->assertDatabaseMissing('packages', ['id' => $package->id]);
    }

    /**
     * Paket yang masih dipakai booking tidak dapat dihapus.
     */
    public function test_delete_fails_when_package_has_bookings(): void
    {
        $user = User::factory()->create();
        $package = Package::factory()->create();
        Booking::factory()->for($package)->create();

        $response = $this->actingAs($user)->delete(route('packages.destroy', $package));

        $response->assertRedirect(route('packages.index'));
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('packages', ['id' => $package->id]);
    }
}
