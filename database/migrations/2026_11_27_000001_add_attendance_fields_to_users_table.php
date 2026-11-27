<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('employee')->after('password'); // employee | admin | borne
            $table->string('matricule', 30)->nullable()->unique()->after('role');
            $table->string('pin_code')->nullable()->after('matricule');          // hashé
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'matricule', 'pin_code']);
        });
    }
};
