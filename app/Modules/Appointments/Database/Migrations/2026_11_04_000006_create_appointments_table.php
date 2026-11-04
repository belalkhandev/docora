<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointments', function (Blueprint $table): void {
            $table->id();
            $table->string('reference', 20)->unique();
            $table->foreignId('doctor_id')->constrained()->cascadeOnDelete();
            $table->foreignId('chamber_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('patient_name', 120);
            $table->string('patient_phone', 20);
            $table->unsignedTinyInteger('patient_age')->default(0);
            $table->unsignedTinyInteger('patient_age_months')->default(0);
            $table->unsignedTinyInteger('patient_age_days')->default(0);
            $table->date('patient_dob')->nullable();
            $table->string('patient_gender', 10);
            $table->decimal('patient_weight', 5, 1)->nullable();
            $table->decimal('patient_height', 5, 1)->nullable();
            $table->string('patient_blood_group', 3)->nullable();
            $table->string('reason', 500)->nullable();
            $table->date('date');
            $table->unsignedSmallInteger('serial')->nullable();
            $table->time('expected_time')->nullable();
            $table->string('status', 12)->default('pending');
            $table->string('source', 10)->default('web');
            $table->timestamps();

            $table->unique(['chamber_id', 'date', 'serial']);
            $table->index(['chamber_id', 'date', 'status']);
            $table->index(['doctor_id', 'date', 'status']);
            $table->index(['doctor_id', 'status', 'date']);
            $table->index('patient_phone');
            $table->index(['user_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointments');
    }
};
