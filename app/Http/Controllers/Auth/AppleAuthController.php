<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirectResponse;
use Throwable;

class AppleAuthController extends Controller
{
    /**
     * Apple devuelve al usuario con un POST entre sitios (form_post), asi que la
     * cookie de sesion (SameSite=lax) no llega. Usamos el modo sin sesion con el
     * nonce guardado en una cookie cifrada que pone el propio proveedor.
     */
    public function redirectToApple(): SymfonyRedirectResponse
    {
        return Socialite::driver('apple')
            ->stateless()
            ->cookieNonce()
            ->redirect();
    }

    public function handleAppleCallback(): RedirectResponse
    {
        try {
            $appleUser = Socialite::driver('apple')
                ->stateless()
                ->cookieNonce()
                ->user();
        } catch (Throwable) {
            return redirect()
                ->route('login')
                ->with('error', 'No se pudo completar el acceso con Apple. Intentalo de nuevo.');
        }

        $email = $appleUser->getEmail();

        if (! $email) {
            return redirect()
                ->route('login')
                ->with('error', 'Tu cuenta de Apple no tiene un correo valido para iniciar sesion.');
        }

        // Primero por el identificador de Apple (estable aunque cambie el correo),
        // despues por correo para enlazar cuentas que ya existian.
        $user = User::where('apple_id', $appleUser->getId())->first()
            ?? User::where('email', $email)->first();

        if ($user) {
            if (! $user->apple_id) {
                $user->apple_id = $appleUser->getId();
            }

            if (! $user->email_verified_at) {
                $user->email_verified_at = now();
            }

            $user->save();
        } else {
            // Apple solo envia el nombre la primera vez que el usuario autoriza la app.
            $user = User::create([
                'name' => $appleUser->getName() ?: Str::before($email, '@') ?: 'Usuario Apple',
                'email' => $email,
                'password' => Str::random(40),
                'apple_id' => $appleUser->getId(),
                'email_verified_at' => now(),
                'rol' => null,
            ]);
        }

        Auth::login($user, true);
        request()->session()->regenerate();

        return redirect()->intended(route('dashboard', absolute: false));
    }
}
