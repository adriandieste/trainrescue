<?php

namespace App\Providers;

use App\Http\Controllers\ClubInviteLinkController;
use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        if (config('app.env') === 'production') {
            URL::forceScheme('https');
        }

        // Quien llega con un enlace de club y entra o se registra lo conserva en su cuenta.
        Event::listen(function (Login $event) {
            $code = request()->hasSession() ? session()->pull(ClubInviteLinkController::SESSION_KEY) : null;

            if ($code && $event->user instanceof User) {
                $event->user->forceFill(['pending_club_code' => $code])->save();
            }
        });

        ResetPassword::toMailUsing(function (object $notifiable, string $token) {
            $resetUrl = route('password.reset', [
                'token' => $token,
                'email' => $notifiable->getEmailForPasswordReset(),
            ]);

            $expireMinutes = config('auth.passwords.'.config('auth.defaults.passwords').'.expire');

            return (new MailMessage)
                ->subject('Restablece tu contraseña - Train & Rescue')
                ->view('emails.reset-password', [
                    'user' => $notifiable,
                    'actionUrl' => $resetUrl,
                    'expireMinutes' => $expireMinutes,
                ]);
        });
    }
}
