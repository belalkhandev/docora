<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const array TABLES = ['complaints', 'diagnoses', 'investigations', 'advices', 'examinations', 'frequencies', 'instructions', 'allergies', 'surgeries', 'lifestyles', 'units', 'observations'];

    public function up(): void
    {
        foreach (self::TABLES as $name) {
            Schema::create($name, function (Blueprint $table): void {
                $table->id();
                $table->string('en', 300)->nullable();
                $table->string('bn', 300)->nullable();
                $table->foreignId('doctor_id')->nullable()->constrained()->cascadeOnDelete();
                $table->boolean('is_sanitized')->default(false);
                $table->timestamps();

                $table->unique(['en', 'doctor_id']);
                $table->unique(['bn', 'doctor_id']);
                $table->index(['doctor_id', 'is_sanitized']);
            });
        }

        Schema::create('exam_findings', function (Blueprint $table): void {
            $table->id();
            $table->string('kind', 30);
            $table->string('en', 300)->nullable();
            $table->string('bn', 300)->nullable();
            $table->foreignId('doctor_id')->nullable()->constrained()->cascadeOnDelete();
            $table->boolean('is_sanitized')->default(false);
            $table->timestamps();

            $table->unique(['kind', 'en', 'doctor_id']);
            $table->unique(['kind', 'bn', 'doctor_id']);
            $table->index(['doctor_id', 'is_sanitized']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_findings');

        foreach (array_reverse(self::TABLES) as $name) {
            Schema::dropIfExists($name);
        }
    }
};
