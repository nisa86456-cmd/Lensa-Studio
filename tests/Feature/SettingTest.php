<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SettingTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Tamu diarahkan ke halaman login dari halaman pengaturan.
     */
    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('settings.edit'))->assertRedirect('/login');
    }

    /**
     * Halaman pengaturan menampilkan profil studio default.
     */
    public function test_edit_shows_default_studio_profile(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('settings.edit'));

        $response->assertOk();
        $response->assertViewIs('settings.edit');
        $response->assertViewHas('studio', fn ($studio) => $studio['name'] === config('app.name'));
    }

    /**
     * Profil studio dapat disimpan ke basis data.
     */
    public function test_update_saves_studio_profile(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->put(route('settings.update'), [
            'studio_name' => 'Lensa Studio Pro',
            'studio_phone' => '081234567890',
            'studio_email' => 'halo@lensastudio.id',
            'studio_address' => 'Jl. Merdeka 10, Bandung',
        ]);

        $response->assertRedirect(route('settings.edit'));
        $response->assertSessionHas('status');
        $this->assertDatabaseHas('settings', ['key' => 'studio_name', 'value' => 'Lensa Studio Pro']);
        $this->assertDatabaseHas('settings', ['key' => 'studio_phone', 'value' => '081234567890']);
        $this->assertDatabaseHas('settings', ['key' => 'studio_email', 'value' => 'halo@lensastudio.id']);
        $this->assertDatabaseHas('settings', ['key' => 'studio_address', 'value' => 'Jl. Merdeka 10, Bandung']);
    }

    /**
     * Nama studio wajib diisi saat menyimpan profil.
     */
    public function test_update_requires_studio_name(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->put(route('settings.update'), [
            'studio_name' => null,
            'studio_phone' => null,
            'studio_email' => null,
            'studio_address' => null,
        ]);

        $response->assertSessionHasErrors('studio_name');
        $this->assertDatabaseCount('settings', 0);
    }

    /**
     * Kata sandi pengguna dapat diperbarui.
     */
    public function test_password_can_be_updated(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->put(route('settings.password'), [
            'current_password' => 'password',
            'password' => 'kata-sandi-baru',
            'password_confirmation' => 'kata-sandi-baru',
        ]);

        $response->assertRedirect(route('settings.edit'));
        $response->assertSessionHas('status');
        $this->assertTrue(Hash::check('kata-sandi-baru', $user->refresh()->password));
    }

    /**
     * Kata sandi baru ditolak bila kata sandi saat ini salah.
     */
    public function test_password_update_rejects_wrong_current_password(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->put(route('settings.password'), [
            'current_password' => 'kata-sandi-lama',
            'password' => 'kata-sandi-baru',
            'password_confirmation' => 'kata-sandi-baru',
        ]);

        $response->assertSessionHasErrors('current_password');
        $this->assertTrue(Hash::check('password', $user->refresh()->password));
    }
}
