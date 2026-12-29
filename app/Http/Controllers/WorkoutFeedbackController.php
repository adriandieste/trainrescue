<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Workout;
use App\Models\WorkoutCompletion;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class WorkoutFeedbackController extends Controller
{
    public function show(Workout $workout): Response
    {
        Gate::authorize('viewFeedback', $workout);

        $completions = $workout->completions()->get()->keyBy('user_id');

        // Quien entró en el club después del entreno solo aparece si lo completó.
        $athletes = $workout->recipients()
            ->orderBy('name')
            ->get()
            ->filter(fn (User $user) => $completions->has($user->id)
                || ! $user->club_joined_at
                || ! $workout->workout_date
                || $user->club_joined_at->toDateString() <= $workout->workout_date->toDateString());

        $rows = $athletes->map(function (User $user) use ($completions): array {
            /** @var WorkoutCompletion|null $completion */
            $completion = $completions->get($user->id);

            return [
                'id' => $user->id,
                'name' => $user->name,
                'avatar_url' => $user->avatar ? asset('storage/'.$user->avatar) : null,
                'completed' => $completion !== null,
                'feedback' => $completion?->feedback(),
            ];
        })->values();

        $efforts = $rows->pluck('feedback.effort')->filter();

        return Inertia::render('Ejercicios/Valoraciones', [
            'workout' => [
                'id' => $workout->id,
                'title' => $workout->title,
                'workout_date_formatted' => $workout->workout_date?->format('d/m/Y'),
            ],
            'athletes' => $rows,
            'summary' => [
                'completed' => $rows->where('completed', true)->count(),
                'total' => $rows->count(),
                'average_effort' => $efforts->isEmpty() ? null : round($efforts->avg(), 1),
                'ratings' => $efforts->count(),
            ],
        ]);
    }
}
