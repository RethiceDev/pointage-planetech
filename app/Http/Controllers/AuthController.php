<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect($this->homeUrlFor(Auth::user()));
        }

        return view('login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $email = strtolower(trim($credentials['email']));

        if (! Auth::attempt(['email' => $email, 'password' => $credentials['password']], remember: true)) {
            return back()
                ->withErrors(['email' => 'Identifiants incorrects.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        // Conserve /pointage?token=... si l'employé a scanné avant de se connecter
        return redirect()->intended($this->homeUrlFor(Auth::user()));
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }

    private function homeUrlFor($user): string
    {
        if (! $user) {
            return '/login';
        }

        if (method_exists($user, 'homeUrl')) {
            return $user->homeUrl();
        }

        return match ($user->role ?? null) {
            'borne' => '/borne',
            default => '/pointage',
        };
    }
}
