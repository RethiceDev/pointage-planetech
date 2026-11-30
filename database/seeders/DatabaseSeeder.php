<?php

namespace Database\Seeders;

use App\Models\AttendanceSetting;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Seeder IDEMPOTENT et sûr en production :
 * - le rôle et le nom sont (re)forcés à chaque exécution (updateOrCreate) ;
 * - mot de passe, matricule et PIN ne sont définis qu'à la CRÉATION du compte,
 *   donc un mot de passe déjà changé n'est jamais écrasé.
 * Ne lance jamais migrate:fresh / migrate:refresh en production.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        AttendanceSetting::current();

        $accounts = [
            ['admin@entreprise.test',  'Administrateur RH', 'admin',    'Admin#2026',   'ADM001', '9999'],
            ['borne@entreprise.test',  'Borne Accueil',     'borne',    'Borne#2026',   null,     null],
            ['jean@entreprise.test',   'Jean Dupont',       'employee', 'Employe#2026', 'EMP001', '1234'],
            ['marie@entreprise.test',  'Marie Koffi',       'employee', 'Employe#2026', 'EMP002', '5678'],
            ['stecie@entreprise.test', 'Stecie',            'employee', 'Employe#2026', 'EMP003', '2468'],
        ];

        foreach ($accounts as [$email, $name, $role, $password, $matricule, $pin]) {
            $user = User::updateOrCreate(['email' => $email], ['name' => $name, 'role' => $role]);

            if ($user->wasRecentlyCreated) {
                $user->forceFill([
                    'password'  => $password,   // hashé automatiquement (cast "hashed")
                    'matricule' => $matricule,
                    'pin_code'  => $pin,        // hashé automatiquement (cast "hashed")
                ])->save();
            }
        }
    }
}
