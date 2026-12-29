<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Workout;

class WorkoutPolicy
{
    public function duplicate(User $user, Workout $workout): bool
    {
        if ($user->rol !== 'entrenador') {
            return false;
        }

        if ($workout->is_template) {
            return $workout->creator_user_id === $user->id || (bool) ($workout->is_public ?? false);
        }

        return $this->update($user, $workout);
    }

    public function update(User $user, Workout $workout): bool
    {
        if ($user->rol !== 'entrenador') {
            return false;
        }

        if ($workout->is_template) {
            return $workout->creator_user_id === $user->id;
        }

        if ($workout->creator_user_id === $user->id) {
            return true;
        }

        if (! $user->club_id || ! $workout->club_id || $user->club_id !== $workout->club_id) {
            return false;
        }

        return $user->club?->admin_user_id === $user->id;
    }

    /**
     * Las valoraciones de un entreno de club las ven los entrenadores de ese club.
     */
    public function viewFeedback(User $user, Workout $workout): bool
    {
        return $user->rol === 'entrenador'
            && ! $workout->is_template
            && $user->club_id !== null
            && $user->club_id === $workout->club_id;
    }

    public function delete(User $user, Workout $workout): bool
    {
        return $this->update($user, $workout);
    }
}

