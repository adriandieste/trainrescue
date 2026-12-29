<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdatePersonalBestRequest;
use App\Models\PerformanceTest;
use App\Models\PersonalBest;
use App\Models\PersonalBestRecord;
use App\Models\User;
use App\Support\ChronoTime;
use App\Support\PersonalBestViewData;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class PersonalBestController extends Controller
{
    public function index(Request $request, ?User $user = null): JsonResponse
    {
        $target = $user ?? $request->user();

        Gate::authorize('viewForUser', [PersonalBest::class, $target]);

        return response()->json([
            'tests' => PersonalBestViewData::forUser($request->user(), $target),
        ]);
    }

    public function history(User $user, PerformanceTest $performanceTest): JsonResponse
    {
        Gate::authorize('viewForUser', [PersonalBest::class, $user]);

        return response()->json([
            'records' => PersonalBestViewData::history($user, $performanceTest),
        ]);
    }

    /**
     * Añade un tiempo al historial. La mejor marca solo cambia si el nuevo es más rápido.
     */
    public function update(UpdatePersonalBestRequest $request, PerformanceTest $performanceTest): JsonResponse
    {
        $user = $request->user();

        Gate::authorize('createForUser', [PersonalBest::class, $user]);

        $centiseconds = ChronoTime::toCentiseconds($request->validated('time'));
        $recordedAt = $request->validated('recorded_at') ?? now(config('app.local_timezone'))->toDateString();

        [$previous, $best] = DB::transaction(function () use ($user, $performanceTest, $centiseconds, $recordedAt) {
            $previous = PersonalBest::where('user_id', $user->id)
                ->where('performance_test_id', $performanceTest->id)
                ->value('time_centiseconds');

            // Guardar dos veces el mismo tiempo del mismo día no duplica el historial.
            $alreadySaved = $user->personalBestRecords()
                ->where('performance_test_id', $performanceTest->id)
                ->where('time_centiseconds', $centiseconds)
                ->whereDate('recorded_at', $recordedAt)
                ->exists();

            if (! $alreadySaved) {
                $user->personalBestRecords()->create([
                    'performance_test_id' => $performanceTest->id,
                    'time_centiseconds' => $centiseconds,
                    'recorded_at' => $recordedAt,
                ]);
            }

            return [$previous, PersonalBest::syncFromHistory($user->id, $performanceTest->id)];
        });

        $isNewBest = $previous === null || $best->time_centiseconds < $previous;

        return response()->json([
            'message' => $isNewBest
                ? '¡Nueva mejor marca!'
                : "Tiempo guardado. Tu mejor marca sigue siendo {$best->formatted_time}.",
            ...$this->bestPayload($best, $user, $performanceTest),
        ]);
    }

    public function destroyRecord(Request $request, PersonalBestRecord $record): JsonResponse
    {
        Gate::authorize('deleteRecord', [PersonalBest::class, $record]);

        $test = $record->performanceTest;

        $best = DB::transaction(function () use ($record) {
            $record->delete();

            return PersonalBest::syncFromHistory($record->user_id, $record->performance_test_id);
        });

        return response()->json([
            'message' => 'Tiempo eliminado.',
            ...$this->bestPayload($best, $request->user(), $test),
        ]);
    }

    private function bestPayload(?PersonalBest $best, User $user, PerformanceTest $test): array
    {
        return [
            'personal_best' => $best ? [
                'id' => $best->id,
                'time' => $best->formatted_time,
                'time_centiseconds' => $best->time_centiseconds,
                'recorded_at' => $best->recorded_at?->toDateString(),
            ] : null,
            'records_count' => $user->personalBestRecords()->where('performance_test_id', $test->id)->count(),
        ];
    }
}
