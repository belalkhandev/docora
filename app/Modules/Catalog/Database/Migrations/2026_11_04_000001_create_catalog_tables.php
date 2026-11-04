<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cities', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 80)->unique();
            $table->string('name', 80);
            $table->string('name_bn', 80)->nullable();
            $table->timestamps();
        });

        Schema::create('areas', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('city_id')->constrained()->cascadeOnDelete();
            $table->string('slug', 80);
            $table->string('name', 80);
            $table->string('name_bn', 80)->nullable();
            $table->decimal('latitude', 9, 6)->nullable();
            $table->decimal('longitude', 9, 6)->nullable();
            $table->unsignedInteger('doctors_count')->default(0);
            $table->timestamps();

            $table->unique(['city_id', 'slug']);
            $table->index('doctors_count');
        });

        Schema::create('specialties', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 80)->unique();
            $table->string('name', 80);
            $table->string('name_bn', 80)->nullable();
            $table->unsignedInteger('doctors_count')->default(0);
            $table->timestamps();

            $table->index('doctors_count');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('specialties');
        Schema::dropIfExists('areas');
        Schema::dropIfExists('cities');
    }
};
