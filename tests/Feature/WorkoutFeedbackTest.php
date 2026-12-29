<?php

namespace Tests\Feature;

use App\Models\Club;
use App\Models\CustomExercise;
use App\Models\User;
use App\Models\Workout;
use App\Models\WorkoutCompletion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class WorkoutFeedbackTest extends TestCase
{
    use RefreshDatabase;

    private User $trainer;

    private User $athlete;

    private Workout $workout;

    private CustomExercise $exercise;

    protected function setUp(): void
    {
        parent::setUp();
        $this->trainer = User::factory()->create(['rol' => 'entrenador']);
        $club = Club::create(['name' => 'Club A', 'admin_user_id' => $this->trainer->id]);
        $this->trainer->update(['club_id' => $club->id]);
        $this->athlete = User::factory()->create(['rol' => 'socorrista', 'club_id' => $club->id]);
        $this->exercise = CustomExercise::create([
            'user_id' => $this->trainer->id,
            'name' => 'Remolque',
            'description' => 'Brazo estirado',
            'materials' => "Aletas, Tubo\nManiquí",
            'video_url' => 'https://youtu.be/dQw4w9WgXcQ',
        ]);
        $this->workout = Workout::create([
            'creator_user_id' => $this->trainer->id, 'club_id' => $club->id, 'title' => 'Sesión',
            'workout_date' => today(), 'target_scope' => 'club', 'is_template' => false,
        ]);
        $this->workout->exercises()->create(['custom_exercise_id' => $this->exercise->id, 'sort_order' => 0, 'sets' => 3]);
    }

    private function complete(array $data = [])
    {
        return $this->actingAs($this->athlete)->patch(route('workouts.complete', $this->workout), $data);
    }

    public function test_athlete_sees_exercise_details_even_after_the_trainer_deletes_it(): void
    {
        $this->exercise->delete();

        $this->actingAs($this->athlete)->get(route('entrenamientos.index'))->assertInertia(fn (Assert $page) => $page
            ->where('entrenamientos.0.exercises.0.name', 'Remolque')
            ->where('entrenamientos.0.exercises.0.description', 'Brazo estirado')
            ->where('entrenamientos.0.exercises.0.materials', ['Aletas', 'Tubo', 'Maniquí'])
            ->where('entrenamientos.0.exercises.0.video_url', 'https://youtu.be/dQw4w9WgXcQ'));
    }

    public function test_feedback_is_saved_and_shown_to_the_trainer(): void
    {
        $this->complete([
            'effort' => 8,
            'comment' => 'Hombro cargado',
            'times' => [['position' => 0, 'values' => ['00:35.10', null, '00:36.00']], ['position' => 9, 'values' => ['00:01.00']]],
        ])->assertSessionHasNoErrors();

        $this->actingAs($this->trainer)->get(route('workouts.feedback', $this->workout))->assertInertia(fn (Assert $page) => $page
            ->component('Ejercicios/Valoraciones')
            ->where('summary', ['completed' => 1, 'total' => 1, 'average_effort' => 8, 'ratings' => 1])
            ->where('athletes.0.feedback.comment', 'Hombro cargado')
            ->where('athletes.0.feedback.times', [['position' => 0, 'name' => 'Remolque', 'values' => ['00:35.10', null, '00:36.00']]]));

        $this->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
            ->where('recentFeedback.0.athlete', $this->athlete->name)
            ->where('recentFeedback.0.has_times', true));
    }

    public function test_editing_keeps_the_completion_date_and_a_plain_mark_keeps_the_feedback(): void
    {
        $this->complete(['effort' => 5]);
        WorkoutCompletion::query()->update(['completed_at' => '2026-01-01 10:00:00']);

        $this->complete();
        $this->complete(['effort' => 6, 'comment' => 'Mejor']);

        $completion = WorkoutCompletion::sole();
        $this->assertSame(6, $completion->effort);
        $this->assertSame('Mejor', $completion->comment);
        $this->assertSame('2026-01-01', $completion->completed_at->toDateString());
    }

    public function test_invalid_feedback_is_rejected(): void
    {
        $this->complete(['effort' => 11])->assertSessionHasErrors('effort');
        $this->complete(['times' => [['position' => 0, 'values' => ['00:75.00']]]])->assertSessionHasErrors('times.0.values.0');
        $this->assertSame(0, WorkoutCompletion::count());
    }

    public function test_only_trainers_of_the_club_can_see_feedback(): void
    {
        $this->actingAs($this->athlete)->get(route('workouts.feedback', $this->workout))->assertForbidden();

        $other = User::factory()->create(['rol' => 'entrenador']);
        $other->update(['club_id' => Club::create(['name' => 'Club B', 'admin_user_id' => $other->id])->id]);
        $this->actingAs($other)->get(route('workouts.feedback', $this->workout))->assertForbidden();
    }
}
