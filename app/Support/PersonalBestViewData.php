<?php

namespace App\Support;

use App\Models\PerformanceTest;
use App\Models\PersonalBestRecord;
use App\Models\User;

class PersonalBestViewData
{
    public static function forUser(User $viewer, User $target): array
    {
        $bestsByTest = $target->personalBests()
            ->get(['id', 'performance_test_id', 'time_centiseconds', 'recorded_at'])
            ->keyBy('performance_test_id');

        $recordCounts = $target->personalBestRecords()
            ->selectRaw('performance_test_id, COUNT(*) as total')
            ->groupBy('performance_test_id')
            ->pluck('total', 'performance_test_id');

        return PerformanceTest::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name', 'structure'])
            ->map(function (PerformanceTest $test) use ($bestsByTest, $recordCounts, $viewer, $target) {
                $best = $bestsByTest->get($test->id);

                return [
                    'id' => $test->id,
                    'name' => $test->name,
                    'structure' => $test->structure,
                    'records_count' => (int) ($recordCounts[$test->id] ?? 0),
                    'can_edit' => $viewer->is($target),
                    'personal_best' => $best ? [
                        'id' => $best->id,
                        'time' => ChronoTime::fromCentiseconds((int) $best->time_centiseconds),
                        'time_centiseconds' => (int) $best->time_centiseconds,
                        'recorded_at' => $best->recorded_at?->toDateString(),
                    ] : null,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * Todos los tiempos de una prueba, del más antiguo al más reciente.
     *
     * @return array<int, array{id: int, time: string, time_centiseconds: int, recorded_at: string}>
     */
    public static function history(User $target, PerformanceTest $test): array
    {
        return $target->personalBestRecords()
            ->where('performance_test_id', $test->id)
            ->orderBy('recorded_at')
            ->orderBy('id')
            ->get()
            ->map(fn (PersonalBestRecord $record): array => [
                'id' => $record->id,
                'time' => ChronoTime::fromCentiseconds($record->time_centiseconds),
                'time_centiseconds' => $record->time_centiseconds,
                'recorded_at' => $record->recorded_at->toDateString(),
            ])
            ->all();
    }
}

