<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
class Workout extends Model
{
    use HasFactory;
    protected $fillable = [
        'creator_user_id',
        'club_id',
        'title',
        'workout_date',
        'reminder_sent_for',
        'target_scope',
        'is_template',
        'is_public',
    ];
    protected $casts = [
        'workout_date' => 'date',
        'reminder_sent_for' => 'date',
        'is_template' => 'boolean',
        'is_public' => 'boolean',
    ];

    /**
     * Entrenos que ve un socorrista: los de todo su club y los de grupo que tiene asignados.
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        $query
            ->where('is_template', false)
            ->where(fn (Builder $q) => $q
                ->where(fn (Builder $club) => $club
                    ->where('club_id', $user->club_id)
                    ->where('target_scope', 'club'))
                ->orWhere(fn (Builder $group) => $group
                    ->where('target_scope', 'grupo')
                    ->whereHas('assignedUsers', fn (Builder $rel) => $rel->where('users.id', $user->id))));
    }

    public function completions(): HasMany
    {
        return $this->hasMany(WorkoutCompletion::class);
    }

    /**
     * Socorristas a los que va dirigido el entreno.
     */
    public function recipients(): Builder
    {
        return User::query()
            ->whereIn('rol', ['socorrista', 'atleta'])
            ->where('club_id', $this->club_id)
            ->whereNotNull('club_id')
            ->when($this->target_scope === 'grupo', fn (Builder $q) => $q
                ->whereIn('id', $this->assignedUsers()->select('users.id')))
            ->when(! in_array($this->target_scope, ['club', 'grupo'], true), fn (Builder $q) => $q->whereRaw('1 = 0'));
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_user_id');
    }
    public function club(): BelongsTo
    {
        return $this->belongsTo(Club::class);
    }
    public function exercises(): HasMany
    {
        return $this->hasMany(WorkoutExercise::class)->orderBy('sort_order');
    }
    public function assignedUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'workout_assignments');
    }
}
