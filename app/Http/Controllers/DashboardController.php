<?php

namespace App\Http\Controllers;

use App\Http\Requests\CompletarWorkoutRequest;
use App\Models\ClubInvitation;
use App\Models\ClubJoinRequest;
use App\Models\User;
use App\Models\Workout;
use App\Models\WorkoutCompletion;
use App\Models\WorkoutExercise;
use App\Support\AttendanceStats;
use App\Support\ChronoTime;
use App\Support\ExerciseMaterials;
use App\Notifications\WorkoutAsignadoNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request): Response|RedirectResponse
    {
        $user = $request->user()->load('club');

        // Llegó con un enlace de club y ya ha terminado de registrarse.
        if ($user->rol !== null && $user->pending_club_code) {
            return redirect()->route('clubs.join.show', ['code' => $user->pending_club_code]);
        }

        // Usuario sin rol: mostrar pantalla de espera mientras el modal de onboarding
        // recoge su elección (mustSelectRole=true se comparte via HandleInertiaRequests)
        if ($user->rol === null) {
            return Inertia::render('DashboardAtleta', [
                'invitationsTitle'   => 'Bienvenida',
                'pendingInvitations' => [],
                'clubmates'          => [],
                'entrenamientos'     => [],
                'entrenamientoHoy'   => null,
                'notificaciones'     => [],
            ]);
        }

        if ($user->rol === 'entrenador') {
            $pendingCount  = 0;
            $members       = null;
            $pendingInvitations = [];
            $searchResults = [];
            $search        = '';

            if ($user->club_id && $user->club?->admin_user_id === $user->id) {
                $club = $user->club;

                $pendingCount = ClubJoinRequest::where('club_id', $user->club_id)
                    ->where('status', 'pending')
                    ->count();

                $search = trim((string) $request->query('search', ''));

                $members = AttendanceStats::addAttendanceSelects($club->users()
                    ->orderBy('name')
                )
                    ->paginate(10)
                    ->through(fn (User $member) => [
                        'id'         => $member->id,
                        'name'       => $member->name,
                        'email'      => $member->email,
                        'avatar_url' => $member->avatar ? asset('storage/' . $member->avatar) : null,
                        'role'       => $member->rol,
                        'role_label' => $member->rol === 'entrenador' ? 'Entrenador' : 'Socorrista',
                        'attendance_rate' => $member->attendance_rate,
                        'attendance_completed_sessions' => $member->attendance_completed_sessions,
                        'attendance_eligible_sessions' => $member->attendance_eligible_sessions,
                    ])
                    ->withQueryString();

                $pendingInvitationUserIds = ClubInvitation::where('club_id', $club->id)
                    ->where('status', 'pending')
                    ->pluck('invited_user_id')
                    ->all();

                $pendingJoinRequestUserIds = ClubJoinRequest::where('club_id', $club->id)
                    ->where('status', 'pending')
                    ->pluck('user_id')
                    ->all();

                if ($search !== '') {
                    $searchResults = User::query()
                        ->whereIn('rol', ['socorrista', 'atleta'])
                        ->where(fn ($q) => $q->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%"))
                        ->orderBy('name')
                        ->limit(10)
                        ->get()
                        ->map(function (User $candidate) use ($club, $pendingInvitationUserIds, $pendingJoinRequestUserIds) {
                            $statusLabel = 'Disponible';
                            $canInvite   = true;

                            if ($candidate->club_id === $club->id) {
                                $statusLabel = 'Ya pertenece a tu club';
                                $canInvite   = false;
                            } elseif ($candidate->club_id !== null) {
                                $statusLabel = 'Ya pertenece a otro club';
                                $canInvite   = false;
                            } elseif (in_array($candidate->id, $pendingInvitationUserIds, true)) {
                                $statusLabel = 'Invitación pendiente';
                                $canInvite   = false;
                            } elseif (in_array($candidate->id, $pendingJoinRequestUserIds, true)) {
                                $statusLabel = 'Solicitud pendiente';
                                $canInvite   = false;
                            }

                            return [
                                'id'           => $candidate->id,
                                'name'         => $candidate->name,
                                'email'        => $candidate->email,
                                'avatar_url'   => $candidate->avatar ? asset('storage/' . $candidate->avatar) : null,
                                'can_invite'   => $canInvite,
                                'status_label' => $statusLabel,
                            ];
                        })
                        ->values()
                        ->all();
                }

                $pendingInvitations = ClubInvitation::with('invitedUser')
                    ->where('club_id', $club->id)
                    ->where('status', 'pending')
                    ->latest()
                    ->get()
                    ->map(fn (ClubInvitation $invitation) => [
                        'id'           => $invitation->id,
                        'invited_user' => [
                            'id'         => $invitation->invitedUser->id,
                            'name'       => $invitation->invitedUser->name,
                            'email'      => $invitation->invitedUser->email,
                            'avatar_url' => $invitation->invitedUser->avatar
                                ? asset('storage/' . $invitation->invitedUser->avatar)
                                : null,
                        ],
                        'status'     => $invitation->status,
                        'created_at' => $invitation->created_at->diffForHumans(),
                    ])
                    ->all();
            }

            return Inertia::render('Dashboard', [
                'pendingRequestsCount' => $pendingCount,
                'members'             => $members,
                'pendingInvitations'  => $pendingInvitations,
                'searchResults'       => $searchResults,
                'filters'             => ['search' => $search],
                'inviteUrl'           => $members ? $user->club->inviteUrl() : null,
                'recentFeedback'      => $this->recentFeedback($user),
            ]);
        }

        if (in_array($user->rol, ['socorrista', 'atleta'], true)) {
            $pendingInvitations = ClubInvitation::with(['club', 'inviter'])
                ->where('invited_user_id', $user->id)
                ->where('status', 'pending')
                ->latest()
                ->get()
                ->map(fn (ClubInvitation $invitation) => [
                    'id' => $invitation->id,
                    'club' => [
                        'id' => $invitation->club->id,
                        'name' => $invitation->club->name,
                        'logo_url' => $invitation->club->logo_path ? asset('storage/' . $invitation->club->logo_path) : null,
                    ],
                    'trainer' => [
                        'id' => $invitation->inviter->id,
                        'name' => $invitation->inviter->name,
                        'email' => $invitation->inviter->email,
                    ],
                    'created_at' => $invitation->created_at->diffForHumans(),
                ]);

            $clubmates = [];
            if ($user->club_id) {
                $clubmates = $user->club->users()
                    ->orderBy('name')
                    ->get()
                    ->map(fn (User $member) => [
                        'id' => $member->id,
                        'name' => $member->name,
                        'email' => $member->email,
                        'avatar_url' => $member->avatar ? asset('storage/' . $member->avatar) : null,
                        'role' => $member->rol,
                        'role_label' => $member->rol === 'entrenador' ? 'Entrenador' : 'Socorrista',
                    ])
                    ->all();
            }

            $entrenamientos = [];
            $entrenamientoHoy = null;
            if ($user->club_id) {
                $entrenamientos = $this->workoutsForAthlete($user);
                $entrenamientoHoy = collect($entrenamientos)
                    ->where('workout_date', $this->today())
                    ->sortByDesc('id')
                    ->first();
            }

            return Inertia::render('DashboardAtleta', [
                'invitationsTitle'   => 'Invitaciones',
                'pendingInvitations' => $pendingInvitations,
                'clubmates'          => $clubmates,
                'entrenamientos'     => $entrenamientos,
                'entrenamientoHoy'   => $entrenamientoHoy,
                'notificaciones'     => $this->buildNotificaciones($user),
            ]);
        }
        abort(403, 'Acceso denegado: Rol no reconocido.');
    }

    public function markWorkoutCompleted(CompletarWorkoutRequest $request, Workout $workout): RedirectResponse
    {
        $user = $request->user();

        if (! in_array($user->rol, ['socorrista', 'atleta'], true)) {
            abort(403, 'Solo atletas o socorristas pueden marcar entrenamientos como completados.');
        }

        if (! $user->club_id) {
            return redirect()->route('dashboard')->with('error', 'No perteneces a un club.');
        }

        $visibleWorkout = Workout::query()
            ->visibleTo($user)
            ->whereKey($workout->id)
            ->whereDate('workout_date', '<=', $this->today())
            ->with(['exercises.predefinedExercise', 'exercises.customExercise' => fn ($query) => $query->withTrashed()])
            ->first();

        if (! $visibleWorkout) {
            return redirect()->route('dashboard')->with('error', 'No puedes marcar este entrenamiento como completado.');
        }

        $completion = WorkoutCompletion::firstOrNew([
            'user_id' => $user->id,
            'workout_id' => $visibleWorkout->id,
        ]);
        $alreadyCompleted = $completion->exists;
        $completion->completed_at ??= now();

        // Volver a marcarlo sin enviar valoración no borra la que ya hubiera.
        $validated = $request->validated();
        foreach (['effort', 'comment'] as $field) {
            if (array_key_exists($field, $validated)) {
                $completion->{$field} = $validated[$field];
            }
        }
        if (array_key_exists('times', $validated)) {
            $completion->times = $this->timesByExercise($visibleWorkout, $validated['times'] ?? []);
        }

        $completion->save();

        return redirect()->back(fallback: route('dashboard'))->with('success', $alreadyCompleted
            ? 'Valoración guardada.'
            : 'Entrenamiento marcado como completado.');
    }

    /**
     * Los tiempos se guardan con el nombre del ejercicio porque, al editar un entreno, sus líneas se vuelven a crear.
     *
     * @param array<int, array{position: int, values: array<int, ?string>}> $times
     * @return array<int, array{position: int, name: string, values: array<int, ?int>}>|null
     */
    private function timesByExercise(Workout $workout, array $times): ?array
    {
        $lines = $workout->exercises->values();

        return collect($times)
            ->filter(fn (array $line) => $lines->has((int) $line['position'])
                && collect($line['values'])->filter()->isNotEmpty())
            ->map(fn (array $line): array => [
                'position' => (int) $line['position'],
                'name' => $this->exerciseName($lines[(int) $line['position']]),
                'values' => array_map(
                    fn (?string $value) => $value ? ChronoTime::toCentiseconds($value) : null,
                    array_values($line['values']),
                ),
            ])
            ->unique('position')
            ->sortBy('position')
            ->values()
            ->all() ?: null;
    }

    /** Día actual de los usuarios: a medianoche en España el servidor (UTC) sigue en el día anterior. */
    private function today(): string
    {
        return now(config('app.local_timezone'))->toDateString();
    }

    private function exerciseName(WorkoutExercise $line): string
    {
        return $line->predefinedExercise?->name ?? $line->customExercise?->name ?? 'Ejercicio';
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function workoutsForAthlete(User $user): array
    {
        $completions = WorkoutCompletion::where('user_id', $user->id)->get()->keyBy('workout_id');

        return Workout::query()
            ->visibleTo($user)
            ->with([
                'exercises.predefinedExercise',
                // Un ejercicio que el entrenador ya ha borrado sigue formando parte del entreno.
                'exercises.customExercise' => fn ($query) => $query->withTrashed(),
            ])
            ->orderBy('workout_date')
            ->get()
            ->map(fn (Workout $workout) => $this->mapWorkoutForAtletaDashboard($workout, $completions->get($workout->id)))
            ->all();
    }

    /**
     * Últimas valoraciones de los socorristas del club, para el inicio del entrenador.
     *
     * @return array<int, array<string, mixed>>
     */
    private function recentFeedback(User $trainer): array
    {
        if (! $trainer->club_id) {
            return [];
        }

        return WorkoutCompletion::query()
            ->withFeedback()
            ->whereHas('workout', fn ($query) => $query->where('club_id', $trainer->club_id))
            ->whereHas('user', fn ($query) => $query
                ->where('club_id', $trainer->club_id)
                ->whereIn('rol', ['socorrista', 'atleta']))
            ->with(['workout:id,title,workout_date', 'user:id,name'])
            ->latest('updated_at')
            ->limit(5)
            ->get()
            ->map(fn (WorkoutCompletion $completion): array => [
                'id' => $completion->id,
                'athlete' => $completion->user->name,
                'workout_id' => $completion->workout_id,
                'workout_title' => $completion->workout->title,
                'effort' => $completion->effort,
                'comment' => $completion->comment,
                'has_times' => $completion->times !== null,
            ])
            ->all();
    }

    private function mapWorkoutForAtletaDashboard(Workout $workout, ?WorkoutCompletion $completion): array
    {
        $workoutDate = $workout->workout_date?->format('Y-m-d');
        $today = $this->today();
        $isCompleted = $completion !== null;

        $completionStatus = 'future';
        if ($isCompleted && $workoutDate && $workoutDate <= $today) {
            $completionStatus = 'completed';
        } elseif ($workoutDate && $workoutDate < $today) {
            $completionStatus = 'pending';
        }

        return [
            'id'                     => $workout->id,
            'title'                  => $workout->title,
            'workout_date'           => $workoutDate,
            'workout_date_formatted' => $workout->workout_date?->format('d/m/Y'),
            'is_completed'           => $isCompleted,
            'completion_status'      => $completionStatus,
            'feedback'               => $completion?->feedback(),
            'exercises'              => $workout->exercises->map(function ($line) {
                $label = $line->sets . ' x';
                if ($line->meters) {
                    $label .= ' ' . $line->meters . 'm';
                } else {
                    $label .= ' series';
                }
                if ($line->rest_seconds !== null) {
                    $label .= ' — Descanso: ' . $line->rest_seconds . 's';
                }
                return [
                    'name'         => $this->exerciseName($line),
                    'description'  => $line->predefinedExercise?->technical_description ?? $line->customExercise?->description,
                    'materials'    => $line->predefinedExercise
                        ? ($line->predefinedExercise->materials ?? [])
                        : ExerciseMaterials::parse($line->customExercise?->materials),
                    'video_url'    => $line->customExercise?->video_url,
                    'sets'         => $line->sets,
                    'meters'       => $line->meters,
                    'rest_seconds' => $line->rest_seconds,
                    'load_label'   => $label,
                ];
            })->values()->all(),
        ];
    }

    private function buildNotificaciones(User $user): array
    {
        if (! Schema::hasTable('notifications')) {
            return [];
        }

        return $user->unreadNotifications()
            ->where('type', WorkoutAsignadoNotification::class)
            ->latest()
            ->take(10)
            ->get()
            ->map(fn ($n) => [
                'id'                     => $n->id,
                'workout_id'             => $n->data['workout_id'],
                'workout_title'          => $n->data['workout_title'],
                'workout_date_formatted' => $n->data['workout_date_formatted'] ?? null,
                'created_at'             => $n->created_at->diffForHumans(),
            ])
            ->values()
            ->all();
    }

    public function calendarioAtleta(Request $request): Response
    {
        $user = $request->user()->load('club');

        if (! in_array($user->rol, ['socorrista', 'atleta'], true)) {
            abort(403, 'Solo atletas o socorristas pueden acceder al calendario.');
        }

        if (! $user->club_id) {
            return Inertia::render('CalendarioAtleta', ['entrenamientos' => []]);
        }

        return Inertia::render('CalendarioAtleta', ['entrenamientos' => $this->workoutsForAthlete($user)]);
    }

    public function entrenamientosIndex(Request $request): Response
    {
        $user = $request->user()->load('club');

        if (! in_array($user->rol, ['socorrista', 'atleta'], true)) {
            abort(403, 'Solo atletas o socorristas pueden acceder a los entrenamientos.');
        }

        if (! $user->club_id) {
            return Inertia::render('Ejercicios/EntrenosSocorrista', ['entrenamientos' => []]);
        }

        return Inertia::render('Ejercicios/EntrenosSocorrista', ['entrenamientos' => $this->workoutsForAthlete($user)]);
    }
}
