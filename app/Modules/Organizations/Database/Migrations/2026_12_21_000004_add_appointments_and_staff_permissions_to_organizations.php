<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('organization_members', function (Blueprint $table): void {
            $table->json('permissions')->nullable()->after('role');
        });

        Schema::table('organization_doctor', function (Blueprint $table): void {
            $table->boolean('appointments_enabled')->default(false)->after('show_on_org_page');
            $table->json('appointment_chambers')->nullable()->after('appointments_enabled');
        });

        Schema::table('chambers', function (Blueprint $table): void {
            $table->foreignId('organization_id')->nullable()->after('doctor_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('chambers', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('organization_id');
        });

        Schema::table('organization_doctor', function (Blueprint $table): void {
            $table->dropColumn(['appointments_enabled', 'appointment_chambers']);
        });

        Schema::table('organization_members', function (Blueprint $table): void {
            $table->dropColumn('permissions');
        });
    }
};
