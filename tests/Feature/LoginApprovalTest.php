<?php

namespace Tests\Feature;

use App\EmailOtpNotification;
use App\Enums\LoginApprovalStatus;
use App\LoginApprovalNotification;
use App\Models\LoginApprovalSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class LoginApprovalTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Percobaan login akun ber-2FA membuat sesi pending dan mengirim email persetujuan.
     */
    public function test_login_sends_approval_email_with_login_details_and_action_buttons(): void
    {
        $user = $this->createTwoFactorUser();

        Notification::fake();

        $this->post(route('login.attempt'), $this->credentialsFor($user));

        $session = LoginApprovalSession::query()->sole();

        $this->assertTrue($session->isPending());
        $this->assertSame($user->id, $session->user_id);
        Notification::assertSentTo($user, LoginApprovalNotification::class);
        Notification::assertNotSentTo($user, EmailOtpNotification::class);

        $notification = $this->approvalNotificationFor($user);
        $mail = $notification->toMail($user);
        $html = view($mail->view, $mail->viewData)->render();

        $this->assertSame('emails.login-approval', $mail->view);
        $this->assertStringContainsString('Ya, Itu Saya', $html);
        $this->assertStringContainsString('Bukan, Itu Bukan Saya', $html);
        $this->assertStringContainsString($user->email, $html);
        $this->assertStringContainsString('Alamat IP', $html);
    }

    /**
     * Menyetujui tautan mengubah status sesi dan mengirim kode OTP baru.
     */
    public function test_approving_valid_token_marks_session_approved_and_sends_otp(): void
    {
        $user = $this->createTwoFactorUser();

        Notification::fake();

        $this->post(route('login.attempt'), $this->credentialsFor($user));
        $token = $this->approvalTokenFor($user);

        $this->get(route('login.approval.confirm-approve', ['token' => $token]))
            ->assertOk()
            ->assertViewIs('auth.login-approval-confirm')
            ->assertViewHas('action', 'approve');

        $this->assertFalse(LoginApprovalSession::query()->sole()->isApproved());
        Notification::assertNotSentTo($user, EmailOtpNotification::class);

        $response = $this->post(route('login.approval.approve', ['token' => $token]));

        $response->assertOk();
        $response->assertViewIs('auth.login-approved');
        $response->assertViewHas('email', $user->email);

        $this->assertTrue(LoginApprovalSession::query()->sole()->isApproved());
        Notification::assertSentTo($user, EmailOtpNotification::class);

        $this->get(route('two-factor.challenge'))
            ->assertOk()
            ->assertViewIs('auth.two-factor-challenge')
            ->assertViewHas('approved', true);
    }

    /**
     * Tautan persetujuan tetap dapat dibuka dari perangkat lain.
     */
    public function test_approving_from_another_device_shows_confirmation_page(): void
    {
        $user = $this->createTwoFactorUser();
        $token = 'token-dari-perangkat-lain';
        $session = $this->createSessionWithToken($user, $token);

        Notification::fake();

        $this->get(route('login.approval.confirm-approve', ['token' => $token]))
            ->assertOk()
            ->assertViewIs('auth.login-approval-confirm')
            ->assertViewHas('action', 'approve');

        $response = $this->post(route('login.approval.approve', ['token' => $token]));

        $response->assertOk();
        $response->assertViewIs('auth.login-approved');
        $response->assertViewHas('email', $user->email);

        $this->assertTrue($session->refresh()->isApproved());
        Notification::assertSentTo($user, EmailOtpNotification::class);
    }

    /**
     * Token persetujuan yang tidak dikenal ditolak tanpa mengirim OTP.
     */
    public function test_invalid_token_redirects_to_login_with_warning(): void
    {
        $user = $this->createTwoFactorUser();

        Notification::fake();

        $response = $this->get(route('login.approval.confirm-approve', [
            'token' => str_repeat('a', 64),
        ]));

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('warning');
        Notification::assertNotSentTo($user, EmailOtpNotification::class);
    }

    /**
     * Token persetujuan kedaluwarsa tidak dapat dipakai lagi.
     */
    public function test_expired_token_is_rejected_and_marked_expired(): void
    {
        $user = $this->createTwoFactorUser();
        $token = 'token-kedaluwarsa';
        $session = $this->createSessionWithToken($user, $token, [
            'expires_at' => now()->subMinute(),
        ]);

        Notification::fake();

        $response = $this->get(route('login.approval.confirm-approve', ['token' => $token]));

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('warning');
        $this->assertSame(LoginApprovalStatus::Expired, $session->refresh()->status);
        Notification::assertNotSentTo($user, EmailOtpNotification::class);
    }

    /**
     * Menolak tautan membatalkan login dan menghapus sesi/token.
     */
    public function test_rejecting_valid_token_deletes_session_and_redirects_with_warning(): void
    {
        $user = $this->createTwoFactorUser();

        Notification::fake();

        $this->post(route('login.attempt'), $this->credentialsFor($user));
        $token = $this->approvalTokenFor($user);
        $session = LoginApprovalSession::query()->sole();

        $this->get(route('login.approval.confirm-reject', ['token' => $token]))
            ->assertOk()
            ->assertViewIs('auth.login-approval-confirm')
            ->assertViewHas('action', 'reject');

        $this->assertDatabaseHas('login_approval_sessions', ['id' => $session->id]);

        $response = $this->post(route('login.approval.reject', ['token' => $token]));

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('warning');
        $response->assertSessionMissing('two_factor.approval_id');
        $this->assertDatabaseMissing('login_approval_sessions', ['id' => $session->id]);
        $this->assertGuest();
        Notification::assertNotSentTo($user, EmailOtpNotification::class);
    }

    /**
     * Kode OTP tidak dapat diverifikasi sebelum login disetujui.
     */
    public function test_otp_cannot_be_verified_before_approval(): void
    {
        $user = $this->createTwoFactorUser();

        Notification::fake();

        $this->post(route('login.attempt'), $this->credentialsFor($user));

        $response = $this->post(route('two-factor.verify'), [
            'code' => '123456',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('code');
    }

    /**
     * Kode OTP tidak dapat diminta ulang sebelum login disetujui.
     */
    public function test_otp_cannot_be_resent_before_approval(): void
    {
        $user = $this->createTwoFactorUser();

        Notification::fake();

        $this->post(route('login.attempt'), $this->credentialsFor($user));

        $response = $this->post(route('two-factor.resend'));

        $response->assertSessionHasErrors('code');
        Notification::assertNotSentTo($user, EmailOtpNotification::class);
    }

    /**
     * Setelah disetujui, kode OTP yang dikirim dapat dipakai untuk masuk.
     */
    public function test_otp_can_be_verified_after_approval(): void
    {
        $user = $this->createTwoFactorUser();

        Notification::fake();

        $this->post(route('login.attempt'), $this->credentialsFor($user));
        $token = $this->approvalTokenFor($user);

        $this->post(route('login.approval.approve', ['token' => $token]));
        $code = $this->otpSentTo($user);

        $response = $this->post(route('two-factor.verify'), [
            'code' => $code,
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect('/dashboard');
    }

    /**
     * Kredensial masuk standar untuk pengujian.
     *
     * @return array<string, string>
     */
    private function credentialsFor(User $user): array
    {
        return [
            'email' => $user->email,
            'password' => 'password',
            'terms_agreed' => '1',
        ];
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

    /**
     * Buat sesi persetujuan dengan token teks biasa yang diketahui.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function createSessionWithToken(User $user, string $token, array $attributes = []): LoginApprovalSession
    {
        return LoginApprovalSession::factory()->create(array_merge([
            'user_id' => $user->id,
            'token_hash' => hash('sha256', $token),
        ], $attributes));
    }

    /**
     * Ambil token persetujuan dari notifikasi yang dikirim ke pengguna.
     */
    private function approvalTokenFor(User $user): string
    {
        return $this->approvalNotificationFor($user)->token;
    }

    /**
     * Ambil notifikasi persetujuan yang dikirim ke pengguna.
     */
    private function approvalNotificationFor(User $user): LoginApprovalNotification
    {
        $notification = null;

        Notification::assertSentTo(
            $user,
            LoginApprovalNotification::class,
            function (LoginApprovalNotification $sent) use (&$notification): bool {
                $notification = $sent;

                return true;
            }
        );

        return $notification ?? $this->fail('Notifikasi persetujuan login tidak ditemukan.');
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
}
