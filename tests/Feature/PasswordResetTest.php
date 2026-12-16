<?php

namespace Tests\Feature;

use App\Models\User;
use App\PasswordResetNotification;
use Illuminate\Auth\Events\PasswordReset as PasswordResetEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_links_to_forgot_password(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk();
        $response->assertSee(route('password.request'), false);
        $response->assertSee('Lupa kata sandi?');
    }

    public function test_forgot_password_screen_can_be_rendered(): void
    {
        $response = $this->get(route('password.request'));

        $response->assertOk();
        $response->assertViewIs('auth.forgot-password');
        $response->assertSee('name="terms_agreed"', false);
        $response->assertSee(route('terms'), false);
    }

    public function test_reset_password_screen_can_be_rendered(): void
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);

        $response = $this->get(route('password.reset', [
            'token' => $token,
            'email' => $user->email,
        ]));

        $response->assertOk();
        $response->assertViewIs('auth.reset-password');
        $response->assertViewHas('token', $token);
        $response->assertViewHas('email', $user->email);
        $response->assertSee('name="terms_agreed"', false);
        $response->assertSee(route('terms'), false);
    }

    public function test_reset_link_is_sent_with_password_reset_url(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $response = $this->from(route('password.request'))->post(route('password.email'), [
            'email' => $user->email,
            'terms_agreed' => '1',
        ]);

        $response->assertRedirect(route('password.request'));
        $response->assertSessionHas('status', 'Jika alamat email terdaftar, tautan pengaturan ulang kata sandi telah dikirim.');

        $notification = null;

        Notification::assertSentTo($user, PasswordResetNotification::class, function (PasswordResetNotification $sentNotification) use (&$notification): bool {
            $notification = $sentNotification;

            return true;
        });

        $this->assertNotNull($notification);

        $url = parse_url($notification->url);
        parse_str($url['query'] ?? '', $query);
        $tokenFromUrl = Str::after($url['path'] ?? '', '/reset-password/');

        $this->assertSame($user->email, $query['email'] ?? null);
        $this->assertArrayNotHasKey('terms_agreed', $query);
        $this->assertNotSame($tokenFromUrl, '');
        $this->assertStringStartsWith('/reset-password/', $url['path'] ?? '');
        $this->assertDatabaseHas('password_reset_tokens', ['email' => $user->email]);
    }

    public function test_unknown_email_receives_generic_status_without_notification(): void
    {
        Notification::fake();

        $response = $this->from(route('password.request'))->post(route('password.email'), [
            'email' => 'unknown@example.com',
            'terms_agreed' => '1',
        ]);

        $response->assertRedirect(route('password.request'));
        $response->assertSessionHas('status', 'Jika alamat email terdaftar, tautan pengaturan ulang kata sandi telah dikirim.');
        Notification::assertNothingSent();
    }

    public function test_email_is_required_and_must_be_valid(): void
    {
        Notification::fake();

        $response = $this->from(route('password.request'))->post(route('password.email'), [
            'email' => 'not-an-email',
            'terms_agreed' => '1',
        ]);

        $response->assertRedirect(route('password.request'));
        $response->assertSessionHasErrors('email');
        $this->assertSame('Format alamat email tidak valid.', session('errors')->first('email'));
        Notification::assertNothingSent();
    }

    public function test_forgot_password_requires_terms_agreement(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $response = $this->from(route('password.request'))->post(route('password.email'), [
            'email' => $user->email,
        ]);

        $response->assertRedirect(route('password.request'));
        $response->assertSessionHasErrors('terms_agreed');
        $this->assertSame(
            'Anda harus menyetujui Syarat & Ketentuan sebelum mengirim tautan pengaturan ulang kata sandi.',
            session('errors')->first('terms_agreed'),
        );
        Notification::assertNothingSent();
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
    }

    public function test_password_can_be_reset_with_valid_token(): void
    {
        Event::fake([PasswordResetEvent::class]);

        $user = User::factory()->create([
            'password' => 'old-password',
        ]);
        $token = Password::createToken($user);

        $response = $this->from(route('password.reset', [
            'token' => $token,
            'email' => $user->email,
        ]))->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
            'terms_agreed' => '1',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('status', 'Kata sandi berhasil diperbarui. Silakan masuk dengan kata sandi baru Anda.');
        $this->assertTrue(Hash::check('new-password', $user->fresh()->password));
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);

        Event::assertDispatched(PasswordResetEvent::class, fn (PasswordResetEvent $event): bool => $event->user->is($user));
    }

    public function test_password_is_not_reset_with_invalid_token(): void
    {
        $user = User::factory()->create([
            'password' => 'old-password',
        ]);
        Password::createToken($user);

        $response = $this->from(route('password.reset', [
            'token' => 'invalid-token',
            'email' => $user->email,
        ]))->post(route('password.update'), [
            'token' => 'invalid-token',
            'email' => $user->email,
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
            'terms_agreed' => '1',
        ]);

        $response->assertRedirect(route('password.reset', [
            'token' => 'invalid-token',
            'email' => $user->email,
        ]));
        $response->assertSessionHasErrors('email');
        $this->assertSame('Tautan pengaturan ulang kata sandi tidak valid atau telah kedaluwarsa.', session('errors')->first('email'));
        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));
    }

    public function test_new_password_must_have_minimum_length(): void
    {
        $user = User::factory()->create([
            'password' => 'old-password',
        ]);
        $token = Password::createToken($user);

        $response = $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'short',
            'password_confirmation' => 'short',
            'terms_agreed' => '1',
        ]);

        $response->assertSessionHasErrors('password');
        $this->assertSame('Kata sandi baru minimal 8 karakter.', session('errors')->first('password'));
        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));
    }

    public function test_password_confirmation_must_match(): void
    {
        $user = User::factory()->create([
            'password' => 'old-password',
        ]);
        $token = Password::createToken($user);

        $response = $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'new-password',
            'password_confirmation' => 'different-password',
            'terms_agreed' => '1',
        ]);

        $response->assertSessionHasErrors('password');
        $this->assertSame('Konfirmasi kata sandi tidak cocok.', session('errors')->first('password'));
        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));
    }

    public function test_password_reset_requires_terms_agreement(): void
    {
        Event::fake([PasswordResetEvent::class]);

        $user = User::factory()->create([
            'password' => 'old-password',
        ]);
        $token = Password::createToken($user);

        $response = $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ]);

        $response->assertSessionHasErrors('terms_agreed');
        $this->assertSame(
            'Anda harus menyetujui Syarat & Ketentuan sebelum mengatur ulang kata sandi.',
            session('errors')->first('terms_agreed'),
        );
        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));
        $this->assertDatabaseHas('password_reset_tokens', ['email' => $user->email]);
        Event::assertNotDispatched(PasswordResetEvent::class);
    }

    public function test_forgot_password_requests_are_rate_limited(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        foreach (range(1, 5) as $attempt) {
            $this->post(route('password.email'), [
                'email' => $user->email,
                'terms_agreed' => '1',
            ]);
        }

        $response = $this->post(route('password.email'), [
            'email' => $user->email,
            'terms_agreed' => '1',
        ]);

        $response->assertStatus(429);
    }

    public function test_password_reset_attempts_are_rate_limited(): void
    {
        $user = User::factory()->create();
        Password::createToken($user);

        foreach (range(1, 5) as $attempt) {
            $this->post(route('password.update'), [
                'token' => 'invalid-token',
                'email' => $user->email,
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
                'terms_agreed' => '1',
            ]);
        }

        $response = $this->post(route('password.update'), [
            'token' => 'invalid-token',
            'email' => $user->email,
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
            'terms_agreed' => '1',
        ]);

        $response->assertStatus(429);
    }
}
