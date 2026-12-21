<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const array TABLES = ['complaints', 'diagnoses', 'investigations', 'advices', 'examinations', 'frequencies', 'instructions', 'allergies', 'surgeries', 'lifestyles', 'units', 'observations', 'exam_findings'];

    public function up(): void
    {
        foreach (self::TABLES as $name) {
            Schema::table($name, function (Blueprint $table): void {
                $table->foreignId('organization_id')->nullable()->after('doctor_id')->constrained()->restrictOnDelete();
                $table->foreignId('added_by_doctor_id')->nullable()->constrained('doctors')->nullOnDelete();
                $table->foreignId('added_by_organization_id')->nullable()->constrained('organizations')->nullOnDelete();
            });
        }

        Schema::table('drugs', function (Blueprint $table): void {
            $table->foreignId('added_by_doctor_id')->nullable()->constrained('doctors')->nullOnDelete();
            $table->foreignId('added_by_organization_id')->nullable()->constrained('organizations')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('drugs', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('added_by_doctor_id');
            $table->dropConstrainedForeignId('added_by_organization_id');
        });

        foreach (self::TABLES as $name) {
            Schema::table($name, function (Blueprint $table): void {
                $table->dropConstrainedForeignId('added_by_doctor_id');
                $table->dropConstrainedForeignId('added_by_organization_id');
                $table->dropConstrainedForeignId('organization_id');
            });
        }
    }
};
