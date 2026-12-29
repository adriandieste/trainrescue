<?php

namespace App\Models;

use App\Support\ChronoTime;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkoutCompletion extends Model
{
    protected $fillable = [
        'workout_id',
        'user_id',
        'completed_at',
        'effort',
        'times',
        'comment',
    ];

    protected $casts = [
        'completed_at' => 'datetime',
        'effort' => 'integer',
        'times' => 'array',
    ];

    public function workout(): BelongsTo
    {
        return $this->belongsTo(Workout::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeWithFeedback(Builder $query): void
    {
        $query->where(fn (Builder $q) => $q
            ->whereNotNull('effort')
            ->orWhereNotNull('times')
            ->orWhereNotNull('comment'));
    }

    /**
     * Valoración lista para mostrar, o null si solo se marcó como realizado.
     *
     * @return array{effort: ?int, comment: ?string, times: array<int, array{position: int, name: string, values: array<int, ?string>}>}|null
     */
    public function feedback(): ?array
    {
        if ($this->effort === null && $this->times === null && $this->comment === null) {
            return null;
        }

        return [
            'effort' => $this->effort,
            'comment' => $this->comment,
            'times' => array_map(fn (array $line): array => [
                'position' => $line['position'],
                'name' => $line['name'],
                'values' => array_map(
                    fn (?int $value) => $value === null ? null : ChronoTime::fromCentiseconds($value),
                    $line['values'],
                ),
            ], $this->times ?? []),
        ];
    }
}
