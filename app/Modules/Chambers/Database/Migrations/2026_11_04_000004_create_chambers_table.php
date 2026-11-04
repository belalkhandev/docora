<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chambers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('doctor_id')->constrained()->cascadeOnDelete();
            $table->foreignId('hospital_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('area_id')->constrained()->restrictOnDelete();
            $table->string('name', 150);
            $table->string('address');
            $table->string('phone', 30)->nullable();
            $table->unsignedInteger('fee');
            $table->unsignedTinyInteger('slot_minutes')->default(15);
            $table->unsignedSmallInteger('daily_limit')->default(40);
            $table->unsignedTinyInteger('advance_days')->default(10);
            $table->boolean('auto_confirm')->default(false);
            $table->json('schedule');
            $table->decimal('latitude', 9, 6)->nullable();
            $table->decimal('longitude', 9, 6)->nullable();
            $table->unsignedTinyInteger('position')->default(0);
            $table->timestamps();

            $table->index(['doctor_id', 'position']);
            $table->index(['area_id', 'doctor_id']);
            $table->index('hospital_id');
            $table->index(['latitude', 'longitude']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chambers');
    }
};
