<?php

namespace App\Http\Controllers;

use App\Models\Club;
use App\Models\ClubInvitation;
use App\Models\ClubJoinRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class ClubInviteLinkController extends Controller
{
    /** Clave de sesión con el código del enlace mientras el visitante entra o se registra. */
    public const SESSION_KEY = 'club_invite_code';

    public function show(Request $request, string $code): Response|RedirectResponse
    {
        $club = Club::where('invitation_code', $code)->first();
        $user = $request->user();

        if (! $club) {
            $user?->forceFill(['pending_club_code' => null])->save();

            return $this->page($request, null, 'invalido', $code)->setStatusCode(404);
        }

        if (! $user) {
            $request->session()->put(self::SESSION_KEY, $code);

            return $this->page($request, $club, 'invitado', $code);
        }

        // Aún le falta verificar el correo o elegir rol: al terminar volverá a esta página.
        if (! $user->hasVerifiedEmail() || $user->rol === null) {
            $user->forceFill(['pending_club_code' => $code])->save();

            return redirect()->route($user->hasVerifiedEmail() ? 'dashboard' : 'verification.notice');
        }

        $user->forceFill(['pending_club_code' => null])->save();

        return $this->page($request, $club, $this->statusFor($user, $club), $code);
    }

    public function join(Request $request, string $code): RedirectResponse
    {
        $club = Club::where('invitation_code', $code)->first();
        $user = $request->user();

        // La propia página explica por qué no se puede entrar.
        if (! $club || $this->statusFor($user, $club) !== 'listo') {
            return redirect()->route('clubs.join.show', ['code' => $code]);
        }

        DB::transaction(function () use ($club, $user) {
            $user->update(['club_id' => $club->id]);
            ClubInvitation::where('invited_user_id', $user->id)->delete();
            ClubJoinRequest::where('user_id', $user->id)->delete();
        });

        return redirect()->route('dashboard')->with('success', "Ya formas parte de {$club->name}.");
    }

    public function regenerate(Club $club): RedirectResponse
    {
        Gate::authorize('manageInviteLink', $club);

        $club->regenerateInvitationCode();

        return back()->with('success', 'Enlace nuevo creado. El anterior y su QR ya no funcionan.');
    }

    private function statusFor(User $user, Club $club): string
    {
        return match (true) {
            $user->club_id === $club->id => 'miembro',
            $user->club_id !== null => 'otro_club',
            ! $user->isSocorrista() => 'entrenador',
            default => 'listo',
        };
    }

    private function page(Request $request, ?Club $club, string $status, string $code): Response
    {
        return Inertia::render('Clubes/Unirse', [
            'estado' => $status,
            'code' => $code,
            'club' => $club ? [
                'name' => $club->name,
                'description' => $club->description,
                'logo_url' => $club->logo_path ? asset('storage/'.$club->logo_path) : null,
            ] : null,
        ])->toResponse($request);
    }
}
