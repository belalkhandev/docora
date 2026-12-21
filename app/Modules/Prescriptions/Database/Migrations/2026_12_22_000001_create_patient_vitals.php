<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patient_vitals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('doctor_id')->constrained()->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->foreignId('recorded_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedSmallInteger('bp_systolic')->nullable();
            $table->unsignedSmallInteger('bp_diastolic')->nullable();
            $table->unsignedSmallInteger('heart_rate')->nullable();
            $table->decimal('temperature', 4, 1)->nullable();
            $table->string('temperature_unit', 1)->default('f');
            $table->unsignedTinyInteger('spo2')->nullable();
            $table->unsignedTinyInteger('respiratory_rate')->nullable();
            $table->decimal('weight', 6, 2)->nullable();
            $table->string('weight_unit', 2)->default('kg');
            $table->decimal('height', 6, 1)->nullable();
            $table->string('height_unit', 2)->default('cm');
            $table->decimal('rbs', 5, 1)->nullable();
            $table->timestamps();

            $table->index(['patient_id', 'doctor_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_vitals');
    }
};
