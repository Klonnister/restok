<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AuthController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('Auth/Login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $user = Auth::user();

        if ($user->status === 'pending') {
            Auth::logout();
            $request->session()->invalidate();
            throw ValidationException::withMessages([
                'account' => 'Tu cuenta está pendiente de aprobación. Un administrador debe activarla antes de que puedas ingresar.',
            ]);
        }

        if ($user->status === 'blocked') {
            Auth::logout();
            $request->session()->invalidate();
            throw ValidationException::withMessages([
                'account' => 'Tu cuenta ha sido bloqueada. Para más información, consulta con tu administrador.',
            ]);
        }

        if ($user->hasRole('customer')) {
            Auth::logout();
            $request->session()->invalidate();
            throw ValidationException::withMessages([
                'account' => 'No tienes permiso para acceder al panel de administración.',
            ]);
        }

        if ($user->roles->isEmpty()) {
            Auth::logout();
            $request->session()->invalidate();
            throw ValidationException::withMessages([
                'account' => 'Tu cuenta no tiene un rol asignado. Contacta a tu administrador para activar tu acceso.',
            ]);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('products.index'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin');
    }
}
