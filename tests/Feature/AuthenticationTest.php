<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Halaman login dapat dirender untuk tamu.
     */
    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
        $response->assertViewIs('auth.login');
    }

    public function test_login_screen_links_to_terms_and_has_agreement_input(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
        $response->assertSee(route('terms'), false);
        $response->assertSee('name="terms_agreed"', false);
    }

    /**
     * Pengguna yang sudah masuk diarahkan dari halaman login ke dashboard.
     */
    public function test_authenticated_users_are_redirected_from_login_screen(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/login');

        $response->assertRedirect('/dashboard');
    }

    /**
     * Pengguna dapat masuk menggunakan kredensial yang valid.
     */
    public function test_users_can_authenticate_with_valid_credentials(): void
    {
        $user = User::factory()->create([
            'email' => 'admin@studio.com',
            'password' => 'password',
        ]);

        $response = $this->post('/login', [
            'email' => 'admin@studio.com',
            'password' => 'password',
            'terms_agreed' => '1',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect('/dashboard');
    }

    public function test_login_requires_terms_agreement(): void
    {
        $user = User::factory()->create([
            'email' => 'admin@studio.com',
            'password' => 'password',
        ]);

        $response = $this->from('/login')->post('/login', [
            'email' => 'admin@studio.com',
            'password' => 'password',
        ]);

        $this->assertGuest();
        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('terms_agreed', 'Anda harus menyetujui Syarat & Ketentuan sebelum masuk.');
    }

    public function test_users_cannot_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $response = $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
            'terms_agreed' => '1',
        ]);

        $this->assertGuest();
        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('email');
    }

    /**
     * Pengguna dapat keluar dari sesi saat ini.
     */
    public function test_users_can_log_out(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/login');
    }

    /**
     * Percobaan masuk yang berulang ditolak dengan pesan batas waktu tunda.
     */
    public function test_too_many_login_attempts_are_rate_limited(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 5) as $attempt) {
            $this->from('/login')->post('/login', [
                'email' => $user->email,
                'password' => 'wrong-password',
                'terms_agreed' => '1',
            ]);
        }

        $response = $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
            'terms_agreed' => '1',
        ]);

        $this->assertGuest();
        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('email');
        $this->assertStringContainsString(
            'Terlalu banyak percobaan masuk',
            session('errors')->first('email'),
        );
    }

    /**
     * Kata sandi yang benar tetap ditolak selama masa blokir login.
     */
    public function test_correct_password_is_rejected_while_login_is_locked_out(): void
    {
        $user = User::factory()->create([
            'email' => 'admin@studio.com',
            'password' => 'password',
        ]);

        foreach (range(1, 5) as $attempt) {
            $this->from('/login')->post('/login', [
                'email' => $user->email,
                'password' => 'wrong-password',
                'terms_agreed' => '1',
            ]);
        }

        $response = $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'password',
            'terms_agreed' => '1',
        ]);

        $this->assertGuest();
        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('email');
        $this->assertStringContainsString(
            '5 menit',
            session('errors')->first('email'),
        );
    }

    /**
     * Percobaan masuk lintas akun dari IP yang sama tetap dibatasi.
     */
    public function test_login_attempts_are_rate_limited_across_multiple_emails_from_same_ip(): void
    {
        foreach (range(1, 20) as $attempt) {
            $this->from('/login')->post('/login', [
                'email' => "attacker{$attempt}@example.com",
                'password' => 'wrong-password',
                'terms_agreed' => '1',
            ]);
        }

        $response = $this->from('/login')->post('/login', [
            'email' => 'another-victim@example.com',
            'password' => 'wrong-password',
            'terms_agreed' => '1',
        ]);

        $this->assertGuest();
        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('email');
        $this->assertStringContainsString(
            'Terlalu banyak percobaan masuk',
            session('errors')->first('email'),
        );
    }

    /**
     * Percobaan masuk yang berhasil menghapus hitungan rate limiter.
     */
    public function test_successful_login_clears_rate_limiter(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 4) as $attempt) {
            $this->from('/login')->post('/login', [
                'email' => $user->email,
                'password' => 'wrong-password',
                'terms_agreed' => '1',
            ]);
        }

        $response = $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'password',
            'terms_agreed' => '1',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect('/dashboard');
    }

    /**
     * Pengguna dikeluarkan otomatis setelah tidak aktif melebihi batas waktu.
     */
    public function test_users_are_logged_out_after_idle_timeout(): void
    {
        config(['session.idle_timeout' => 300]);

        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->withSession(['last_activity_at' => now()->subSeconds(301)->getTimestamp()])
            ->get('/dashboard');

        $this->assertGuest();
        $response->assertRedirect(route('session.locked'));
        $this->assertStringContainsString('Sesi Anda berakhir', session('status'));
    }

    /**
     * Layar terkunci dapat ditampilkan kepada tamu setelah sesi berakhir.
     */
    public function test_locked_screen_can_be_rendered(): void
    {
        $response = $this->get(route('session.locked'));

        $response->assertOk();
        $response->assertViewIs('auth.session-locked');
    }

    /**
     * Aksi kunci layar mengakhiri sesi dan mengarahkan ke layar terkunci.
     */
    public function test_lock_endpoint_ends_session_and_redirects_to_locked_screen(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('session.lock'));

        $this->assertGuest();
        $response->assertRedirect(route('session.locked'));
    }

    /**
     * Heartbeat memperbarui penanda aktivitas sesi yang sedang terbuka.
     */
    public function test_heartbeat_refreshes_idle_timestamp(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->withSession(['last_activity_at' => now()->subSeconds(30)->getTimestamp()])
            ->post(route('session.heartbeat'));

        $response->assertNoContent();
        $this->assertGreaterThan(now()->subSeconds(5)->getTimestamp(), (int) session('last_activity_at'));
    }

    /**
     * Pengguna yang tetap aktif tidak dikeluarkan oleh batas waktu idle.
     */
    public function test_active_users_are_not_logged_out_by_idle_timeout(): void
    {
        config(['session.idle_timeout' => 300]);

        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->withSession(['last_activity_at' => now()->subSeconds(30)->getTimestamp()])
            ->get('/dashboard');

        $this->assertAuthenticated();
        $response->assertOk();
    }

    /**
     * Setiap aktivitas pengguna memperbarui penanda waktu idle.
     */
    public function test_activity_refreshes_idle_timestamp(): void
    {
        config(['session.idle_timeout' => 300]);

        $user = User::factory()->create();

        $this->actingAs($user)->get('/dashboard');

        $lastActivity = (int) session('last_activity_at');

        $this->assertGreaterThan(0, $lastActivity);
        $this->assertLessThanOrEqual(now()->getTimestamp(), $lastActivity);
    }
}
