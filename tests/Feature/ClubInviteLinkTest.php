<?php

namespace Tests\Feature;

use App\Models\Club;
use App\Models\ClubInvitation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ClubInviteLinkTest extends TestCase
{
    use RefreshDatabase;

    private User $trainer;

    private Club $club;

    protected function setUp(): void
    {
        parent::setUp();
        $this->trainer = User::factory()->create(['rol' => 'entrenador']);
        $this->club = Club::create(['name' => 'Club A', 'admin_user_id' => $this->trainer->id]);
        $this->trainer->update(['club_id' => $this->club->id]);
    }

    private function estado(?User $user, string $url): string
    {
        $response = $user ? $this->actingAs($user)->get($url) : $this->get($url);

        return $response->inertiaProps('estado');
    }

    public function test_socorrista_joins_with_the_link(): void
    {
        $user = User::factory()->create(['rol' => 'socorrista']);
        ClubInvitation::create(['club_id' => $this->club->id, 'inviter_user_id' => $this->trainer->id, 'invited_user_id' => $user->id, 'status' => 'pending']);

        $this->assertSame('listo', $this->estado($user, $this->club->inviteUrl()));
        $this->assertNull($user->fresh()->club_id);

        $this->post($this->club->inviteUrl())->assertRedirect(route('dashboard'));
        $this->assertSame($this->club->id, $user->fresh()->club_id);
        $this->assertNotNull($user->fresh()->club_joined_at);
        $this->assertSame(0, ClubInvitation::count());
        $this->assertSame('miembro', $this->estado($user->fresh(), $this->club->inviteUrl()));
    }

    public function test_new_user_returns_to_the_club_after_registering_verifying_and_choosing_a_role(): void
    {
        $url = $this->club->inviteUrl();
        $this->assertSame('invitado', $this->estado(null, $url));

        $this->post(route('register'), [
            'name' => 'Nueva', 'email' => 'nueva@example.com', 'password' => 'Secreta1!', 'password_confirmation' => 'Secreta1!',
        ])->assertRedirect(route('dashboard', absolute: false));

        $user = User::where('email', 'nueva@example.com')->sole();
        $this->assertSame($this->club->invitation_code, $user->pending_club_code);

        $user->markEmailAsVerified();
        $this->actingAs($user->fresh())->get(route('dashboard'))->assertOk();
        $this->post(route('onboarding.update-rol'), ['rol' => 'socorrista'])->assertRedirect(route('dashboard'));
        $this->get(route('dashboard'))->assertRedirect($url);

        $this->assertSame('listo', $this->estado(null, $url));
        $this->assertNull($user->fresh()->pending_club_code);
        $this->get(route('dashboard'))->assertOk();
    }

    public function test_existing_user_is_sent_to_the_club_after_logging_in(): void
    {
        $user = User::factory()->create(['rol' => 'socorrista']);
        $this->get($this->club->inviteUrl());
        $this->post(route('login'), ['email' => $user->email, 'password' => 'password']);
        $this->get(route('dashboard'))->assertRedirect($this->club->inviteUrl());
    }

    public function test_trainers_and_members_of_other_clubs_cannot_join(): void
    {
        $trainer = User::factory()->create(['rol' => 'entrenador']);
        $other = Club::create(['name' => 'Club B', 'admin_user_id' => $trainer->id]);
        $member = User::factory()->create(['rol' => 'socorrista', 'club_id' => $other->id]);

        foreach ([[$trainer, 'entrenador', null], [$member, 'otro_club', $other->id]] as [$user, $status, $clubId]) {
            $this->assertSame($status, $this->estado($user, $this->club->inviteUrl()));
            $this->post($this->club->inviteUrl())->assertRedirect($this->club->inviteUrl());
            $this->assertSame($clubId, $user->fresh()->club_id);
        }
    }

    public function test_only_the_admin_sees_and_regenerates_the_link(): void
    {
        $old = $this->club->inviteUrl();
        $member = User::factory()->create(['rol' => 'socorrista', 'club_id' => $this->club->id]);
        $coach = User::factory()->create(['rol' => 'entrenador', 'club_id' => $this->club->id]);

        $this->actingAs($member)->get(route('dashboard'))->assertDontSee($this->club->invitation_code);
        $this->actingAs($coach)->get(route('dashboard'))->assertDontSee($this->club->invitation_code);
        $this->actingAs($coach)->post(route('clubs.invite-link.regenerate', $this->club))->assertForbidden();

        $this->actingAs($this->trainer)->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page->where('inviteUrl', $old));
        $this->post(route('clubs.invite-link.regenerate', $this->club))->assertRedirect();

        $this->get($old)->assertNotFound();
        $this->get($this->club->fresh()->inviteUrl())->assertOk();
    }
}
