<?php

namespace Tests\Feature;

use App\Http\Controllers\PushSubscriptionController;
use App\Models\Club;
use App\Models\PredefinedExercise;
use App\Models\User;
use App\Models\Workout;
use App\Notifications\WorkoutAsignadoNotification;
use App\Notifications\WorkoutPushNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class WorkoutPushTest extends TestCase
{
    use RefreshDatabase;

    private const ENDPOINT = 'https://fcm.googleapis.com/fcm/send/abc';

    private User $trainer;

    private User $athlete;

    private Club $club;

    protected function setUp(): void
    {
        parent::setUp();
        config(['webpush.vapid.public_key' => 'publica', 'webpush.vapid.private_key' => 'privada']);
        $this->trainer = User::factory()->create(['rol' => 'entrenador']);
        $this->club = Club::create(['name' => 'Club A', 'admin_user_id' => $this->trainer->id]);
        $this->trainer->update(['club_id' => $this->club->id]);
        $this->athlete = User::factory()->create(['rol' => 'socorrista', 'club_id' => $this->club->id]);
    }

    private function subscription(string $endpoint = self::ENDPOINT): array
    {
        return ['endpoint' => $endpoint, 'keys' => ['p256dh' => 'clave', 'auth' => 'token'], 'content_encoding' => 'aes128gcm'];
    }

    private function workout(array $data = []): Workout
    {
        return Workout::create($data + [
            'creator_user_id' => $this->trainer->id, 'club_id' => $this->club->id, 'title' => 'Sesión',
            'workout_date' => now(config('app.local_timezone'))->addDay()->toDateString(), 'target_scope' => 'club', 'is_template' => false,
        ]);
    }

    public function test_device_can_be_registered_and_is_released_on_logout(): void
    {
        $this->actingAs($this->athlete)->postJson(route('push.store'), $this->subscription())->assertOk();
        $this->assertSame(1, $this->athlete->pushSubscriptions()->count());

        $this->withSession([PushSubscriptionController::SESSION_KEY => self::ENDPOINT])->post(route('logout'));
        $this->assertSame(0, $this->athlete->pushSubscriptions()->count());
    }

    public function test_device_moves_to_the_last_account_that_registers_it(): void
    {
        $other = User::factory()->create(['rol' => 'socorrista']);
        $this->actingAs($this->athlete)->postJson(route('push.store'), $this->subscription())->assertOk();
        $this->actingAs($other)->postJson(route('push.store'), $this->subscription())->assertOk();

        $this->assertSame(0, $this->athlete->pushSubscriptions()->count());
        $this->assertSame(1, $other->pushSubscriptions()->count());
    }

    public function test_unknown_push_services_are_rejected(): void
    {
        foreach (['https://169.254.169.254/x', 'https://evil.com/fcm.googleapis.com', 'http://fcm.googleapis.com/x', 'https://fcm.googleapis.com.evil.com/x'] as $endpoint) {
            $this->actingAs($this->athlete)->postJson(route('push.store'), $this->subscription($endpoint))->assertJsonValidationErrors('endpoint');
        }
    }

    public function test_new_workout_and_date_change_reach_the_phone_but_other_edits_do_not(): void
    {
        $this->athlete->updatePushSubscription(self::ENDPOINT, 'clave', 'token', 'aes128gcm');
        $exercise = PredefinedExercise::create(['name' => 'E', 'category' => 'c', 'technical_description' => 'd', 'is_active' => true]);
        $data = [
            'title' => 'Sesión', 'workout_date' => '2027-02-10', 'target_scope' => 'club',
            'exercises' => [['source' => 'predefined', 'exercise_id' => $exercise->id, 'sets' => 3]],
        ];

        Notification::fake();
        $this->actingAs($this->trainer)->post(route('workouts.store'), $data);
        $this->assertPush('nuevo');

        $workout = Workout::sole();
        Notification::fake();
        $this->patch(route('workouts.update', $workout), ['title' => 'Otro título'] + $data);
        Notification::assertSentTo($this->athlete, WorkoutAsignadoNotification::class, fn ($n) => $n->kind === 'actualizado');
        // En los tests la aplicación no se reinicia entre peticiones y repite los envíos ya hechos tras responder.
        Notification::assertNotSentTo($this->athlete, WorkoutPushNotification::class, fn ($n) => $n->kind !== 'nuevo');

        Notification::fake();
        $this->patchJson(route('workouts.reschedule', $workout), ['workout_date' => '2027-02-12'])->assertOk();
        $this->assertPush('fecha');

        Notification::fake();
        $this->patchJson(route('workouts.reschedule', $workout), ['workout_date' => '2027-02-12'])->assertOk();
        Notification::assertNotSentTo($this->athlete, WorkoutAsignadoNotification::class);
    }

    private function assertPush(string $kind): void
    {
        Notification::assertSentTo($this->athlete, WorkoutPushNotification::class, fn ($n) => $n->kind === $kind);
        Notification::assertNotSentTo($this->trainer, WorkoutPushNotification::class);
    }

    public function test_push_message_explains_the_date_change(): void
    {
        $workout = $this->workout(['workout_date' => '2027-01-05']);
        $message = (new WorkoutPushNotification($workout, 'fecha', now()->setDate(2027, 1, 4)))->toWebPush($this->athlete)->toArray();

        $this->assertSame('Pasa del lunes 4 de enero al martes 5 de enero.', $message['body']);
        $this->assertSame('/entrenamientos?entreno='.$workout->id, $message['data']['url']);
    }

    public function test_reminders_are_sent_once_and_again_if_the_date_changes(): void
    {
        Notification::fake();
        $workout = $this->workout();
        $this->workout(['title' => 'Otro día', 'workout_date' => today()->addDays(9)]);
        $this->workout(['title' => 'Plantilla', 'is_template' => true]);

        $this->artisan('workouts:send-reminders')->assertSuccessful();
        $this->artisan('workouts:send-reminders')->assertSuccessful();
        Notification::assertSentToTimes($this->athlete, WorkoutAsignadoNotification::class, 1);
        Notification::assertNotSentTo($this->trainer, WorkoutAsignadoNotification::class);

        $workout->update(['reminder_sent_for' => today()->subWeek()]);
        $this->artisan('workouts:send-reminders')->assertSuccessful();
        Notification::assertSentToTimes($this->athlete, WorkoutAsignadoNotification::class, 2);
    }
}
