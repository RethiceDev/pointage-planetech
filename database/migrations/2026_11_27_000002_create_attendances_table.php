<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->timestamp('check_in_at')->nullable();
            $table->timestamp('check_out_at')->nullable();
            $table->string('status', 20)->default('on_time');      // on_time | late
            $table->string('check_in_method', 20)->nullable();     // qr_biometrie | pin_borne
            $table->string('check_out_method', 20)->nullable();
            $table->decimal('check_in_distance', 8, 2)->nullable(); // mètres
            $table->decimal('check_out_distance', 8, 2)->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'date']); // une ligne par employé et par jour
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendances');
    }
};
