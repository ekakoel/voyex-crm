<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use RuntimeException;
use Tests\TestCase;

class PasswordResetFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_registered_user_receives_a_reset_link_with_the_named_reset_route(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'member@example.test']);

        $response = $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => '  MEMBER@EXAMPLE.TEST  ']);

        $response->assertRedirect(route('password.request'))
            ->assertSessionHas('status', ui_phrase('If your email is registered, a password reset link has been sent.'));
        Notification::assertSentTo($user, ResetPassword::class);

        $notification = Notification::sent($user, ResetPassword::class)->first();
        $resetUrl = $notification->toMail($user)->actionUrl;
        $this->assertStringContainsString(route('password.reset', [
            'token' => $notification->token,
            'email' => $user->email,
        ]), $resetUrl);
        $this->assertDatabaseHas('password_reset_tokens', ['email' => $user->email]);
    }

    public function test_unknown_email_gets_the_same_response_without_sending_a_notification(): void
    {
        Notification::fake();

        $response = $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => 'unknown@example.test']);

        $response->assertRedirect(route('password.request'))
            ->assertSessionHas('status', ui_phrase('If your email is registered, a password reset link has been sent.'));
        Notification::assertNothingSent();
    }

    public function test_valid_token_resets_password_and_invalidates_the_token(): void
    {
        $user = User::factory()->create();
        $token = Password::broker()->createToken($user);
        $oldRememberToken = $user->remember_token;
        $newPassword = 'A-secure-password-2026!';

        $response = $this->post(route('password.store'), [
            'token' => $token,
            'email' => $user->email,
            'password' => $newPassword,
            'password_confirmation' => $newPassword,
        ]);

        $response->assertRedirect(route('login'))
            ->assertSessionHas('status', trans(Password::PASSWORD_RESET));
        $this->assertTrue(Hash::check($newPassword, $user->fresh()->password));
        $this->assertNotSame($oldRememberToken, $user->fresh()->remember_token);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
    }

    public function test_invalid_token_does_not_change_the_password(): void
    {
        $user = User::factory()->create();
        $originalPassword = $user->password;

        $response = $this->from(route('password.reset', ['token' => 'invalid-token']))
            ->post(route('password.store'), [
                'token' => 'invalid-token',
                'email' => $user->email,
                'password' => 'A-secure-password-2026!',
                'password_confirmation' => 'A-secure-password-2026!',
            ]);

        $response->assertRedirect(route('password.reset', ['token' => 'invalid-token']))
            ->assertSessionHasErrors('email');
        $this->assertSame($originalPassword, $user->fresh()->password);
    }

    public function test_mail_transport_failure_returns_a_safe_retry_message_instead_of_a_server_error(): void
    {
        $user = User::factory()->create();
        Notification::shouldReceive('send')
            ->once()
            ->andThrow(new RuntimeException('SMTP transport unavailable'));

        $response = $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => $user->email]);

        $response->assertRedirect(route('password.request'))
            ->assertSessionHasErrors([
                'email' => ui_phrase('We could not send the reset email right now. Please try again later.'),
            ]);
    }
}
