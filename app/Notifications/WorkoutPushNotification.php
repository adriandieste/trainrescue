<?php

namespace App\Notifications;

use App\Models\Workout;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Carbon;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

/**
 * El mismo aviso, enviado a los dispositivos donde el socorrista ha activado los avisos.
 */
class WorkoutPushNotification extends Notification
{
    public function __construct(
        private readonly Workout $workout,
        public readonly string $kind,
        private readonly ?Carbon $previousDate = null,
    ) {}

    public function via(object $notifiable): array
    {
        return [WebPushChannel::class];
    }

    public function toWebPush(object $notifiable): WebPushMessage
    {
        $date = $this->longDate($this->workout->workout_date);

        [$title, $body] = match ($this->kind) {
            WorkoutAsignadoNotification::FECHA => [
                'Cambio de fecha: '.$this->workout->title,
                $this->previousDate
                    ? "Pasa del {$this->longDate($this->previousDate)} al {$date}."
                    : "Ahora es el {$date}.",
            ],
            WorkoutAsignadoNotification::RECORDATORIO => [
                'Mañana entrenas: '.$this->workout->title,
                'Abre la app para ver los ejercicios.',
            ],
            default => [
                'Nuevo entreno: '.$this->workout->title,
                "Programado para el {$date}.",
            ],
        };

        return (new WebPushMessage)
            ->title($title)
            ->body($body)
            ->lang('es')
            ->icon('/icons/icon-192.png')
            ->tag('entreno-'.$this->workout->id)
            ->renotify()
            ->data(['url' => route('entrenamientos.index', ['entreno' => $this->workout->id], false)])
            ->options(['TTL' => 86400]);
    }

    private function longDate(?Carbon $date): string
    {
        return $date?->copy()->locale('es')->isoFormat('dddd D [de] MMMM') ?? '';
    }
}
