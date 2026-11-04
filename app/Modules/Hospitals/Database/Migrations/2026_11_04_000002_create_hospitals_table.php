<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hospitals', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 120)->unique();
            $table->foreignId('city_id')->constrained()->restrictOnDelete();
            $table->foreignId('area_id')->constrained()->restrictOnDelete();
            $table->string('name', 150);
            $table->string('name_bn', 150)->nullable();
            $table->string('ownership', 20);
            $table->boolean('featured')->default(false);
            $table->string('address');
            $table->string('phone', 30);
            $table->string('emergency_phone', 30)->nullable();
            $table->string('website')->nullable();
            $table->unsignedSmallInteger('established')->nullable();
            $table->unsignedSmallInteger('beds')->nullable();
            $table->text('about');
            $table->text('about_bn')->nullable();
            $table->json('departments');
            $table->timestamps();

            $table->index(['city_id', 'featured']);
            $table->index('area_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hospitals');
    }
};
