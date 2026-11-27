<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('attendance_settings', function (Blueprint $table) {
            $table->id();
            $table->decimal('office_latitude', 10, 7);
            $table->decimal('office_longitude', 10, 7);
            $table->unsignedInteger('radius_m')->default(50);
            $table->unsignedInteger('max_accuracy_m')->default(100);
            $table->time('late_time')->default('08:15:00');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_settings');
    }
};
