<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rx_templates', function (Blueprint $table): void {
            $table->string('group_name', 60)->nullable()->after('name');
            $table->index(['doctor_id', 'group_name']);
        });
    }

    public function down(): void
    {
        Schema::table('rx_templates', function (Blueprint $table): void {
            $table->dropIndex(['doctor_id', 'group_name']);
            $table->dropColumn('group_name');
        });
    }
};
