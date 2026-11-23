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

        Schema::create('rx_history_conditions', function (Blueprint $table): void {
            $this->section($table);
            $table->foreignId('diagnosis_id')->constrained('diagnoses')->restrictOnDelete();
            $table->string('kind', 12)->default('past');
            $this->duration($table);
            $table->string('note', 300)->nullable();
        });

        Schema::create('rx_history_medications', function (Blueprint $table): void {
            $this->section($table);
            $table->foreignId('drug_id')->constrained()->restrictOnDelete();
            $table->foreignId('frequency_id')->nullable()->constrained('frequencies')->restrictOnDelete();
            $table->foreignId('instruction_id')->nullable()->constrained('instructions')->restrictOnDelete();
            $this->duration($table);
            $table->string('status', 8)->default('current');
            $table->string('note', 300)->nullable();
        });

        Schema::create('rx_history_investigations', function (Blueprint $table): void {
            $this->section($table);
            $table->foreignId('investigation_id')->constrained()->restrictOnDelete();
            $table->date('performed_on')->nullable();
            $table->string('result_value', 60)->nullable();
            $table->decimal('result_number', 14, 4)->nullable();
            $table->foreignId('unit_id')->nullable()->constrained('units')->restrictOnDelete();
            $table->string('note', 300)->nullable();

            $table->index(['investigation_id', 'performed_on']);
        });

        Schema::create('rx_history_family', function (Blueprint $table): void {
            $this->section($table);
            $table->foreignId('diagnosis_id')->constrained('diagnoses')->restrictOnDelete();
            $table->string('relation', 20)->nullable();
            $table->string('note', 300)->nullable();
        });

        Schema::create('rx_history_lifestyles', function (Blueprint $table): void {
            $this->section($table);
            $table->foreignId('lifestyle_id')->constrained('lifestyles')->restrictOnDelete();
            $this->duration($table);
            $table->string('note', 300)->nullable();
        });

        Schema::create('rx_history_surgeries', function (Blueprint $table): void {
            $this->section($table);
            $table->foreignId('surgery_id')->constrained('surgeries')->restrictOnDelete();
            $table->date('performed_on')->nullable();
            $table->string('note', 300)->nullable();
        });

        Schema::create('rx_history_allergies', function (Blueprint $table): void {
            $this->section($table);
            $table->foreignId('allergy_id')->constrained('allergies')->restrictOnDelete();
            $table->string('severity', 10)->nullable();
            $table->string('note', 300)->nullable();
        });

        Schema::create('prescription_custom_items', function (Blueprint $table): void {
            $this->section($table);
            $table->string('section', 30);
            $table->text('text');
            $table->string('duration', 60)->nullable();
            $table->string('note', 200)->nullable();
        });

        Schema::create('prescription_observations', function (Blueprint $table): void {
            $this->section($table);
            $table->foreignId('observation_id')->constrained('observations')->restrictOnDelete();
            $table->string('note', 300)->nullable();
        });

        Schema::create('rx_history_gynecology', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('prescription_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('cycle_type', 12)->nullable();
            $table->string('cycle_note', 255)->nullable();
            $table->unsignedTinyInteger('menstrual_days')->nullable();
            $table->unsignedTinyInteger('cycle_days')->nullable();
            $table->unsignedTinyInteger('menarche_age')->nullable();
            $table->unsignedTinyInteger('menopause_age')->nullable();
            $table->date('lmp')->nullable();
            $table->string('lmp_note', 255)->nullable();
            $table->date('edd')->nullable();
            $table->string('edd_note', 255)->nullable();
            $table->string('marital_status', 12)->nullable();
            $table->unsignedTinyInteger('married_years')->nullable();
            $table->unsignedTinyInteger('married_months')->nullable();
            $table->unsignedTinyInteger('gravida')->nullable();
            $table->unsignedTinyInteger('para_term')->nullable();
            $table->unsignedTinyInteger('para_preterm')->nullable();
            $table->unsignedTinyInteger('abortions')->nullable();
            $table->unsignedTinyInteger('living_children')->nullable();
            $table->unsignedSmallInteger('last_child_age')->nullable();
            $table->string('last_child_age_type', 10)->nullable();
            $table->string('last_child_age_text', 60)->nullable();
            $table->string('obstetric_note', 255)->nullable();
            $table->string('contraception_method', 20)->nullable();
            $table->string('contraception_note', 255)->nullable();
        });

        Schema::create('rx_exam_gynae', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('prescription_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('sfh')->nullable();
            $table->string('fetal_movement', 8)->nullable();
            $table->string('fhs_status', 8)->nullable();
            $table->unsignedSmallInteger('fhs_rate')->nullable();
            $table->foreignId('presentation_id')->nullable()->constrained('exam_findings')->restrictOnDelete();
            $table->string('os', 255)->nullable();
            $table->foreignId('cervix_id')->nullable()->constrained('exam_findings')->restrictOnDelete();
            $table->string('effacement', 255)->nullable();
            $table->string('station', 255)->nullable();
            $table->foreignId('membrane_id')->nullable()->constrained('exam_findings')->restrictOnDelete();
            $table->string('abdomen_status', 10)->nullable();
            $table->unsignedSmallInteger('abdomen_uterus_size')->nullable();
            $table->string('abdomen_uterus_unit', 4)->nullable();
            $table->string('abdomen_uterus_note', 255)->nullable();
            $table->string('abdomen_lump', 255)->nullable();
            $table->string('pv_inspection', 10)->nullable();
            $table->foreignId('speculum_cervix_id')->nullable()->constrained('exam_findings')->restrictOnDelete();
            $table->unsignedSmallInteger('bimanual_uterus_size')->nullable();
            $table->string('bimanual_uterus_unit', 4)->nullable();
            $table->string('bimanual_uterus_note', 255)->nullable();
            $table->foreignId('fornices_id')->nullable()->constrained('exam_findings')->restrictOnDelete();
            $table->string('cmt', 10)->nullable();
            $table->string('bleeding', 8)->nullable();
            $table->string('wound_status', 10)->nullable();
            $table->string('wound_note', 255)->nullable();
            $table->string('other_findings', 500)->nullable();
        });

        Schema::create('rx_exam_breast', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('prescription_id')->constrained()->cascadeOnDelete();
            $table->string('side', 5);
            $table->boolean('lump')->default(false);
            $table->boolean('lump_uoq')->default(false);
            $table->boolean('lump_loq')->default(false);
            $table->boolean('lump_uiq')->default(false);
            $table->boolean('lump_liq')->default(false);
            $table->decimal('lump_size', 5, 1)->nullable();
            $table->string('lump_size_unit', 2)->nullable();
            $table->foreignId('margin_id')->nullable()->constrained('exam_findings')->restrictOnDelete();
            $table->foreignId('temperature_id')->nullable()->constrained('exam_findings')->restrictOnDelete();
            $table->foreignId('skin_id')->nullable()->constrained('exam_findings')->restrictOnDelete();
            $table->foreignId('consistency_id')->nullable()->constrained('exam_findings')->restrictOnDelete();
            $table->foreignId('mobility_id')->nullable()->constrained('exam_findings')->restrictOnDelete();
            $table->boolean('nipple_retraction')->default(false);
            $table->boolean('nipple_erosion')->default(false);
            $table->boolean('nipple_crack')->default(false);
            $table->boolean('nipple_discoloration')->default(false);
            $table->foreignId('nipple_other_id')->nullable()->constrained('exam_findings')->restrictOnDelete();
            $table->boolean('node_pectoral')->default(false);
            $table->boolean('node_medial')->default(false);
            $table->boolean('node_lateral')->default(false);
            $table->boolean('node_apical')->default(false);
            $table->unsignedSmallInteger('node_count')->nullable();
            $table->decimal('node_size', 5, 1)->nullable();
            $table->string('node_size_unit', 2)->nullable();
            $table->foreignId('lymph_other_id')->nullable()->constrained('exam_findings')->restrictOnDelete();
            $table->string('note', 255)->nullable();

            $table->unique(['prescription_id', 'side']);
        });

        Schema::create('prescription_referrals', function (Blueprint $table): void {
            $this->section($table);
            $table->string('name', 150)->nullable();
            $table->string('note', 300)->nullable();
        });

        Schema::create('prescription_special_notes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('prescription_id')->unique()->constrained()->cascadeOnDelete();
            $table->text('note');
        });

        Schema::create('prescription_vitals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('prescription_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('bp_systolic')->nullable();
            $table->unsignedSmallInteger('bp_diastolic')->nullable();
            $table->unsignedSmallInteger('heart_rate')->nullable();
            $table->decimal('temperature', 4, 1)->nullable();
            $table->string('temperature_unit', 1)->default('f');
            $table->unsignedTinyInteger('spo2')->nullable();
            $table->unsignedTinyInteger('respiratory_rate')->nullable();
            $table->decimal('weight', 6, 2)->nullable();
            $table->string('weight_unit', 2)->default('kg');
            $table->decimal('height', 6, 1)->nullable();
            $table->string('height_unit', 2)->default('cm');
            $table->decimal('rbs', 5, 1)->nullable();
        });

        Schema::create('prescription_body_metrics', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('prescription_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('activity_level', 12)->nullable();
            $table->smallInteger('extra_calories')->nullable();
            $table->decimal('bmi', 4, 1)->nullable();
            $table->string('bmi_category', 20)->nullable();
            $table->decimal('bsa', 4, 2)->nullable();
            $table->unsignedSmallInteger('bmr')->nullable();
            $table->unsignedSmallInteger('tdee')->nullable();
            $table->decimal('ideal_weight', 6, 2)->nullable();
            $table->string('ideal_weight_unit', 2)->default('kg');
            $table->decimal('ideal_bmi', 4, 1)->nullable();
            $table->unsignedSmallInteger('target_calories')->nullable();
            $table->string('formula', 30)->nullable();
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
        foreach (['prescription_medicine_dosages', 'prescription_medicines', 'prescription_body_metrics', 'prescription_vitals', 'prescription_special_notes', 'prescription_referrals', 'rx_exam_breast', 'rx_exam_gynae', 'rx_history_gynecology', 'prescription_observations', 'prescription_custom_items', 'rx_history_allergies', 'rx_history_surgeries', 'rx_history_lifestyles', 'rx_history_family', 'rx_history_investigations', 'rx_history_medications', 'rx_history_conditions', 'prescription_follow_up_advices', 'prescription_advices', 'prescription_examinations', 'prescription_investigations', 'prescription_diagnoses', 'prescription_complaints'] as $name) {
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
