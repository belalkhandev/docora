<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patients', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('doctor_id')->constrained()->cascadeOnDelete();
            $table->string('code', 20);
            $table->string('name', 120);
            $table->string('phone', 20)->nullable();
            $table->string('age', 30)->nullable();
            $table->string('gender', 10);
            $table->string('weight', 10)->nullable();
            $table->string('blood_group', 3)->nullable();
            $table->timestamps();

            $table->unique(['doctor_id', 'code']);
            $table->index(['doctor_id', 'phone']);
            $table->index(['doctor_id', 'name']);
        });

        Schema::create('prescriptions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('doctor_id')->constrained()->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->foreignId('appointment_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('chamber_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedBigInteger('amends_id')->nullable();
            $table->string('number', 30)->nullable();
            $table->string('status', 12)->default('draft');
            $table->unsignedSmallInteger('revision')->default(1);
            $table->unsignedInteger('lock_version')->default(1);
            $table->date('date');
            $table->json('content');
            $table->timestamp('finalized_at')->nullable();
            $table->string('void_reason')->nullable();
            $table->timestamps();

            $table->unique(['doctor_id', 'number']);
            $table->index(['doctor_id', 'status', 'date']);
            $table->index(['doctor_id', 'patient_id']);
            $table->index(['doctor_id', 'appointment_id', 'status']);
            $table->index(['doctor_id', 'finalized_at']);
        });

        Schema::create('rx_templates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('doctor_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->json('content');
            $table->timestamps();

            $table->index('doctor_id');
        });

        Schema::create('rx_settings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('doctor_id')->unique()->constrained()->cascadeOnDelete();
            $table->json('layout');
            $table->json('print');
            $table->json('presets');
            $table->timestamps();
        });

        Schema::create('drugs', function (Blueprint $table): void {
            $table->id();
            $table->string('brand', 100);
            $table->string('generic', 100);
            $table->string('form', 20);
            $table->string('strength', 40);
            $table->json('classes');
            $table->timestamps();

            $table->index('brand');
            $table->index('generic');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('drugs');
        Schema::dropIfExists('rx_settings');
        Schema::dropIfExists('rx_templates');
        Schema::dropIfExists('prescriptions');
        Schema::dropIfExists('patients');
    }
};
