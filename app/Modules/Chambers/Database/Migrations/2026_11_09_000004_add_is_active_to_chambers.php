<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chambers', function (Blueprint $table): void {
            $table->boolean('is_active')->default(true)->after('auto_confirm');
            $table->index(['doctor_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::table('chambers', function (Blueprint $table): void {
            $table->dropIndex(['doctor_id', 'is_active']);
            $table->dropColumn('is_active');
        });
    }
};
