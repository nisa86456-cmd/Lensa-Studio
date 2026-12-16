<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ClientTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Tamu diarahkan ke halaman login dari halaman klien.
     */
    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('clients.index'))->assertRedirect('/login');
        $this->get(route('clients.create'))->assertRedirect('/login');
    }

    /**
     * Daftar klien dapat dicari berdasarkan nama.
     */
    public function test_index_searches_by_name(): void
    {
        $user = User::factory()->create();

        Client::factory()->create(['name' => 'Rina Kartika']);
        Client::factory()->create(['name' => 'Bagas Pratama']);

        $response = $this->actingAs($user)->get(route('clients.index', ['search' => 'Rina']));

        $response->assertOk();
        $response->assertViewIs('clients.index');
        $response->assertSee('Rina Kartika');
        $response->assertDontSee('Bagas Pratama');
    }

    /**
     * Klien baru dapat disimpan dengan data yang valid.
     */
    public function test_store_creates_client(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('clients.store'), [
            'name' => 'Rina Kartika',
            'phone' => '081234567890',
            'email' => 'rina@email.com',
            'address' => 'Jl. Melati 12, Bandung',
            'notes' => 'Suka gaya foto natural.',
        ]);

        $response->assertRedirect(route('clients.index'));
        $response->assertSessionHas('status');

        $client = Client::query()->withPhone('081234567890')->firstOrFail();

        $this->assertSame('Rina Kartika', $client->name);
        $this->assertSame('081234567890', $client->phone);
        $this->assertSame('rina@email.com', $client->email);
        $this->assertSame('Jl. Melati 12, Bandung', $client->address);
        $this->assertSame('Suka gaya foto natural.', $client->notes);
    }

    /**
     * Nomor telepon wajib diisi dengan format yang benar.
     */
    public function test_store_rejects_invalid_phone(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('clients.store'), [
            'name' => 'Rina Kartika',
            'phone' => 'telepon-saya',
            'email' => null,
            'address' => null,
            'notes' => null,
        ]);

        $response->assertSessionHasErrors('phone');
        $this->assertDatabaseCount('clients', 0);
    }

    /**
     * Data klien dapat diperbarui dengan data yang valid.
     */
    public function test_update_modifies_client(): void
    {
        $user = User::factory()->create();
        $client = Client::factory()->create(['phone' => '081200000000']);

        $response = $this->actingAs($user)->put(route('clients.update', $client), [
            'name' => $client->name,
            'phone' => '081234567890',
            'email' => 'rina@email.com',
            'address' => 'Jl. Melati 12, Bandung',
            'notes' => 'Catatan baru.',
        ]);

        $response->assertRedirect(route('clients.index'));

        $client->refresh();

        $this->assertSame('081234567890', $client->phone);
        $this->assertSame('rina@email.com', $client->email);
    }

    /**
     * Data sensitif klien disimpan terenkripsi di database.
     */
    public function test_sensitive_data_is_encrypted_at_rest(): void
    {
        $client = Client::factory()->create([
            'name' => 'Rina Kartika',
            'phone' => '081234567890',
            'email' => 'rina@email.com',
            'address' => 'Jl. Melati 12',
            'notes' => 'Catatan rahasia.',
        ]);

        $row = DB::table('clients')->find($client->id);

        $this->assertNotSame('Rina Kartika', $row->name);
        $this->assertNotSame('081234567890', $row->phone);
        $this->assertNotSame('rina@email.com', $row->email);
        $this->assertNotSame('Jl. Melati 12', $row->address);
        $this->assertNotSame('Catatan rahasia.', $row->notes);
        $this->assertSame(Client::phoneFingerprint('081234567890'), $row->phone_index);
        $this->assertSame('Rina Kartika', $client->fresh()->name);
    }

    /**
     * Sidik jari telepon mengikuti perubahan nomor klien.
     */
    public function test_phone_fingerprint_follows_phone_updates(): void
    {
        $client = Client::factory()->create(['phone' => '081234567890']);

        $client->update(['phone' => '081298765432']);

        $this->assertNull(Client::query()->withPhone('081234567890')->first());
        $this->assertTrue(Client::query()->withPhone('081298765432')->firstOrFail()->is($client));
    }

    /**
     * Klien yang belum memiliki booking dapat dihapus.
     */
    public function test_delete_removes_client_without_bookings(): void
    {
        $user = User::factory()->create();
        $client = Client::factory()->create();

        $response = $this->actingAs($user)->delete(route('clients.destroy', $client));

        $response->assertRedirect(route('clients.index'));
        $response->assertSessionHas('status');
        $this->assertDatabaseMissing('clients', ['id' => $client->id]);
    }

    /**
     * Klien yang masih memiliki booking tidak dapat dihapus.
     */
    public function test_delete_fails_when_client_has_bookings(): void
    {
        $user = User::factory()->create();
        $client = Client::factory()->create();
        Booking::factory()->for($client)->create();

        $response = $this->actingAs($user)->delete(route('clients.destroy', $client));

        $response->assertRedirect(route('clients.index'));
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('clients', ['id' => $client->id]);
    }
}
