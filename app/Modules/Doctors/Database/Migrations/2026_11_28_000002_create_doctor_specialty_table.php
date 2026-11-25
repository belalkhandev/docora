<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doctor_specialty', function (Blueprint $table): void {
            $table->foreignId('doctor_id')->constrained()->cascadeOnDelete();
            $table->foreignId('specialty_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_primary')->default(false);
            $table->unsignedSmallInteger('position')->default(0);

            $table->primary(['doctor_id', 'specialty_id']);
            $table->index('specialty_id');
        });

        DB::statement('INSERT INTO doctor_specialty (doctor_id, specialty_id, is_primary, position) SELECT id, specialty_id, 1, 0 FROM doctors WHERE specialty_id IS NOT NULL');
    }

    public function down(): void
    {
        Schema::dropIfExists('doctor_specialty');
    }
};
