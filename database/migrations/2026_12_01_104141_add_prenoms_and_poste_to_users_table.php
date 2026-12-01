<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'prenoms')) {
                $table->string('prenoms')->nullable()->after('name');
            }
            if (! Schema::hasColumn('users', 'poste')) {
                $table->string('poste')->nullable()->after('matricule');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(array_values(array_filter([
                Schema::hasColumn('users', 'prenoms') ? 'prenoms' : null,
                Schema::hasColumn('users', 'poste') ? 'poste' : null,
            ])));
        });
    }
};
