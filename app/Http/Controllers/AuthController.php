<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin()
    {
        if ($this->isAdminGuardAuthenticated()) {
            return redirect('/presence');
        }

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

        if (! Auth::attempt($credentials, remember: true)) {
            return back()
                ->withErrors(['email' => 'Identifiants incorrects.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        // Conserve /pointage?token=... si l'employé a scanné avant connexion
        return redirect()->intended($this->homeUrlFor(Auth::user()));
    }

    public function logout(Request $request)
    {
        if ($this->isAdminGuardAuthenticated()) {
            Auth::guard('admin')->logout();
        }

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }

    private function isAdminGuardAuthenticated(): bool
    {
        $guards = config('auth.guards', []);

        if (! array_key_exists('admin', $guards)) {
            return false;
        }

        return Auth::guard('admin')->check();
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
            'admin' => '/presence',
            'borne' => '/borne',
            default => '/pointage',
        };
    }
}
