<?php

namespace App\Models;

use App\Support\ChronoTime;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PersonalBest extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'performance_test_id',
        'time_centiseconds',
        'recorded_at',
    ];

    protected $casts = [
        'recorded_at' => 'date',
    ];

    protected $appends = [
        'formatted_time',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function performanceTest(): BelongsTo
    {
        return $this->belongsTo(PerformanceTest::class);
    }

    /**
     * Deja como mejor marca el tiempo más bajo del historial, o ninguna si está vacío.
     */
    public static function syncFromHistory(int $userId, int $performanceTestId): ?self
    {
        $key = ['user_id' => $userId, 'performance_test_id' => $performanceTestId];

        $best = PersonalBestRecord::where($key)
            ->orderBy('time_centiseconds')
            ->orderBy('recorded_at')
            ->first();

        if (! $best) {
            self::where($key)->delete();

            return null;
        }

        return self::updateOrCreate($key, [
            'time_centiseconds' => $best->time_centiseconds,
            'recorded_at' => $best->recorded_at->toDateString(),
        ]);
    }

    public function getFormattedTimeAttribute(): string
    {
        return ChronoTime::fromCentiseconds((int) $this->time_centiseconds);
    }
}

