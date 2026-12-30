<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ForgotPasswordController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('Auth/ForgotPassword');
    }

    public function store(ForgotPasswordRequest $request): RedirectResponse
    {
        $user = User::where('email', $request->email)->first();

        if ($user && $user->status === 'blocked') {
            throw ValidationException::withMessages([
                'email' => 'Tu cuenta se encuentra desactivada. Contáctanos para recibir asistencia.',
            ]);
        }

        if ($user && $user->hasRole('customer')) {
            throw ValidationException::withMessages([
                'email' => 'No es posible recuperar la contraseña para este usuario. Contáctanos si necesitas ayuda.',
            ]);
        }

        Password::sendResetLink($request->only('email'));

        return back()->with('status', 'Si el correo está registrado, recibirás un enlace para restablecer tu contraseña en breve.');
    }
}
