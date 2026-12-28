<?php

namespace App\Models;

use App\Models\ClubInvitation;
use App\Support\AttendanceStats;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use App\Notifications\VerifyEmailNotification;

#[Fillable(['name', 'email', 'password', 'has_password', 'rol', 'age_category', 'club_id', 'club_joined_at', 'avatar', 'google_id', 'google_avatar', 'email_verified_at'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $attributes = [
        'has_password' => true,
    ];

    protected static function booted(): void
    {
        // La fecha de entrada acompaña siempre al club actual.
        static::saving(function (User $user): void {
            if ($user->isDirty('club_id') && ! $user->isDirty('club_joined_at')) {
                $user->club_joined_at = $user->club_id ? now() : null;
            }
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'has_password' => 'boolean',
            'club_joined_at' => 'datetime',
        ];
    }

    /**
     * Enviar notificación de verificación de email.
     */
    public function sendEmailVerificationNotification()
    {
        $this->notify(new VerifyEmailNotification());
    }

    public function club(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Club::class);
    }

    public function ownedClubs(): HasMany
    {
        return $this->hasMany(\App\Models\Club::class, 'admin_user_id');
    }

    public function sentClubInvitations(): HasMany
    {
        return $this->hasMany(ClubInvitation::class, 'inviter_user_id');
    }

    public function receivedClubInvitations(): HasMany
    {
        return $this->hasMany(ClubInvitation::class, 'invited_user_id');
    }

    public function customExercises(): HasMany
    {
        return $this->hasMany(CustomExercise::class);
    }

    public function groups(): BelongsToMany
    {
        return $this->belongsToMany(Group::class, 'group_user');
    }

    public function personalBests(): HasMany
    {
        return $this->hasMany(PersonalBest::class);
    }

    protected function attendanceEligibleSessions(): Attribute
    {
        return Attribute::get(function (mixed $value): int {
            if ($value !== null) {
                return (int) $value;
            }

            return AttendanceStats::forUser($this)['eligible_sessions'];
        });
    }

    protected function attendanceCompletedSessions(): Attribute
    {
        return Attribute::get(function (mixed $value): int {
            if ($value !== null) {
                return (int) $value;
            }

            return AttendanceStats::forUser($this)['completed_sessions'];
        });
    }

    protected function attendanceRate(): Attribute
    {
        return Attribute::get(function (): int {
            return AttendanceStats::calculateRate(
                $this->attendance_completed_sessions,
                $this->attendance_eligible_sessions,
            );
        });
    }
}
