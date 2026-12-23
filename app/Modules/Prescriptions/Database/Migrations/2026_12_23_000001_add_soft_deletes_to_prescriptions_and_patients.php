<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const array TABLES = ['prescriptions', 'doctor_patient', 'patient_vitals'];

    public function up(): void
    {
        foreach (self::TABLES as $name) {
            Schema::table($name, function (Blueprint $table): void {
                $table->softDeletes();
            });
        }

        Schema::table('prescriptions', function (Blueprint $table): void {
            $table->index(['doctor_id', 'deleted_at', 'id']);
            $table->dropIndex(['doctor_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::table('prescriptions', function (Blueprint $table): void {
            $table->index(['doctor_id', 'id']);
            $table->dropIndex(['doctor_id', 'deleted_at', 'id']);
        });

        foreach (self::TABLES as $name) {
            Schema::table($name, function (Blueprint $table): void {
                $table->dropSoftDeletes();
            });
        }
    }
};
