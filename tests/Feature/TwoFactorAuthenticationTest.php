<?php

namespace Tests\Feature;

use App\EmailOtpNotification;
use App\LoginApprovalNotification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class TwoFactorAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Tamu diarahkan ke halaman login sebelum dapat mengaktifkan 2FA.
     */
    public function test_guests_cannot_access_two_factor_setup(): void
    {
        $this->get(route('two-factor.setup'))->assertRedirect('/login');
        $this->post(route('two-factor.enable'))->assertRedirect('/login');
    }

    /**
     * Aktivasi harus dimulai sebelum halaman konfirmasi dapat dibuka.
     */
    public function test_setup_requires_activation_to_be_started(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('two-factor.setup'));

        $response->assertRedirect(route('settings.edit'));
        $response->assertSessionHas('error');
    }

    /**
     * Memulai aktivasi mengirim kode OTP ke email pengguna.
     */
    public function test_starting_activation_sends_otp_and_starts_setup(): void
    {
        $user = User::factory()->create();

        Notification::fake();

        $response = $this->actingAs($user)->post(route('two-factor.enable'));

        $response->assertRedirect(route('two-factor.setup'));
        $response->assertSessionHas('two_factor.setup_started', true);
        Notification::assertSentTo($user, EmailOtpNotification::class);
    }

    /**
     * Halaman aktivasi menampilkan alamat email tujuan kode OTP.
     */
    public function test_setup_screen_shows_recipient_email(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->withSession([
            'two_factor.setup_started' => true,
        ])->get(route('two-factor.setup'));

        $response->assertOk();
        $response->assertViewIs('settings.two-factor');
        $response->assertViewHas('email', $user->email);
    }

    /**
     * Kode OTP yang valid mengaktifkan autentikasi dua faktor.
     */
    public function test_valid_otp_activates_two_factor_authentication(): void
    {
        $user = User::factory()->create();

        Notification::fake();

        $this->actingAs($user)->post(route('two-factor.enable'));
        $code = $this->otpSentTo($user);

        $response = $this->actingAs($user)->post(route('two-factor.confirm'), [
            'code' => $code,
        ]);

        $response->assertRedirect(route('settings.edit'));
        $response->assertSessionHas('status');
        $response->assertSessionMissing('two_factor.setup_started');
        $this->assertTrue($user->refresh()->hasTwoFactorAuthenticationEnabled());
    }

    /**
     * Kode OTP yang salah tidak mengaktifkan autentikasi dua faktor.
     */
    public function test_invalid_otp_does_not_activate_two_factor_authentication(): void
    {
        $user = User::factory()->create();

        Notification::fake();

        $this->actingAs($user)->post(route('two-factor.enable'));
        $code = $this->otpSentTo($user);
        $wrongCode = $code === '000000' ? '111111' : '000000';

        $response = $this->actingAs($user)->post(route('two-factor.confirm'), [
            'code' => $wrongCode,
        ]);

        $response->assertSessionHasErrors('code');
        $this->assertFalse($user->refresh()->hasTwoFactorAuthenticationEnabled());
    }

    /**
     * Masuk dengan akun ber-2FA mengirim email persetujuan dan menahan sesi login.
     */
    public function test_login_with_two_factor_sends_approval_email_and_redirects_to_challenge(): void
    {
        $user = $this->createTwoFactorUser();

        Notification::fake();

        $response = $this->post(route('login.attempt'), [
            'email' => $user->email,
            'password' => 'password',
            'terms_agreed' => '1',
        ]);

        $this->assertGuest();
        $response->assertRedirect(route('two-factor.challenge'));
        $response->assertSessionHas('two_factor.user_id', $user->id);
        $response->assertSessionHas('two_factor.approval_id');
        Notification::assertSentTo($user, LoginApprovalNotification::class);
        Notification::assertNotSentTo($user, EmailOtpNotification::class);
    }

    /**
     * Halaman tantangan dapat dirender untuk pengguna yang menunggu verifikasi.
     */
    public function test_challenge_screen_can_be_rendered(): void
    {
        $user = $this->createTwoFactorUser();

        Notification::fake();

        $this->post(route('login.attempt'), [
            'email' => $user->email,
            'password' => 'password',
            'terms_agreed' => '1',
        ]);

        $response = $this->get(route('two-factor.challenge'));

        $response->assertOk();
        $response->assertViewIs('auth.two-factor-challenge');
        $response->assertViewHas('email', $user->email);
        $response->assertViewHas('approved', false);
    }

    /**
     * Kode OTP yang valid menyelesaikan proses masuk.
     */
    public function test_valid_otp_logs_user_in(): void
    {
        $user = $this->createTwoFactorUser();

        Notification::fake();

        $this->post(route('login.attempt'), [
            'email' => $user->email,
            'password' => 'password',
            'terms_agreed' => '1',
        ]);
        $this->approveLogin($user);
        $code = $this->otpSentTo($user);

        $response = $this->post(route('two-factor.verify'), [
            'code' => $code,
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect('/dashboard');
        $response->assertSessionMissing('two_factor.user_id');
    }

    /**
     * Kode OTP yang salah menolak proses masuk.
     */
    public function test_invalid_otp_keeps_user_guest(): void
    {
        $user = $this->createTwoFactorUser();

        Notification::fake();

        $this->post(route('login.attempt'), [
            'email' => $user->email,
            'password' => 'password',
            'terms_agreed' => '1',
        ]);
        $this->approveLogin($user);
        $code = $this->otpSentTo($user);
        $wrongCode = $code === '000000' ? '111111' : '000000';

        $response = $this->post(route('two-factor.verify'), [
            'code' => $wrongCode,
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('code');
    }

    /**
     * Kode OTP kedaluwarsa tidak dapat dipakai untuk masuk.
     */
    public function test_expired_otp_keeps_user_guest(): void
    {
        $user = $this->createTwoFactorUser();

        Notification::fake();

        $this->post(route('login.attempt'), [
            'email' => $user->email,
            'password' => 'password',
            'terms_agreed' => '1',
        ]);
        $this->approveLogin($user);
        $code = $this->otpSentTo($user);

        $this->travel(6)->minutes();

        $response = $this->post(route('two-factor.verify'), [
            'code' => $code,
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('code');
    }

    /**
     * Permintaan kode baru menggantikan kode OTP sebelumnya.
     */
    public function test_resending_otp_invalidates_previous_code(): void
    {
        $user = $this->createTwoFactorUser();

        Notification::fake();

        $this->post(route('login.attempt'), [
            'email' => $user->email,
            'password' => 'password',
            'terms_agreed' => '1',
        ]);
        $this->approveLogin($user);
        $oldCode = $this->otpSentTo($user);

        $this->from(route('two-factor.challenge'))->post(route('two-factor.resend'));

        $newCode = $this->otpSentTo($user);

        $this->post(route('two-factor.verify'), [
            'code' => $oldCode === $newCode ? ($oldCode === '000000' ? '111111' : '000000') : $oldCode,
        ])->assertSessionHasErrors('code');

        $this->assertGuest();

        $this->post(route('two-factor.verify'), [
            'code' => $newCode,
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);
    }

    /**
     * Pengiriman ulang kode OTP dibatasi untuk mencegah penyalahgunaan.
     */
    public function test_resending_otp_is_rate_limited(): void
    {
        $user = $this->createTwoFactorUser();

        Notification::fake();

        $this->post(route('login.attempt'), [
            'email' => $user->email,
            'password' => 'password',
            'terms_agreed' => '1',
        ]);
        $this->approveLogin($user);

        $this->from(route('two-factor.challenge'))->post(route('two-factor.resend'))
            ->assertSessionHas('status');

        $this->from(route('two-factor.challenge'))->post(route('two-factor.resend'))
            ->assertSessionHasErrors('code');

        Notification::assertSentToTimes($user, EmailOtpNotification::class, 2);
    }

    /**
     * Tantangan tanpa sesi tertunda diarahkan kembali ke halaman login.
     */
    public function test_challenge_without_pending_session_redirects_to_login(): void
    {
        $response = $this->get(route('two-factor.challenge'));

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('status');
    }

    /**
     * Tantangan yang kedaluwarsa diarahkan kembali ke halaman login.
     */
    public function test_expired_challenge_redirects_to_login(): void
    {
        $user = User::factory()->create();

        $response = $this->withSession([
            'two_factor.user_id' => $user->id,
            'two_factor.expires_at' => now()->subMinute()->getTimestamp(),
        ])->get(route('two-factor.challenge'));

        $response->assertRedirect(route('login'));
        $response->assertSessionMissing('two_factor.user_id');
    }

    /**
     * 2FA dapat dinonaktifkan dengan kata sandi yang benar.
     */
    public function test_two_factor_can_be_disabled_with_password(): void
    {
        $user = $this->createTwoFactorUser();

        $response = $this->actingAs($user)->delete(route('two-factor.disable'), [
            'current_password' => 'password',
        ]);

        $response->assertRedirect(route('settings.edit'));
        $response->assertSessionHas('status');
        $this->assertFalse($user->refresh()->hasTwoFactorAuthenticationEnabled());
    }

    /**
     * Penonaktifan 2FA ditolak bila kata sandi salah.
     */
    public function test_two_factor_disable_rejects_wrong_password(): void
    {
        $user = $this->createTwoFactorUser();

        $response = $this->actingAs($user)->delete(route('two-factor.disable'), [
            'current_password' => 'kata-sandi-salah',
        ]);

        $response->assertSessionHasErrors('current_password');
        $this->assertTrue($user->refresh()->hasTwoFactorAuthenticationEnabled());
    }

    /**
     * Rahasia dan kode pemulihan 2FA disimpan terenkripsi di database.
     */
    public function test_two_factor_secrets_are_encrypted_at_rest(): void
    {
        $user = User::factory()->create([
            'two_factor_secret' => 'JBSWY3DPEHPK3PXP',
            'two_factor_recovery_codes' => '["abcd-efgh"]',
        ]);

        $row = DB::table('users')->find($user->id);

        $this->assertNotSame('JBSWY3DPEHPK3PXP', $row->two_factor_secret);
        $this->assertNotSame('["abcd-efgh"]', $row->two_factor_recovery_codes);
        $this->assertSame('JBSWY3DPEHPK3PXP', $user->fresh()->two_factor_secret);
        $this->assertSame('["abcd-efgh"]', $user->fresh()->two_factor_recovery_codes);
    }

    /**
     * Ambil kode OTP terakhir yang dikirim ke pengguna.
     */
    private function otpSentTo(User $user): string
    {
        $code = null;

        Notification::assertSentTo(
            $user,
            EmailOtpNotification::class,
            function (EmailOtpNotification $notification) use (&$code): bool {
                $code = $notification->code;

                return true;
            }
        );

        return $code ?? $this->fail('Kode OTP tidak ditemukan pada notifikasi yang dikirim.');
    }

    /**
     * Setujui percobaan login lewat tautan email dan kirim kode OTP.
     */
    private function approveLogin(User $user): void
    {
        $token = $this->approvalTokenSentTo($user);

        $this->get(route('login.approval.confirm-approve', ['token' => $token]))
            ->assertOk()
            ->assertViewIs('auth.login-approval-confirm');

        $this->post(route('login.approval.approve', ['token' => $token]))
            ->assertOk()
            ->assertViewIs('auth.login-approved');
    }

    /**
     * Ambil token persetujuan login terakhir yang dikirim ke pengguna.
     */
    private function approvalTokenSentTo(User $user): string
    {
        $token = null;

        Notification::assertSentTo(
            $user,
            LoginApprovalNotification::class,
            function (LoginApprovalNotification $notification) use (&$token): bool {
                $token = $notification->token;

                return true;
            }
        );

        return $token ?? $this->fail('Token persetujuan login tidak ditemukan.');
    }

    /**
     * Buat pengguna dengan autentikasi dua faktor aktif.
     */
    private function createTwoFactorUser(): User
    {
        $user = User::factory()->create();
        $user->two_factor_confirmed_at = now();
        $user->save();

        return $user;
    }
}
