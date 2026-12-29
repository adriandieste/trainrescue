<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PersonalBestRecord extends Model
{
    protected $fillable = [
        'user_id',
        'performance_test_id',
        'time_centiseconds',
        'recorded_at',
    ];

    protected $casts = [
        'recorded_at' => 'date',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function performanceTest(): BelongsTo
    {
        return $this->belongsTo(PerformanceTest::class);
    }
}
