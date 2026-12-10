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
            $table->string('queue_token', 40)->nullable()->unique()->after('position');
        });
    }

    public function down(): void
    {
        Schema::table('chambers', function (Blueprint $table): void {
            $table->dropUnique(['queue_token']);
            $table->dropColumn('queue_token');
        });
    }
};
