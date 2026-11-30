<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration ADDITIVE et NON DESTRUCTIVE.
 *
 * Le pointage ne dépend plus du GPS : les colonnes de coordonnées deviennent
 * simplement facultatives. Aucune colonne ni donnée n'est supprimée
 * (l'historique des distances de attendances reste intact).
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('attendance_settings', function (Blueprint $table) {
            $table->decimal('office_latitude', 10, 7)->nullable()->change();
            $table->decimal('office_longitude', 10, 7)->nullable()->change();
        });
    }

    public function down(): void
    {
        // Volontairement vide : on ne rétablit pas NOT NULL pour ne pas échouer sur des lignes à NULL.
    }
};
