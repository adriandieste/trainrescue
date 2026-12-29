<?php

namespace App\Policies;

use App\Models\PersonalBest;
use App\Models\PersonalBestRecord;
use App\Models\User;

class PersonalBestPolicy
{
    public function viewForUser(User $user, User $target): bool
    {
        if ($user->is($target)) {
            return true;
        }

        return $user->rol === 'entrenador'
            && $user->club_id !== null
            && $user->club_id === $target->club_id;
    }

    public function createForUser(User $user, User $target): bool
    {
        return $user->is($target);
    }

    public function deleteRecord(User $user, PersonalBestRecord $record): bool
    {
        return $user->id === $record->user_id;
    }

    public function update(User $user, PersonalBest $personalBest): bool
    {
        return $user->id === $personalBest->user_id;
    }
}

