<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_is_available(): void
    {
        $this->get('/login')->assertOk();
    }

    public function test_administrator_can_access_dashboard(): void
    {
        $user = User::factory()->create(['role' => 'admin']);

        $this->actingAs($user)
            ->get('/admin')
            ->assertOk();
    }

    public function test_editor_is_forbidden_from_administration(): void
    {
        $user = User::factory()->create(['role' => 'editor']);

        $this->actingAs($user)
            ->get('/admin')
            ->assertForbidden();
    }

    public function test_invalid_credentials_are_rejected(): void
    {
        $this->post('/login', [
            'email' => 'missing@example.com',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');
    }

    public function test_valid_credentials_authenticate_user(): void
    {
        $user = User::factory()->create([
            'password' => 'password',
            'role' => 'admin',
        ]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])
            ->assertRedirect('/admin');

        $this->assertAuthenticatedAs($user);
    }

    public function test_password_reset_link_is_sent_and_can_reset_the_password(): void
    {
        Notification::fake([ResetPassword::class]);
        $user = User::factory()->create([
            'email' => 'admin@example.test',
            'password' => 'OldSecurePassword1!',
            'role' => 'admin',
        ]);

        $this->post('/forgot-password', ['email' => $user->email])
            ->assertRedirect()
            ->assertSessionHas('status', 'Si un compte correspond à cette adresse, un lien de réinitialisation sera envoyé.');

        $token = '';
        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use (&$token): bool {
            $token = $notification->token;

            return true;
        });
        $this->assertNotSame('', $token);

        $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))->assertOk();

        $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'NewSecurePassword1!',
            'password_confirmation' => 'NewSecurePassword1!',
        ])
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Votre mot de passe a été réinitialisé. Vous pouvez vous connecter.');

        $this->assertTrue(Hash::check('NewSecurePassword1!', $user->fresh()->password));
        $this->assertDatabaseCount('password_reset_tokens', 0);
    }

    public function test_password_reset_request_does_not_reveal_unknown_accounts(): void
    {
        Notification::fake([ResetPassword::class]);

        $this->post('/forgot-password', ['email' => 'unknown@example.test'])
            ->assertSessionHas('status', 'Si un compte correspond à cette adresse, un lien de réinitialisation sera envoyé.');

        Notification::assertNothingSent();
        $this->assertDatabaseCount('password_reset_tokens', 0);
    }

    public function test_login_attempts_are_rate_limited(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/login', [
                'email' => 'throttled@example.test',
                'password' => 'wrong-password',
            ])->assertSessionHasErrors('email');
        }

        $this->post('/login', [
            'email' => 'throttled@example.test',
            'password' => 'wrong-password',
        ])->assertTooManyRequests();
    }

    public function test_public_registration_is_not_available(): void
    {
        $this->get('/register')->assertNotFound();
    }
}
