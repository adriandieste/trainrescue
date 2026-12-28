<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Support\AttendanceStats;
use App\Support\ClubTimeViewData;
use App\Support\PersonalBestViewData;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): Response
    {
        $user = $request->user()->load('club');
        $canonicalRole = $user->rol === 'atleta' ? 'socorrista' : $user->rol;
        $roleLabel = $canonicalRole === 'entrenador' ? 'Entrenador' : 'Socorrista';
        $attendanceStats = $canonicalRole === 'socorrista'
            ? AttendanceStats::forUser($user)
            : null;

        return Inertia::render('Profile/Edit', [
            'mustVerifyEmail' => $user instanceof MustVerifyEmail,
            'status' => session('status'),
            'userProfile' => [
                'name'   => $user->name,
                'email'  => $user->email,
                'rol'    => $canonicalRole,
                'role_label' => $roleLabel,
                'avatar' => $user->avatar,
                'club'   => $user->club?->name,
                'attendance_rate' => $attendanceStats['attendance_rate'] ?? null,
                'attendance_completed_sessions' => $attendanceStats['completed_sessions'] ?? null,
                'attendance_eligible_sessions' => $attendanceStats['eligible_sessions'] ?? null,
            ],
            'personalBestTests' => $canonicalRole === 'socorrista'
                ? PersonalBestViewData::forUser($user, $user)
                : [],
            'clubTimePanel' => $canonicalRole === 'entrenador' && $user->club
                ? ClubTimeViewData::forClub($user->club)
                : null,
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();

        if ($request->hasFile('avatar')) {
            if ($user->avatar) {
                Storage::disk('public')->delete($user->avatar);
            }

            $path = $request->file('avatar')->store('avatars', 'public');
            $user->avatar = $path;
        }

        $user->fill($request->safe()->only(['name', 'email']));

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        return Redirect::route('profile.edit');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->has_password) {
            $request->validate([
                'password' => ['required', 'current_password'],
            ]);
        } else {
            // Cuenta creada con Google: no conoce su contraseña, así que confirma con su correo.
            $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);
            $request->validate([
                'email' => ['required', Rule::in([Str::lower($user->email)])],
            ], [
                'email.required' => 'Escribe tu correo para confirmar.',
                'email.in' => 'El correo no coincide con el de tu cuenta.',
            ]);
        }

        if ($user->avatar) {
            Storage::disk('public')->delete($user->avatar);
        }

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
