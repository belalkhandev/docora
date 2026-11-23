<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prescription_complaints', function (Blueprint $table): void {
            $this->section($table);
            $table->foreignId('complaint_id')->constrained()->restrictOnDelete();
            $this->duration($table);
            $table->string('note', 300)->nullable();
        });

        Schema::create('prescription_diagnoses', function (Blueprint $table): void {
            $this->section($table);
            $table->foreignId('diagnosis_id')->constrained()->restrictOnDelete();
            $table->string('certainty', 12);
        });

        Schema::create('prescription_investigations', function (Blueprint $table): void {
            $this->section($table);
            $table->foreignId('investigation_id')->constrained()->restrictOnDelete();
            $table->string('instruction', 200)->nullable();
        });

        Schema::create('prescription_examinations', function (Blueprint $table): void {
            $this->section($table);
            $table->foreignId('examination_id')->constrained()->restrictOnDelete();
            $table->string('value', 100)->nullable();
        });

        Schema::create('prescription_advices', function (Blueprint $table): void {
            $this->section($table);
            $table->foreignId('advice_id')->constrained('advices')->restrictOnDelete();
        });

        Schema::create('prescription_follow_up_advices', function (Blueprint $table): void {
            $this->section($table);
            $table->foreignId('advice_id')->constrained('advices')->restrictOnDelete();
        });

        Schema::create('prescription_history_items', function (Blueprint $table): void {
            $this->section($table);
            $table->string('kind', 20);
            $table->string('name', 200);
            $table->string('note', 300)->nullable();
        });

        Schema::create('prescription_custom_items', function (Blueprint $table): void {
            $this->section($table);
            $table->string('section', 30);
            $table->text('text');
            $table->string('duration', 60)->nullable();
            $table->string('note', 200)->nullable();
        });

        Schema::create('prescription_vitals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('prescription_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20);
            $table->string('value', 20);

            $table->unique(['prescription_id', 'type']);
        });

        Schema::create('prescription_medicines', function (Blueprint $table): void {
            $this->section($table);
            $table->foreignId('drug_id')->constrained()->restrictOnDelete();
            $table->string('note', 300)->nullable();
        });

        Schema::create('prescription_medicine_dosages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('prescription_medicine_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->foreignId('frequency_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('instruction_id')->nullable()->constrained()->restrictOnDelete();
            $this->duration($table);

            $table->unique(['prescription_medicine_id', 'position'], 'medicine_dosages_order');
        });
    }

    public function down(): void
    {
        foreach (['prescription_medicine_dosages', 'prescription_medicines', 'prescription_vitals', 'prescription_custom_items', 'prescription_history_items', 'prescription_follow_up_advices', 'prescription_advices', 'prescription_examinations', 'prescription_investigations', 'prescription_diagnoses', 'prescription_complaints'] as $name) {
            Schema::dropIfExists($name);
        }
    }

    private function section(Blueprint $table): void
    {
        $table->id();
        $table->foreignId('prescription_id')->constrained()->cascadeOnDelete();
        $table->unsignedSmallInteger('position');

        $table->unique(['prescription_id', 'position']);
    }

    private function duration(Blueprint $table): void
    {
        $table->unsignedSmallInteger('duration')->nullable();
        $table->string('duration_type', 10)->nullable();
        $table->string('duration_text', 60)->nullable();
    }
};
