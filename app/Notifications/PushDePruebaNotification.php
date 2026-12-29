<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

class PushDePruebaNotification extends Notification
{
    public function via(object $notifiable): array
    {
        return [WebPushChannel::class];
    }

    public function toWebPush(object $notifiable): WebPushMessage
    {
        return (new WebPushMessage)
            ->title('Avisos activados')
            ->body('Así te llegarán los entrenos nuevos, los cambios de fecha y los recordatorios.')
            ->lang('es')
            ->icon('/icons/icon-192.png')
            ->tag('prueba')
            ->renotify()
            ->data(['url' => route('profile.edit', [], false)]);
    }
}
