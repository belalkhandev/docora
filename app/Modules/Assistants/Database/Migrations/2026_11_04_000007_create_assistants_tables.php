<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assistants', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('doctor_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->index('doctor_id');
        });

        Schema::create('assistant_chamber', function (Blueprint $table): void {
            $table->foreignId('assistant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('chamber_id')->constrained()->cascadeOnDelete();

            $table->primary(['assistant_id', 'chamber_id']);
            $table->index('chamber_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assistant_chamber');
        Schema::dropIfExists('assistants');
    }
};
