<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Tests\TestCase;

class AppleAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_apple_driver_is_registered(): void
    {
        config(['services.apple.client_id' => 'com.example.web', 'services.apple.redirect' => 'https://example.com/auth/apple/callback']);

        $this->assertInstanceOf(\SocialiteProviders\Apple\Provider::class, Socialite::driver('apple'));
    }

    public function test_apple_redirect_endpoint_redirects_user_to_provider(): void
    {
        Socialite::shouldReceive('driver')->once()->with('apple')->andReturnSelf();
        Socialite::shouldReceive('stateless')->once()->andReturnSelf();
        Socialite::shouldReceive('cookieNonce')->once()->andReturnSelf();
        Socialite::shouldReceive('redirect')->once()->andReturn(redirect('https://appleid.apple.com/auth/authorize'));

        $response = $this->get(route('auth.apple.redirect'));

        $response->assertRedirect('https://appleid.apple.com/auth/authorize');
    }

    public function test_apple_callback_accepts_post_without_csrf_and_creates_user(): void
    {
        $this->mockAppleUser($this->fakeAppleUser('apple-100', 'Usuario Apple', 'nuevo@privaterelay.appleid.com'));

        $response = $this->post(route('auth.apple.callback'), ['code' => 'abc', 'state' => 'xyz']);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));

        $this->assertDatabaseHas('users', [
            'email' => 'nuevo@privaterelay.appleid.com',
            'name' => 'Usuario Apple',
            'apple_id' => 'apple-100',
        ]);
    }

    public function test_apple_callback_uses_email_prefix_when_apple_sends_no_name(): void
    {
        $this->mockAppleUser($this->fakeAppleUser('apple-150', null, 'socorrista@example.com'));

        $this->post(route('auth.apple.callback'));

        $this->assertDatabaseHas('users', [
            'email' => 'socorrista@example.com',
            'name' => 'socorrista',
        ]);
    }

    public function test_apple_callback_links_existing_user_by_email(): void
    {
        $existing = User::factory()->create([
            'email' => 'existente@example.com',
        ]);

        $this->mockAppleUser($this->fakeAppleUser('apple-200', 'Otro Nombre', 'existente@example.com'));

        $response = $this->post(route('auth.apple.callback'));

        $this->assertAuthenticatedAs($existing->fresh());
        $response->assertRedirect(route('dashboard', absolute: false));

        $this->assertDatabaseHas('users', [
            'id' => $existing->id,
            'apple_id' => 'apple-200',
            'name' => $existing->name,
        ]);
    }

    public function test_apple_callback_finds_user_by_apple_id_when_email_changed(): void
    {
        $existing = User::factory()->create([
            'email' => 'antiguo@example.com',
            'apple_id' => 'apple-300',
        ]);

        $this->mockAppleUser($this->fakeAppleUser('apple-300', null, 'nuevo@example.com'));

        $this->post(route('auth.apple.callback'));

        $this->assertAuthenticatedAs($existing->fresh());
        $this->assertDatabaseCount('users', 1);
    }

    public function test_apple_callback_handles_provider_failure(): void
    {
        Socialite::shouldReceive('driver')->once()->with('apple')->andReturnSelf();
        Socialite::shouldReceive('stateless')->once()->andReturnSelf();
        Socialite::shouldReceive('cookieNonce')->once()->andReturnSelf();
        Socialite::shouldReceive('user')->once()->andThrow(new \Exception('OAuth failed'));

        $response = $this->post(route('auth.apple.callback'));

        $this->assertGuest();
        $response->assertRedirect(route('login'));
        $response->assertSessionHas('error');
    }

    private function mockAppleUser(SocialiteUser $user): void
    {
        Socialite::shouldReceive('driver')->once()->with('apple')->andReturnSelf();
        Socialite::shouldReceive('stateless')->once()->andReturnSelf();
        Socialite::shouldReceive('cookieNonce')->once()->andReturnSelf();
        Socialite::shouldReceive('user')->once()->andReturn($user);
    }

    private function fakeAppleUser(string $id, ?string $name, string $email): SocialiteUser
    {
        $user = new SocialiteUser();
        $user->id = $id;
        $user->name = $name;
        $user->email = $email;

        return $user;
    }
}
