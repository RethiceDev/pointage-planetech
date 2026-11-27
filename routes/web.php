<?php

use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KioskController;
use App\Http\Controllers\WebAuthnController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
});

Route::post('/pointage/confirm-pin', [AttendanceController::class, 'confirmPin'])->name('pointage.confirm-pin');

Route::post('/mon-empreinte/pin', [WebAuthnController::class, 'updatePin'])->name('biometric.pin.update');

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/', fn () => redirect(auth()->user()->homeUrl()));

    // ---------- BORNE (PC de l'accueil) : auth + rôle borne ou admin ----------
    Route::middleware('role:borne,admin')->prefix('borne')->name('borne.')->group(function () {
        Route::get('/', [KioskController::class, 'index'])->name('index');
        Route::get('/token', [KioskController::class, 'token'])->middleware('throttle:60,1')->name('token');
        Route::get('/status', [KioskController::class, 'status'])->middleware('throttle:120,1')->name('status');
        Route::post('/secours', [KioskController::class, 'secours'])->name('secours');
    });

    // ---------- EMPLOYÉ (smartphone) : auth ----------
    Route::middleware('role:employee,admin')->group(function () {
        Route::get('/pointage', [AttendanceController::class, 'show'])->name('pointage');

        Route::middleware('throttle:30,1')->group(function () {
            Route::post('/pointage/token', [AttendanceController::class, 'verifyToken'])->name('pointage.token');
            Route::post('/pointage/gps', [AttendanceController::class, 'verifyGps'])->name('pointage.gps');
            Route::post('/pointage/webauthn/options', [WebAuthnController::class, 'assertionOptions'])->name('pointage.webauthn.options');
            Route::post('/pointage/confirm', [AttendanceController::class, 'confirm'])->name('pointage.confirm');
        });

        // Enrôlement de l'empreinte
        Route::get('/profil/biometrie', [WebAuthnController::class, 'profile'])->name('biometric.profile');
        Route::post('/profil/biometrie/options', [WebAuthnController::class, 'registerOptions'])->name('biometric.options');
        Route::post('/profil/biometrie', [WebAuthnController::class, 'register'])->name('biometric.register');
        Route::delete('/profil/biometrie/{id}', [WebAuthnController::class, 'destroy'])->name('biometric.destroy');
    });

    // ---------- DASHBOARD RH : admin ----------
    Route::middleware('role:admin')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::put('/dashboard/settings', [DashboardController::class, 'updateSettings'])->name('dashboard.settings');
    });
});
