<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_link_is_emailed_and_ignores_a_forged_host(): void
    {
        Notification::fake();
        config()->set('app.url', 'https://mdms.example');
        $user = User::factory()->create(['email' => 'amina@example.com']);

        $this->get('/login')->assertSee(route('password.request'));
        $this->post('http://evil.example/forgot-password', ['email' => ' Amina@Example.com '])->assertSessionHas('status');

        Notification::assertSentTo($user, ResetPassword::class, fn (ResetPassword $n) => str_starts_with(
            $n->toMail($user)->actionUrl, "https://mdms.example/reset-password/{$n->token}?email=amina",
        ));
    }

    public function test_unknown_email_gets_the_same_answer(): void
    {
        Notification::fake();
        User::factory()->create(['email' => 'amina@example.com']);

        $known = $this->post('/forgot-password', ['email' => 'amina@example.com'])->getSession()->get('status');
        $unknown = $this->post('/forgot-password', ['email' => 'nobody@example.com'])->assertSessionHasNoErrors()->getSession()->get('status');

        $this->assertSame($known, $unknown);
        Notification::assertCount(1);
    }

    public function test_valid_token_changes_the_password_once_and_revokes_api_tokens(): void
    {
        $user = User::factory()->create(['email' => 'amina@example.com']);
        $user->createToken('phone');
        $token = Password::createToken($user);
        $payload = ['token' => $token, 'email' => 'amina@example.com', 'password' => 'NewPass123', 'password_confirmation' => 'NewPass123'];

        $this->get("/reset-password/{$token}?email=amina@example.com")->assertOk()->assertSee('amina@example.com');
        $this->post('/reset-password', $payload)->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('NewPass123', $user->fresh()->password));
        $this->assertSame(0, $user->tokens()->count());
        $this->post('/reset-password', $payload)->assertSessionHasErrors('email');
    }

    public function test_invalid_token_or_weak_password_is_rejected(): void
    {
        $user = User::factory()->create(['email' => 'amina@example.com']);

        $this->post('/reset-password', ['token' => 'wrong', 'email' => $user->email, 'password' => 'NewPass123', 'password_confirmation' => 'NewPass123'])
            ->assertSessionHasErrors('email');
        $this->post('/reset-password', ['token' => Password::createToken($user), 'email' => $user->email, 'password' => 'short', 'password_confirmation' => 'short'])
            ->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }
}
