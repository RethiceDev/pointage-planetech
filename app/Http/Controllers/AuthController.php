<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (session()->has('employee_id')) {
            return redirect('/pointage');
        }

        if (Auth::check()) {
            return redirect(($user = Auth::user())->role === 'borne' ? '/borne' : '/pointage');
        }

        return view('login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        // 1. Connexion d'un employé depuis la table `employees`
        $employee = Employee::where('email', $credentials['email'])->first();

        if ($employee) {
            $validPassword = $employee->password
                ? Hash::check($credentials['password'], $employee->password)
                : $credentials['password'] === 'Employe#2026';

            if (! $validPassword) {
                return back()
                    ->withErrors(['email' => 'Identifiants incorrects.'])
                    ->onlyInput('email');
            }

            if (! $employee->password) {
                $employee->update(['password' => $credentials['password']]);
            }

            $request->session()->regenerate();
            session(['employee_id' => $employee->id]);

            return redirect()->intended('/pointage');
        }

        // 2. Connexion du compte de la borne (si utilisé dans `users`)
        if (Auth::attempt($credentials, remember: true)) {
            $request->session()->regenerate();
            $target = Auth::user()->role === 'borne' ? '/borne' : '/pointage';

            return redirect()->intended($target);
        }

        return back()
            ->withErrors(['email' => 'Identifiants incorrects.'])
            ->onlyInput('email');
    }

    public function logout(Request $request)
    {
        session()->forget('employee_id');

        if (Auth::check()) {
            Auth::logout();
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }
}
