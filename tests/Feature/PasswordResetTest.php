<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_sends_a_password_reset_notification_to_the_account_email(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'seller@gmail.com']);

        $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => 'SELLER@gmail.com'])
            ->assertRedirect(route('password.request'))
            ->assertSessionHas('status', __('messages.auth.password_reset_request_neutral'));

        Notification::assertSentTo($user, ResetPasswordNotification::class);
    }

    public function test_unknown_and_missing_emails_receive_the_same_neutral_response(): void
    {
        Notification::fake();
        User::factory()->create(['email' => null]);

        $unknownResponse = $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => 'nobody@gmail.com'])
            ->assertSessionHas('status', __('messages.auth.password_reset_request_neutral'));
        $missingEmailResponse = $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => ''])
            ->assertSessionHas('status', __('messages.auth.password_reset_request_neutral'));

        $this->assertSame(
            $unknownResponse->getSession()->get('status'),
            $missingEmailResponse->getSession()->get('status'),
        );
        Notification::assertNothingSent();
    }

    public function test_expired_password_reset_tokens_are_rejected(): void
    {
        $user = User::factory()->create(['email' => 'seller@gmail.com']);
        $token = Password::createToken($user);
        DB::table('password_reset_tokens')
            ->where('email', $user->email)
            ->update(['created_at' => now()->subMinutes(61)]);

        $this->from(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->post(route('password.update', $token), [
                'token' => $token,
                'email' => $user->email,
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ])
            ->assertSessionHasErrors('email');

        $this->assertFalse(Hash::check('new-password', $user->fresh()->password));
    }

    public function test_successful_reset_changes_remember_token_and_revokes_database_sessions(): void
    {
        $user = User::factory()->create(['email' => 'seller@gmail.com']);
        $originalRememberToken = $user->remember_token;
        $token = Password::createToken($user);

        DB::table('sessions')->insert([
            'id' => 'password-reset-session',
            'user_id' => $user->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'test',
            'payload' => 'payload',
            'last_activity' => time(),
        ]);

        $this->post(route('password.update', $token), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertRedirect(route('login'));

        $user->refresh();
        $this->assertTrue(Hash::check('new-password', $user->password));
        $this->assertNotSame($originalRememberToken, $user->remember_token);
        $this->assertDatabaseMissing('sessions', ['id' => 'password-reset-session']);
    }

    public function test_forgot_and_reset_routes_are_limited_to_five_requests_per_minute(): void
    {
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->from(route('password.request'))
                ->post(route('password.email'), ['email' => 'nobody@gmail.com'])
                ->assertRedirect(route('password.request'));
        }

        $this->post(route('password.email'), ['email' => 'nobody@gmail.com'])
            ->assertTooManyRequests();

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post(route('password.update', 'invalid'), [
                'token' => 'invalid',
                'email' => 'nobody@gmail.com',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ])->assertRedirect();
        }

        $this->post(route('password.update', 'invalid'), [
            'token' => 'invalid',
            'email' => 'nobody@gmail.com',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertTooManyRequests();
    }
}
