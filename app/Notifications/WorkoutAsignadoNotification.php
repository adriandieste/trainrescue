<?php

namespace App\Notifications;

use App\Models\Workout;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Carbon;

/**
 * Aviso dentro de la app sobre un entreno: nuevo, cambio de fecha, cambios o recordatorio.
 */
class WorkoutAsignadoNotification extends Notification
{
    public const NUEVO = 'nuevo';

    public const FECHA = 'fecha';

    public const ACTUALIZADO = 'actualizado';

    public const RECORDATORIO = 'recordatorio';

    public function __construct(
        private readonly Workout $workout,
        public readonly string $kind = self::NUEVO,
        private readonly ?Carbon $previousDate = null,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'kind'                    => $this->kind,
            'workout_id'              => $this->workout->id,
            'workout_title'           => $this->workout->title,
            'workout_date'            => $this->workout->workout_date?->format('Y-m-d'),
            'workout_date_formatted'  => $this->workout->workout_date?->format('d/m/Y'),
            'previous_date_formatted' => $this->previousDate?->format('d/m/Y'),
            'club_id'                 => $this->workout->club_id,
        ];
    }
}
