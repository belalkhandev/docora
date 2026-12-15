<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rx_dosage_defaults', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('doctor_id')->constrained()->cascadeOnDelete();
            $table->string('match_key', 450);
            $table->string('age_band', 5);
            $table->string('medicine_name', 300);
            $table->json('steps');
            $table->timestamps();

            $table->unique(['doctor_id', 'match_key', 'age_band'], 'rx_dosage_defaults_owner_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rx_dosage_defaults');
    }
};
