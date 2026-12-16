<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Tamu diarahkan ke halaman login dari halaman pengguna.
     */
    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('users.index'))->assertRedirect('/login');
        $this->get(route('users.create'))->assertRedirect('/login');
    }

    /**
     * Admin biasa tidak dapat mengakses manajemen pengguna.
     */
    public function test_regular_admin_is_forbidden_from_user_management(): void
    {
        $admin = User::factory()->create();

        $this->actingAs($admin)->get(route('users.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('users.create'))->assertForbidden();

        $this->actingAs($admin)->post(route('users.store'), [
            'name' => 'Staf Baru',
            'email' => 'staf.baru@studio.com',
            'role' => UserRole::Admin->value,
            'password' => 'kata-sandi',
            'password_confirmation' => 'kata-sandi',
        ])->assertForbidden();

        $this->assertDatabaseCount('users', 1);
    }

    /**
     * Admin super dapat melihat daftar pengguna.
     */
    public function test_super_admin_can_list_users(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $staff = User::factory()->create(['name' => 'Dinda Staf']);

        $response = $this->actingAs($superAdmin)->get(route('users.index'));

        $response->assertOk();
        $response->assertViewIs('users.index');
        $response->assertSee($superAdmin->name);
        $response->assertSee($staff->name);
    }

    /**
     * Admin super dapat membuat akun staf baru.
     */
    public function test_super_admin_can_create_user(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();

        $response = $this->actingAs($superAdmin)->post(route('users.store'), [
            'name' => 'Bagas Staf',
            'email' => 'bagas@studio.com',
            'role' => UserRole::Admin->value,
            'password' => 'kata-sandi',
            'password_confirmation' => 'kata-sandi',
        ]);

        $response->assertRedirect(route('users.index'));
        $response->assertSessionHas('status');

        $user = User::query()->where('email', 'bagas@studio.com')->first();

        $this->assertNotNull($user);
        $this->assertSame(UserRole::Admin, $user->role);
        $this->assertTrue(password_verify('kata-sandi', $user->password));
    }

    /**
     * Email yang sudah dipakai tidak dapat dipakai untuk akun baru.
     */
    public function test_store_rejects_duplicate_email(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $existing = User::factory()->create(['email' => 'bagas@studio.com']);

        $response = $this->actingAs($superAdmin)->post(route('users.store'), [
            'name' => 'Duplikat',
            'email' => $existing->email,
            'role' => UserRole::Admin->value,
            'password' => 'kata-sandi',
            'password_confirmation' => 'kata-sandi',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertDatabaseCount('users', 2);
    }

    /**
     * Admin super dapat memperbarui akun lain termasuk perannya.
     */
    public function test_super_admin_can_update_user_role(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $staff = User::factory()->create(['name' => 'Bagas Staf']);

        $response = $this->actingAs($superAdmin)->put(route('users.update', $staff), [
            'name' => 'Bagas Staf',
            'email' => $staff->email,
            'role' => UserRole::SuperAdmin->value,
            'password' => null,
            'password_confirmation' => null,
        ]);

        $response->assertRedirect(route('users.index'));
        $this->assertSame(UserRole::SuperAdmin, $staff->refresh()->role);
    }

    /**
     * Peran admin super terakhir tidak dapat diturunkan.
     */
    public function test_last_super_admin_cannot_be_demoted(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();

        $response = $this->actingAs($superAdmin)->put(route('users.update', $superAdmin), [
            'name' => $superAdmin->name,
            'email' => $superAdmin->email,
            'role' => UserRole::Admin->value,
            'password' => null,
            'password_confirmation' => null,
        ]);

        $response->assertRedirect(route('users.edit', $superAdmin));
        $response->assertSessionHas('error');
        $this->assertSame(UserRole::SuperAdmin, $superAdmin->refresh()->role);
    }

    /**
     * Admin super tidak dapat menghapus akunnya sendiri.
     */
    public function test_super_admin_cannot_delete_themselves(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();

        $response = $this->actingAs($superAdmin)->delete(route('users.destroy', $superAdmin));

        $response->assertRedirect(route('users.index'));
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $superAdmin->id]);
    }

    /**
     * Admin super dapat menghapus akun staf lain.
     */
    public function test_super_admin_can_delete_another_user(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $staff = User::factory()->create(['name' => 'Bagas Staf']);

        $response = $this->actingAs($superAdmin)->delete(route('users.destroy', $staff));

        $response->assertRedirect(route('users.index'));
        $response->assertSessionHas('status');
        $this->assertDatabaseMissing('users', ['id' => $staff->id]);
    }
}
