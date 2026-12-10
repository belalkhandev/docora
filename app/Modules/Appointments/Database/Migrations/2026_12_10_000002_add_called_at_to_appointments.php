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
            $table->timestamp('called_at', 3)->nullable()->after('expected_time');
            $table->index(['chamber_id', 'date', 'called_at']);
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table): void {
            $table->dropIndex(['chamber_id', 'date', 'called_at']);
            $table->dropColumn('called_at');
        });
    }
};
