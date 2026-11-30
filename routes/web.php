<?php

use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KioskController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
});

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

    // ---------- EMPLOYÉ (smartphone) : auth + rôle employee ou admin ----------
    Route::middleware('role:employee,admin')->group(function () {
        // Le QR code pointe ici : consomme le jeton, enregistre, redirige vers la confirmation
        Route::get('/pointage', [AttendanceController::class, 'scan'])->middleware('throttle:30,1')->name('pointage');
        Route::get('/pointage/confirmation', [AttendanceController::class, 'confirmation'])->name('pointage.confirmation');
    });

    // ---------- DASHBOARD RH : admin ----------
    Route::middleware('role:admin')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::put('/dashboard/settings', [DashboardController::class, 'updateSettings'])->name('dashboard.settings');
    });
});
