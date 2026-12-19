<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    private const RESET_LINK_STATUS_MESSAGE = 'Si el correo está registrado, recibirás un enlace para restablecer tu contraseña.';

    public function test_reset_password_link_screen_can_be_rendered(): void
    {
        $response = $this->get('/forgot-password');

        $response->assertStatus(200);
    }

    public function test_reset_password_link_can_be_requested(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $response = $this->post('/forgot-password', ['email' => $user->email]);

        $response->assertSessionHas('status', self::RESET_LINK_STATUS_MESSAGE);

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_reset_password_email_uses_custom_template(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user) {
            $mail = $notification->toMail($user);

            $this->assertSame('emails.reset-password', $mail->view);
            $this->assertSame('Restablece tu contraseña - Train & Rescue', $mail->subject);
            $this->assertStringContainsString($notification->token, $mail->viewData['actionUrl']);

            return true;
        });
    }

    public function test_reset_password_link_request_for_unknown_email_returns_generic_message(): void
    {
        Notification::fake();

        $response = $this->post('/forgot-password', ['email' => 'noexiste@example.com']);

        $response
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', self::RESET_LINK_STATUS_MESSAGE);

        Notification::assertNothingSent();
    }

    public function test_reset_password_link_request_requires_a_valid_email_format(): void
    {
        $response = $this->from('/forgot-password')->post('/forgot-password', ['email' => 'correo-invalido']);

        $response
            ->assertRedirect('/forgot-password')
            ->assertSessionHasErrors('email');
    }

    public function test_reset_password_screen_can_be_rendered(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) {
            $response = $this->get('/reset-password/'.$notification->token);

            $response->assertStatus(200);

            return true;
        });
    }

    public function test_password_can_be_reset_with_valid_token(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
            $response = $this->post('/reset-password', [
                'token' => $notification->token,
                'email' => $user->email,
                'password' => 'NuevaClave1!',
                'password_confirmation' => 'NuevaClave1!',
            ]);

            $response
                ->assertSessionHasNoErrors()
                ->assertRedirect(route('login'));

            return true;
        });
    }
}
