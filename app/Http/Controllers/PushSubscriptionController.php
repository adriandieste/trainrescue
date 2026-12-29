<?php

namespace App\Http\Controllers;

use App\Notifications\PushDePruebaNotification;
use App\Support\WorkoutNotifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Throwable;

class PushSubscriptionController extends Controller
{
    /** Clave de sesión con el dispositivo actual, para dejar de avisarle al cerrar sesión. */
    public const SESSION_KEY = 'push_endpoint';

    public function store(Request $request): JsonResponse
    {
        abort_unless($request->user()->isSocorrista(), 403);

        $validated = $request->validate([
            'endpoint' => ['required', 'string', 'max:500', 'url:https', function (string $attribute, mixed $value, \Closure $fail) {
                // El servidor hará peticiones a esta dirección: solo se aceptan servicios de avisos conocidos.
                $host = Str::lower((string) parse_url((string) $value, PHP_URL_HOST));

                if (! Str::is(config('webpush.allowed_hosts'), $host)) {
                    $fail('El servicio de avisos de este navegador no es compatible.');
                }
            }],
            'keys.p256dh' => ['required', 'string', 'max:255'],
            'keys.auth' => ['required', 'string', 'max:255'],
            'content_encoding' => ['nullable', 'in:aes128gcm,aesgcm'],
        ]);

        $request->user()->updatePushSubscription(
            $validated['endpoint'],
            $validated['keys']['p256dh'],
            $validated['keys']['auth'],
            $validated['content_encoding'] ?? 'aes128gcm',
        );

        $request->session()->put(self::SESSION_KEY, $validated['endpoint']);

        return response()->json(['message' => 'Avisos activados en este dispositivo.']);
    }

    public function destroy(Request $request): JsonResponse
    {
        $validated = $request->validate(['endpoint' => ['required', 'string', 'max:500']]);

        $request->user()->deletePushSubscription($validated['endpoint']);
        $request->session()->forget(self::SESSION_KEY);

        return response()->json(['message' => 'Avisos desactivados en este dispositivo.']);
    }

    public function test(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! WorkoutNotifier::pushEnabled() || $user->pushSubscriptions()->doesntExist()) {
            return response()->json(['message' => 'No hay ningún dispositivo con los avisos activados.'], 422);
        }

        try {
            $user->notifyNow(new PushDePruebaNotification);
        } catch (Throwable $exception) {
            report($exception);

            return response()->json(['message' => 'No se pudo enviar el aviso de prueba.'], 502);
        }

        return response()->json(['message' => 'Aviso de prueba enviado.']);
    }
}
