<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            // [email, name, prenoms, poste, role, password, matricule, pin_code]
            ['admin@entreprise.test', 'Administrateur RH', null, 'Administrateur RH', 'admin', '123456789', 'ADM001', '1234'],
            ['borne@entreprise.test', 'Borne Accueil', null, 'Borne de pointage', 'borne', '123456789', null, null],
        ];

        foreach ($users as [$email, $name, $prenoms, $poste, $role, $password, $matricule, $pin]) {
            $user = User::firstOrNew(['email' => $email]);
            $user->name = $name;
            $user->prenoms = $prenoms;
            $user->poste = $poste;
            $user->role = $role;
            $user->matricule = $matricule;

            if (! $user->exists) {
                $user->password = Hash::make($password);
            }
            if ($pin && ! $user->pin_code) {
                $user->pin_code = Hash::make($pin);
            }

            $user->save();
        }
    }
}
