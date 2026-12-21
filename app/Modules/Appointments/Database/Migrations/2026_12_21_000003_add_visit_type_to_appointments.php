<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table): void {
            $table->string('visit_type', 12)->default('new')->after('reason');
            $table->foreignId('follow_up_of_id')->nullable()->after('visit_type')->constrained('appointments')->nullOnDelete();
            $table->string('serial_series', 8)->virtualAs("CASE WHEN visit_type = 'new' THEN 'regular' ELSE 'report' END")->after('serial');
        });

        Schema::table('appointments', function (Blueprint $table): void {
            $table->unique(['chamber_id', 'date', 'serial_series', 'serial'], 'appointments_serial_unique');
            $table->dropUnique(['chamber_id', 'date', 'serial']);
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table): void {
            $table->unique(['chamber_id', 'date', 'serial']);
            $table->dropUnique('appointments_serial_unique');
        });

        Schema::table('appointments', function (Blueprint $table): void {
            $table->dropColumn('serial_series');
            $table->dropConstrainedForeignId('follow_up_of_id');
            $table->dropColumn('visit_type');
        });
    }
};
