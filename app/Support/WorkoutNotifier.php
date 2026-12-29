<?php

namespace App\Support;

use App\Models\User;
use App\Models\Workout;
use App\Notifications\WorkoutAsignadoNotification;
use App\Notifications\WorkoutPushNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;
use Throwable;

class WorkoutNotifier
{
    /**
     * Avisa dentro de la app y, salvo en cambios menores, también en el móvil.
     *
     * @param Collection<int, User> $users
     */
    public static function send(Collection $users, Workout $workout, string $kind, ?Carbon $previousDate = null): void
    {
        if ($users->isEmpty()) {
            return;
        }

        Notification::send($users, new WorkoutAsignadoNotification($workout, $kind, $previousDate));

        if ($kind === WorkoutAsignadoNotification::ACTUALIZADO || ! self::pushEnabled()) {
            return;
        }

        $push = fn () => self::push($users, new WorkoutPushNotification($workout, $kind, $previousDate));

        // En una petición web se envía después de responder, para no hacer esperar al entrenador.
        app()->runningInConsole() && ! app()->runningUnitTests() ? $push() : dispatch($push)->afterResponse();
    }

    public static function pushEnabled(): bool
    {
        return filled(config('webpush.vapid.public_key')) && filled(config('webpush.vapid.private_key'));
    }

    /**
     * @param Collection<int, User> $users
     */
    private static function push(Collection $users, WorkoutPushNotification $notification): void
    {
        $subscribed = User::query()
            ->whereKey($users->modelKeys())
            ->whereHas('pushSubscriptions')
            ->with('pushSubscriptions')
            ->get();

        foreach ($subscribed as $user) {
            try {
                $user->notifyNow($notification);
            } catch (Throwable $exception) {
                // Un dispositivo con problemas no debe impedir avisar al resto.
                report($exception);
            }
        }
    }
}
