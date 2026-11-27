<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laragear\WebAuthn\Contracts\WebAuthnAuthenticatable;
use Laragear\WebAuthn\WebAuthnAuthentication;

class User extends Authenticatable implements WebAuthnAuthenticatable
{
    use Notifiable, WebAuthnAuthentication;

    protected $fillable = ['name', 'email', 'password', 'role', 'matricule', 'pin_code'];

    protected $hidden = ['password', 'remember_token', 'pin_code'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'pin_code'          => 'hashed',
        ];
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function homeUrl(): string
    {
        return match ($this->role) {
            'admin' => route('dashboard'),
            'borne' => route('borne.index'),
            default => route('pointage'),
        };
    }
}
