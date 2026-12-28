<?php

namespace Tests\Feature;

use App\Models\Club;
use App\Models\CustomExercise;
use App\Models\PerformanceTest;
use App\Models\PersonalBest;
use App\Models\User;
use App\Models\Workout;
use App\Models\WorkoutExercise;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_when_accessing_profile_page(): void
    {
        $response = $this->get('/profile');

        $response->assertRedirect('/login');
    }

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk();
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame('test@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
    }

    public function test_profile_view_displays_name_email_role_and_club_for_authenticated_user(): void
    {
        $club = Club::create(['name' => 'Club de Salvamento Madrid']);

        $user = User::factory()->create([
            'name' => 'Adrian Prueba',
            'email' => 'adrian@example.com',
            'rol' => 'entrenador',
            'club_id' => $club->id,
        ]);

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response
            ->assertOk()
            ->assertSee('Adrian Prueba')
            ->assertSee('adrian@example.com')
            ->assertSee('entrenador')
            ->assertSee('Club de Salvamento Madrid');
    }

    public function test_profile_view_does_not_expose_other_user_data(): void
    {
        $clubA = Club::create(['name' => 'Club A']);
        $clubB = Club::create(['name' => 'Club B']);

        $owner = User::factory()->create([
            'name' => 'Usuario Propio',
            'email' => 'propio@example.com',
            'rol' => 'socorrista',
            'club_id' => $clubA->id,
        ]);

        $other = User::factory()->create([
            'name' => 'Usuario Ajeno',
            'email' => 'ajeno@example.com',
            'rol' => 'entrenador',
            'club_id' => $clubB->id,
        ]);

        $response = $this
            ->actingAs($owner)
            ->get('/profile');

        $response
            ->assertOk()
            ->assertSee('Usuario Propio')
            ->assertSee('propio@example.com')
            ->assertSee('socorrista')
            ->assertSee('Club A')
            ->assertDontSee($other->name)
            ->assertDontSee($other->email)
            ->assertDontSee('Club B');
    }

    public function test_profile_normalizes_legacy_atleta_role_to_socorrista(): void
    {
        $user = User::factory()->create([
            'name' => 'Usuario Legacy',
            'email' => 'legacy@example.com',
            'rol' => 'atleta',
        ]);

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response
            ->assertOk()
            ->assertSee('Usuario Legacy')
            ->assertSee('legacy@example.com')
            ->assertSee('socorrista')
            ->assertDontSee('Perfil de Atleta');
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => $user->email,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->delete('/profile', [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertNull($user->fresh());
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->delete('/profile', [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrors('password')
            ->assertRedirect('/profile');

        $this->assertNotNull($user->fresh());
    }

    public function test_user_can_delete_their_account_when_custom_exercises_are_used_in_other_workouts(): void
    {
        $owner = User::factory()->create();
        $otherTrainer = User::factory()->create();

        $customExercise = CustomExercise::create([
            'user_id' => $owner->id,
            'name' => 'Remada con aletas',
            'description' => 'Serie técnica de remada',
            'default_sets' => 3,
            'default_rest_seconds' => 45,
        ]);

        $workout = Workout::create([
            'creator_user_id' => $otherTrainer->id,
            'title' => 'Entreno mixto',
            'workout_date' => now()->toDateString(),
            'target_scope' => 'club',
        ]);

        WorkoutExercise::create([
            'workout_id' => $workout->id,
            'custom_exercise_id' => $customExercise->id,
            'sort_order' => 0,
            'sets' => 4,
            'meters' => 100,
            'rest_seconds' => 30,
        ]);

        $response = $this
            ->actingAs($owner)
            ->delete('/profile', [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertNull($owner->fresh());

        $customExercise->refresh();
        $this->assertNull($customExercise->user_id);
    }

    public function test_socorrista_profile_displays_personal_best_tests_catalog(): void
    {
        $user = User::factory()->create([
            'rol' => 'socorrista',
        ]);

        PerformanceTest::create([
            'name' => '200 m obstáculos',
            'structure' => '200 m piscina con obstáculos',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Profile/Edit')
                ->where('personalBestTests.0.name', '200 m obstáculos')
                ->where('personalBestTests.0.structure', '200 m piscina con obstáculos')
            );
    }

    public function test_socorrista_profile_includes_attendance_rate_from_completed_historic_sessions_only(): void
    {
        $trainer = User::factory()->create(['rol' => 'entrenador']);
        $club = Club::create([
            'name' => 'Club Asistencia Perfil',
            'admin_user_id' => $trainer->id,
        ]);
        $trainer->update(['club_id' => $club->id]);

        $athlete = User::factory()->create([
            'rol' => 'socorrista',
            'club_id' => $club->id,
            'club_joined_at' => now()->subMonth(),
        ]);

        $clubWorkout = Workout::create([
            'creator_user_id' => $trainer->id,
            'club_id' => $club->id,
            'title' => 'Sesion club completada',
            'workout_date' => Carbon::yesterday()->toDateString(),
            'target_scope' => 'club',
            'is_template' => false,
        ]);

        $groupWorkout = Workout::create([
            'creator_user_id' => $trainer->id,
            'club_id' => $club->id,
            'title' => 'Sesion grupal pendiente',
            'workout_date' => Carbon::yesterday()->subDay()->toDateString(),
            'target_scope' => 'grupo',
            'is_template' => false,
        ]);

        $futureWorkout = Workout::create([
            'creator_user_id' => $trainer->id,
            'club_id' => $club->id,
            'title' => 'Sesion futura',
            'workout_date' => Carbon::tomorrow()->toDateString(),
            'target_scope' => 'club',
            'is_template' => false,
        ]);

        DB::table('workout_assignments')->insert([
            'workout_id' => $groupWorkout->id,
            'user_id' => $athlete->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('workout_completions')->insert([
            'workout_id' => $clubWorkout->id,
            'user_id' => $athlete->id,
            'completed_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this
            ->actingAs($athlete)
            ->get(route('profile.edit'));

        $response
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Profile/Edit')
                ->where('userProfile.attendance_rate', 50)
                ->where('userProfile.attendance_completed_sessions', 1)
                ->where('userProfile.attendance_eligible_sessions', 2)
            );
    }

    public function test_socorrista_can_store_their_own_personal_best(): void
    {
        $user = User::factory()->create([
            'rol' => 'socorrista',
        ]);

        $test = PerformanceTest::create([
            'name' => '100 m socorrista',
            'structure' => '50 m nado + 50 m arrastre con maniquí',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $response = $this
            ->actingAs($user)
            ->patchJson(route('profile.personal-bests.update', $test), [
                'time' => '01:23.45',
            ]);

        $response
            ->assertOk()
            ->assertJsonPath('personal_best.time', '01:23.45');

        $this->assertDatabaseHas('personal_bests', [
            'user_id' => $user->id,
            'performance_test_id' => $test->id,
            'time_centiseconds' => 8345,
        ]);
    }

    public function test_personal_best_rejects_invalid_time_format(): void
    {
        $user = User::factory()->create([
            'rol' => 'socorrista',
        ]);

        $test = PerformanceTest::create([
            'name' => '50 m arrastre de maniquí',
            'structure' => '50 m arrastre reglamentario',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $response = $this
            ->actingAs($user)
            ->patchJson(route('profile.personal-bests.update', $test), [
                'time' => '1 minuto',
            ]);

        $response
            ->assertUnprocessable()
            ->assertJsonValidationErrors('time');
    }

    public function test_updating_personal_best_does_not_modify_another_users_record(): void
    {
        $owner = User::factory()->create([
            'rol' => 'socorrista',
        ]);
        $other = User::factory()->create([
            'rol' => 'socorrista',
        ]);

        $test = PerformanceTest::create([
            'name' => '200 m supersocorrista',
            'structure' => 'Obstáculos + arrastre + tubo',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        PersonalBest::create([
            'user_id' => $other->id,
            'performance_test_id' => $test->id,
            'time_centiseconds' => 9900,
            'recorded_at' => now()->toDateString(),
        ]);

        $this
            ->actingAs($owner)
            ->patchJson(route('profile.personal-bests.update', $test), [
                'time' => '01:40.00',
            ])
            ->assertOk();

        $this->assertDatabaseHas('personal_bests', [
            'user_id' => $other->id,
            'performance_test_id' => $test->id,
            'time_centiseconds' => 9900,
        ]);

        $this->assertDatabaseHas('personal_bests', [
            'user_id' => $owner->id,
            'performance_test_id' => $test->id,
            'time_centiseconds' => 10000,
        ]);
    }

    public function test_trainer_can_read_another_athletes_personal_bests_but_socorrista_cannot(): void
    {
        $club = Club::create(['name' => 'Club Marcas']);
        $otherClub = Club::create(['name' => 'Otro Club']);
        $athlete = User::factory()->create([
            'rol' => 'socorrista',
            'club_id' => $club->id,
        ]);
        $trainer = User::factory()->create([
            'rol' => 'entrenador',
            'club_id' => $club->id,
        ]);
        $foreignTrainer = User::factory()->create([
            'rol' => 'entrenador',
            'club_id' => $otherClub->id,
        ]);
        $clublessTrainer = User::factory()->create(['rol' => 'entrenador']);
        $clublessAthlete = User::factory()->create(['rol' => 'socorrista']);
        $otherAthlete = User::factory()->create([
            'rol' => 'socorrista',
        ]);

        $test = PerformanceTest::create([
            'name' => 'Lanzamiento de cuerda',
            'structure' => '12,5 m + recogida reglamentaria',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        PersonalBest::create([
            'user_id' => $athlete->id,
            'performance_test_id' => $test->id,
            'time_centiseconds' => 1520,
            'recorded_at' => now()->toDateString(),
        ]);

        $this
            ->actingAs($trainer)
            ->getJson(route('users.personal-bests.index', $athlete))
            ->assertOk()
            ->assertJsonPath('tests.0.personal_best.time', '00:15.20');

        $this
            ->actingAs($otherAthlete)
            ->getJson(route('users.personal-bests.index', $athlete))
            ->assertForbidden();

        $this
            ->actingAs($foreignTrainer)
            ->getJson(route('users.personal-bests.index', $athlete))
            ->assertForbidden();

        $this
            ->actingAs($clublessTrainer)
            ->getJson(route('users.personal-bests.index', $clublessAthlete))
            ->assertForbidden();
    }

    public function test_google_account_without_password_is_deleted_by_confirming_the_email(): void
    {
        $user = User::factory()->create([
            'email' => 'google@example.com',
            'google_id' => 'google-1',
            'has_password' => false,
        ]);

        $this->actingAs($user)->from('/profile')
            ->delete('/profile', ['email' => 'otro@example.com'])
            ->assertSessionHasErrors('email');
        $this->assertNotNull($user->fresh());

        $this->actingAs($user)
            ->delete('/profile', ['email' => ' Google@example.com '])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');
        $this->assertGuest();
        $this->assertNull($user->fresh());
    }

    public function test_account_with_password_cannot_be_deleted_by_confirming_the_email(): void
    {
        $user = User::factory()->create(['google_id' => 'google-2']);

        $this->actingAs($user)->from('/profile')
            ->delete('/profile', ['email' => $user->email])
            ->assertSessionHasErrors('password');
        $this->assertNotNull($user->fresh());
    }
}
