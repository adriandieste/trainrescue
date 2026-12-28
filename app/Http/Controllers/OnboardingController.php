<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class OnboardingController extends Controller
{
    /**
     * Persiste el rol elegido por el usuario tras el primer inicio de sesión
     * y redirige a su Dashboard correspondiente.
     */
    public function updateRole(Request $request): RedirectResponse
    {
        // El rol solo se elige una vez. Después, lo cambia el administrador del club.
        abort_if($request->user()->rol !== null, 403, 'Ya has elegido un rol.');

        $request->validate([
            'rol' => ['required', 'string', 'in:socorrista,entrenador'],
        ], [
            'rol.required' => 'Debes seleccionar un rol.',
            'rol.in'       => 'El rol seleccionado no es válido.',
        ]);

        $request->user()->update(['rol' => $request->rol]);

        return redirect()->route('dashboard');
    }
}

