<?php

namespace Database\Seeders;

use App\Models\AttendanceSetting;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Paramètres GPS par défaut (depuis .env / config/attendance.php)
        AttendanceSetting::current();

        User::updateOrCreate(['email' => 'admin@entreprise.test'], [
            'name' => 'Administrateur RH', 'password' => 'Admin#2026',
            'role' => 'admin', 'matricule' => 'ADM001', 'pin_code' => '9999',
        ]);

        User::updateOrCreate(['email' => 'borne@entreprise.test'], [
            'name' => 'Borne Accueil', 'password' => 'Borne#2026',
            'role' => 'borne',
        ]);

        User::updateOrCreate(['email' => 'jean@entreprise.test'], [
            'name' => 'Jean Dupont', 'password' => 'Employe#2026',
            'role' => 'employee', 'matricule' => 'EMP001', 'pin_code' => '1234',
        ]);

        User::updateOrCreate(['email' => 'marie@entreprise.test'], [
            'name' => 'Marie Koffi', 'password' => 'Employe#2026',
            'role' => 'employee', 'matricule' => 'EMP002', 'pin_code' => '5678',
        ]);

        User::updateOrCreate(['email' => 'stecie@entreprise.test'], [
            'name' => 'stecie', 'password' => 'Employe#2026',
            'role' => 'employee', 'matricule' => 'EMP003', 'pin_code' => '1234',
        ]);
    }
}
